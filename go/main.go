// Command lend serves "貸した物の記録" as server-rendered HTML.
//
// The SQL in var/db/sql and the input schemas in var/json_validate are read
// from disk at startup and used as they are.
package main

import (
	"bufio"
	"bytes"
	"crypto/rand"
	"database/sql"
	"embed"
	"encoding/json"
	"errors"
	"fmt"
	"html/template"
	"io"
	"log"
	"net/http"
	"net/url"
	"os"
	"path/filepath"
	"regexp"
	"strconv"
	"strings"
	"time"

	"github.com/santhosh-tekuri/jsonschema/v6"
	_ "modernc.org/sqlite"
)

//go:embed templates/*.html
var templateFS embed.FS

const perPage = 20

const (
	msgNotFound = "その記録は見つかりません。"
	msgInvalid  = "物と相手の名前を 50 文字までで書き、貸した日は今日までの日付にしてください。"
	msgNoPage   = "そのページはありません。"
)

// Japan has no daylight saving time, so a fixed +09:00 zone is exact.
var jst = time.FixedZone("Asia/Tokyo", 9*60*60)

var loanIDPattern = regexp.MustCompile(`^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$`)

const createTable = `CREATE TABLE IF NOT EXISTS loans (
  id            TEXT PRIMARY KEY,
  item_name     TEXT NOT NULL,
  borrower_name TEXT NOT NULL,
  lent_on       TEXT NOT NULL,
  returned_on   TEXT
)`

// Loan is the shape of var/json_schema/loan.json.
type Loan struct {
	LoanID       string  `json:"loanId"`
	ItemName     string  `json:"itemName"`
	BorrowerName string  `json:"borrowerName"`
	LentOn       string  `json:"lentOn"`
	Returned     bool    `json:"returned"`
	ReturnedOn   *string `json:"returnedOn"`
}

type app struct {
	db      *sql.DB
	sql     map[string]string
	create  *jsonschema.Schema
	update  *jsonschema.Schema
	tmpl    *template.Template
	baseDir string
	now     func() time.Time
}

func main() {
	baseDir, err := os.Getwd()
	if err != nil {
		log.Fatal(err)
	}
	port := os.Getenv("PORT")
	if port == "" {
		port = "8080"
	}
	dbPath := os.Getenv("DB_PATH")
	if dbPath == "" {
		dbPath = filepath.Join(baseDir, "var", "db", "lend.sqlite3")
	}

	a, err := newApp(baseDir, dbPath)
	if err != nil {
		log.Fatal(err)
	}
	addr := "127.0.0.1:" + port
	log.Printf("listening on http://%s (db: %s)", addr, dbPath)
	log.Fatal(http.ListenAndServe(addr, a.routes()))
}

func newApp(baseDir, dbPath string) (*app, error) {
	a := &app{baseDir: baseDir, sql: map[string]string{}, now: time.Now}

	for _, name := range []string{"loan_add", "loan_delete", "loan_item", "loan_list", "loan_mark_returned", "loan_unmark_returned", "loan_update"} {
		b, err := os.ReadFile(filepath.Join(baseDir, "var", "db", "sql", name+".sql"))
		if err != nil {
			return nil, err
		}
		a.sql[name] = string(b)
	}

	c := jsonschema.NewCompiler()
	c.AssertFormat()
	var err error
	if a.create, err = c.Compile(filepath.Join(baseDir, "var", "json_validate", "loan_create.json")); err != nil {
		return nil, err
	}
	if a.update, err = c.Compile(filepath.Join(baseDir, "var", "json_validate", "loan_update.json")); err != nil {
		return nil, err
	}

	if a.tmpl, err = template.ParseFS(templateFS, "templates/*.html"); err != nil {
		return nil, err
	}

	if err := a.openDB(dbPath); err != nil {
		return nil, err
	}
	return a, nil
}

// openDB opens the SQLite file. When the file does not exist yet, it is
// created and filled with the records in var/fake/loan.jsonl.
func (a *app) openDB(dbPath string) error {
	_, statErr := os.Stat(dbPath)
	fresh := errors.Is(statErr, os.ErrNotExist)
	if fresh {
		if err := os.MkdirAll(filepath.Dir(dbPath), 0o755); err != nil {
			return err
		}
	}
	db, err := sql.Open("sqlite", "file:"+dbPath+"?_pragma=busy_timeout(5000)&_pragma=journal_mode(WAL)")
	if err != nil {
		return err
	}
	db.SetMaxOpenConns(1)
	if _, err := db.Exec(createTable); err != nil {
		return err
	}
	a.db = db
	if fresh {
		if err := a.seed(); err != nil {
			db.Close()
			os.Remove(dbPath)
			return fmt.Errorf("seed: %w", err)
		}
	}
	return nil
}

func (a *app) seed() error {
	f, err := os.Open(filepath.Join(a.baseDir, "var", "fake", "loan.jsonl"))
	if err != nil {
		return err
	}
	defer f.Close()
	tx, err := a.db.Begin()
	if err != nil {
		return err
	}
	defer tx.Rollback()
	sc := bufio.NewScanner(f)
	sc.Buffer(make([]byte, 0, 64*1024), 1024*1024)
	for sc.Scan() {
		line := bytes.TrimSpace(sc.Bytes())
		if len(line) == 0 {
			continue
		}
		var r struct {
			LoanID       string  `json:"loanId"`
			ItemName     string  `json:"itemName"`
			BorrowerName string  `json:"borrowerName"`
			LentOn       string  `json:"lentOn"`
			ReturnedOn   *string `json:"returnedOn"`
		}
		if err := json.Unmarshal(line, &r); err != nil {
			return err
		}
		if _, err := tx.Exec(a.sql["loan_add"], sql.Named("loanId", r.LoanID), sql.Named("itemName", r.ItemName),
			sql.Named("borrowerName", r.BorrowerName), sql.Named("lentOn", r.LentOn)); err != nil {
			return err
		}
		if r.ReturnedOn != nil {
			if _, err := tx.Exec(a.sql["loan_mark_returned"], sql.Named("loanId", r.LoanID), sql.Named("returnedOn", *r.ReturnedOn)); err != nil {
				return err
			}
		}
	}
	if err := sc.Err(); err != nil {
		return err
	}
	return tx.Commit()
}

func (a *app) today() string { return a.now().In(jst).Format("2006-01-02") }

// ---- data access ----

func scanLoan(sc interface{ Scan(...any) error }) (Loan, error) {
	var l Loan
	var ret sql.NullString
	if err := sc.Scan(&l.LoanID, &l.ItemName, &l.BorrowerName, &l.LentOn, &ret); err != nil {
		return l, err
	}
	if ret.Valid {
		s := ret.String
		l.ReturnedOn = &s
		l.Returned = true
	}
	return l, nil
}

func (a *app) findLoan(id string) (*Loan, error) {
	l, err := scanLoan(a.db.QueryRow(a.sql["loan_item"], sql.Named("loanId", id)))
	if errors.Is(err, sql.ErrNoRows) {
		return nil, nil
	}
	if err != nil {
		return nil, err
	}
	return &l, nil
}

func (a *app) listLoans() ([]Loan, error) {
	rows, err := a.db.Query(a.sql["loan_list"])
	if err != nil {
		return nil, err
	}
	defer rows.Close()
	var out []Loan
	for rows.Next() {
		l, err := scanLoan(rows)
		if err != nil {
			return nil, err
		}
		out = append(out, l)
	}
	return out, rows.Err()
}

func newUUID() string {
	var b [16]byte
	if _, err := rand.Read(b[:]); err != nil {
		panic(err)
	}
	b[6] = b[6]&0x0f | 0x40
	b[8] = b[8]&0x3f | 0x80
	return fmt.Sprintf("%x-%x-%x-%x-%x", b[0:4], b[4:6], b[6:8], b[8:10], b[10:16])
}

// ---- HTTP ----

func (a *app) routes() http.Handler {
	mux := http.NewServeMux()
	mux.HandleFunc("GET /{$}", a.getIndex)
	mux.HandleFunc("GET /loans", a.getIndex)
	mux.HandleFunc("POST /loans", a.postCreate)
	mux.HandleFunc("GET /loan", a.getLoan)
	mux.HandleFunc("POST /loan-update", a.postUpdate)
	mux.HandleFunc("POST /loan-return", a.postReturn)
	mux.HandleFunc("POST /loan-undo-return", a.postUndoReturn)
	mux.HandleFunc("POST /loan-delete", a.postDelete)
	mux.Handle("GET /css/", http.StripPrefix("/css/", http.FileServer(http.Dir(filepath.Join(a.baseDir, "mock", "css")))))
	mux.HandleFunc("GET /alps.json", func(w http.ResponseWriter, r *http.Request) {
		http.ServeFile(w, r, filepath.Join(a.baseDir, "alps.json"))
	})
	mux.HandleFunc("/", func(w http.ResponseWriter, r *http.Request) {
		a.fail(w, r, http.StatusNotFound, msgNoPage)
	})
	return mux
}

func wantsJSON(r *http.Request) bool {
	return strings.Contains(r.Header.Get("Accept"), "application/json")
}

func (a *app) render(w http.ResponseWriter, status int, name string, data any) {
	var buf bytes.Buffer
	if err := a.tmpl.ExecuteTemplate(&buf, name, data); err != nil {
		log.Print(err)
		http.Error(w, "Internal Server Error", http.StatusInternalServerError)
		return
	}
	w.Header().Set("Content-Type", "text/html; charset=utf-8")
	w.WriteHeader(status)
	w.Write(buf.Bytes())
}

func writeJSON(w http.ResponseWriter, status int, v any) {
	w.Header().Set("Content-Type", "application/json; charset=utf-8")
	w.WriteHeader(status)
	enc := json.NewEncoder(w)
	enc.SetEscapeHTML(false)
	enc.Encode(v)
}

func (a *app) fail(w http.ResponseWriter, r *http.Request, status int, msg string) {
	if wantsJSON(r) {
		writeJSON(w, status, map[string]string{"message": msg})
		return
	}
	a.render(w, status, "error.html", map[string]string{"Message": msg})
}

func (a *app) internal(w http.ResponseWriter, r *http.Request, err error) {
	log.Print(err)
	if wantsJSON(r) {
		writeJSON(w, http.StatusInternalServerError, map[string]string{"message": "Internal Server Error"})
		return
	}
	http.Error(w, "Internal Server Error", http.StatusInternalServerError)
}

// readInput turns the request body (form or JSON) into a JSON-like value for
// schema validation. Form fields that were not sent are left out.
func readInput(r *http.Request, fields []string) (any, error) {
	if strings.HasPrefix(r.Header.Get("Content-Type"), "application/json") {
		body, err := io.ReadAll(io.LimitReader(r.Body, 1<<20))
		if err != nil {
			return nil, err
		}
		return jsonschema.UnmarshalJSON(bytes.NewReader(body))
	}
	if err := r.ParseForm(); err != nil {
		return nil, err
	}
	m := map[string]any{}
	for _, f := range fields {
		if vs, ok := r.PostForm[f]; ok && len(vs) > 0 {
			m[f] = vs[0]
		}
	}
	return m, nil
}

// field returns the string value of key, and whether it was a non-empty string.
func field(in any, key string) (string, bool) {
	m, _ := in.(map[string]any)
	s, ok := m[key].(string)
	return s, ok && s != ""
}

func (a *app) getIndex(w http.ResponseWriter, r *http.Request) {
	page := 1
	if p, ok := r.URL.Query()["page"]; ok {
		n, err := strconv.Atoi(p[0])
		if err != nil || n < 1 {
			a.fail(w, r, http.StatusNotFound, msgNoPage)
			return
		}
		page = n
	}
	all, err := a.listLoans()
	if err != nil {
		a.internal(w, r, err)
		return
	}
	lastPage := (len(all) + perPage - 1) / perPage
	if lastPage < 1 {
		lastPage = 1
	}
	if page > lastPage {
		a.fail(w, r, http.StatusNotFound, msgNoPage)
		return
	}
	start := (page - 1) * perPage
	end := min(start+perPage, len(all))
	loans := all[start:end]
	if loans == nil {
		loans = []Loan{}
	}
	if wantsJSON(r) {
		writeJSON(w, http.StatusOK, map[string]any{"page": page, "lastPage": lastPage, "loans": loans})
		return
	}
	a.render(w, http.StatusOK, "index.html", map[string]any{
		"Page": page, "LastPage": lastPage, "Prev": page - 1, "Next": page + 1,
		"Loans": loans, "Today": a.today(),
	})
}

func (a *app) getLoan(w http.ResponseWriter, r *http.Request) {
	id := r.URL.Query().Get("loanId")
	if !loanIDPattern.MatchString(id) {
		a.fail(w, r, http.StatusNotFound, msgNotFound)
		return
	}
	l, err := a.findLoan(id)
	if err != nil {
		a.internal(w, r, err)
		return
	}
	if l == nil {
		a.fail(w, r, http.StatusNotFound, msgNotFound)
		return
	}
	if wantsJSON(r) {
		writeJSON(w, http.StatusOK, l)
		return
	}
	a.render(w, http.StatusOK, "loan.html", map[string]any{"Loan": l, "Today": a.today()})
}

// done answers a write: JSON clients get a LoanRef, browsers are redirected.
func (a *app) done(w http.ResponseWriter, r *http.Request, status int, id string) {
	loc := "/loan?loanId=" + url.QueryEscape(id)
	if wantsJSON(r) {
		w.Header().Set("Location", loc)
		writeJSON(w, status, map[string]string{"loanId": id})
		return
	}
	http.Redirect(w, r, loc, http.StatusSeeOther)
}

func (a *app) postCreate(w http.ResponseWriter, r *http.Request) {
	in, err := readInput(r, []string{"itemName", "borrowerName", "lentOn"})
	if err != nil || a.create.Validate(in) != nil {
		a.fail(w, r, http.StatusBadRequest, msgInvalid)
		return
	}
	itemName, _ := field(in, "itemName")
	borrowerName, _ := field(in, "borrowerName")
	today := a.today()
	lentOn, ok := field(in, "lentOn")
	if !ok {
		lentOn = today
	}
	if lentOn > today {
		a.fail(w, r, http.StatusBadRequest, msgInvalid)
		return
	}
	id := newUUID()
	if _, err := a.db.Exec(a.sql["loan_add"], sql.Named("loanId", id), sql.Named("itemName", itemName),
		sql.Named("borrowerName", borrowerName), sql.Named("lentOn", lentOn)); err != nil {
		a.internal(w, r, err)
		return
	}
	a.done(w, r, http.StatusCreated, id)
}

func (a *app) postUpdate(w http.ResponseWriter, r *http.Request) {
	in, err := readInput(r, []string{"loanId", "itemName", "borrowerName", "lentOn"})
	if err != nil || a.update.Validate(in) != nil {
		a.fail(w, r, http.StatusBadRequest, msgInvalid)
		return
	}
	id, _ := field(in, "loanId")
	l, err := a.findLoan(id)
	if err != nil {
		a.internal(w, r, err)
		return
	}
	if l == nil {
		a.fail(w, r, http.StatusNotFound, msgNotFound)
		return
	}
	if v, ok := field(in, "itemName"); ok {
		l.ItemName = v
	}
	if v, ok := field(in, "borrowerName"); ok {
		l.BorrowerName = v
	}
	if v, ok := field(in, "lentOn"); ok {
		if v > a.today() {
			a.fail(w, r, http.StatusBadRequest, msgInvalid)
			return
		}
		l.LentOn = v
	}
	if _, err := a.db.Exec(a.sql["loan_update"], sql.Named("loanId", id), sql.Named("itemName", l.ItemName),
		sql.Named("borrowerName", l.BorrowerName), sql.Named("lentOn", l.LentOn)); err != nil {
		a.internal(w, r, err)
		return
	}
	a.done(w, r, http.StatusOK, id)
}

// existing reads loanId from the form and checks that the record exists.
func (a *app) existing(w http.ResponseWriter, r *http.Request) (string, bool) {
	in, err := readInput(r, []string{"loanId"})
	if err != nil {
		a.fail(w, r, http.StatusBadRequest, msgNotFound)
		return "", false
	}
	id, _ := field(in, "loanId")
	if !loanIDPattern.MatchString(id) {
		a.fail(w, r, http.StatusNotFound, msgNotFound)
		return "", false
	}
	l, err := a.findLoan(id)
	if err != nil {
		a.internal(w, r, err)
		return "", false
	}
	if l == nil {
		a.fail(w, r, http.StatusNotFound, msgNotFound)
		return "", false
	}
	return id, true
}

func (a *app) postReturn(w http.ResponseWriter, r *http.Request) {
	id, ok := a.existing(w, r)
	if !ok {
		return
	}
	if _, err := a.db.Exec(a.sql["loan_mark_returned"], sql.Named("loanId", id), sql.Named("returnedOn", a.today())); err != nil {
		a.internal(w, r, err)
		return
	}
	a.done(w, r, http.StatusOK, id)
}

func (a *app) postUndoReturn(w http.ResponseWriter, r *http.Request) {
	id, ok := a.existing(w, r)
	if !ok {
		return
	}
	if _, err := a.db.Exec(a.sql["loan_unmark_returned"], sql.Named("loanId", id)); err != nil {
		a.internal(w, r, err)
		return
	}
	a.done(w, r, http.StatusOK, id)
}

func (a *app) postDelete(w http.ResponseWriter, r *http.Request) {
	id, ok := a.existing(w, r)
	if !ok {
		return
	}
	if _, err := a.db.Exec(a.sql["loan_delete"], sql.Named("loanId", id)); err != nil {
		a.internal(w, r, err)
		return
	}
	if wantsJSON(r) {
		w.WriteHeader(http.StatusNoContent)
		return
	}
	http.Redirect(w, r, "/", http.StatusSeeOther)
}
