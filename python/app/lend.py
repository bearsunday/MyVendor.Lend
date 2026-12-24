"""貸した物の記録 (lend) — a server-rendered HTML app.

Uses only the Python standard library. SQL comes from var/db/sql and input
schemas from var/json_validate; both are read from disk, never rewritten.
"""
import datetime
import html
import json
import os
import sqlite3
import sys
import uuid
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import parse_qs, urlencode, urlsplit

from schema_validator import errors as schema_errors, is_date

ROOT = Path(__file__).resolve().parent.parent
SQL_DIR = ROOT / "var" / "db" / "sql"
VALIDATE_DIR = ROOT / "var" / "json_validate"
FAKE_JSONL = ROOT / "var" / "fake" / "loan.jsonl"
CSS_DIR = ROOT / "mock" / "css"
DDL = (Path(__file__).resolve().parent / "schema.sql").read_text(encoding="utf-8")

PER_PAGE = 20
JST = datetime.timezone(datetime.timedelta(hours=9))  # Japan has no DST

MSG_NOT_FOUND = "その記録は見つかりません。"
MSG_INVALID = "物と相手の名前を 50 文字までで書き、貸した日は今日までの日付にしてください。"
MSG_NO_PAGE = "そのページはありません。"


def sql(name):
    return (SQL_DIR / f"{name}.sql").read_text(encoding="utf-8")


def schema(name):
    return json.loads((VALIDATE_DIR / f"{name}.json").read_text(encoding="utf-8"))


def today():
    return datetime.datetime.now(JST).date().isoformat()


# ---------------------------------------------------------------- database

def connect(db_path):
    conn = sqlite3.connect(db_path)
    conn.row_factory = sqlite3.Row
    return conn


def init_db(db_path):
    """Create the database from the fake records when the file is missing."""
    if os.path.exists(db_path):
        return
    parent = os.path.dirname(os.path.abspath(db_path))
    os.makedirs(parent, exist_ok=True)
    tmp = f"{db_path}.init-{os.getpid()}"
    conn = sqlite3.connect(tmp)
    try:
        conn.executescript(DDL)
        add = sql("loan_add")
        mark = sql("loan_mark_returned")
        with FAKE_JSONL.open(encoding="utf-8") as f:
            for line in f:
                if not line.strip():
                    continue
                rec = json.loads(line)
                conn.execute(add, {k: rec[k] for k in ("loanId", "itemName", "borrowerName", "lentOn")})
                if rec.get("returnedOn"):
                    conn.execute(mark, {"loanId": rec["loanId"], "returnedOn": rec["returnedOn"]})
        conn.commit()
    finally:
        conn.close()
    os.replace(tmp, db_path)


def to_loan(row):
    return {
        "loanId": row["id"],
        "itemName": row["item_name"],
        "borrowerName": row["borrower_name"],
        "lentOn": row["lent_on"],
        "returned": row["returned_on"] is not None,
        "returnedOn": row["returned_on"],
    }


class Repo:
    def __init__(self, conn):
        self.conn = conn

    def item(self, loan_id):
        row = self.conn.execute(sql("loan_item"), {"loanId": loan_id}).fetchone()
        return to_loan(row) if row else None

    def page(self, page):
        rows = self.conn.execute(sql("loan_list")).fetchall()
        last_page = max(1, -(-len(rows) // PER_PAGE))
        if page > last_page:
            return None
        start = (page - 1) * PER_PAGE
        return {
            "page": page,
            "lastPage": last_page,
            "loans": [to_loan(r) for r in rows[start:start + PER_PAGE]],
        }

    def add(self, item_name, borrower_name, lent_on):
        loan_id = str(uuid.uuid4())
        with self.conn:
            self.conn.execute(sql("loan_add"), {
                "loanId": loan_id, "itemName": item_name,
                "borrowerName": borrower_name, "lentOn": lent_on,
            })
        return loan_id

    def update(self, loan_id, item_name, borrower_name, lent_on):
        with self.conn:
            self.conn.execute(sql("loan_update"), {
                "loanId": loan_id, "itemName": item_name,
                "borrowerName": borrower_name, "lentOn": lent_on,
            })

    def mark_returned(self, loan_id, returned_on):
        with self.conn:
            self.conn.execute(sql("loan_mark_returned"), {"loanId": loan_id, "returnedOn": returned_on})

    def unmark_returned(self, loan_id):
        with self.conn:
            self.conn.execute(sql("loan_unmark_returned"), {"loanId": loan_id})

    def delete(self, loan_id):
        with self.conn:
            self.conn.execute(sql("loan_delete"), {"loanId": loan_id})


# ---------------------------------------------------------------- HTML

def e(value):
    return html.escape("" if value is None else str(value), quote=True)


def index_href(page):
    return "/" if page == 1 else "/?" + urlencode({"page": page})


def loan_href(loan_id):
    return "/loan?" + urlencode({"loanId": loan_id})


def layout(title, body):
    return f"""<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{e(title)} - 貸した物の記録</title>
  <link rel="profile" href="/alps.json">
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/">貸した物の記録</a>
    <nav>
      <a href="/" class="goLoanIndex" title="一覧を見る">一覧</a>
    </nav>
  </header>
  <main>
{body}
  </main>
  <footer>貸した物の記録</footer>
</body>
</html>
"""


def returned_badge(loan):
    if loan["returned"]:
        return '<span class="returned" data-returned="true">返してもらった</span>'
    return '<span class="returned" data-returned="false">まだ</span>'


def render_index(index):
    max_date = today()
    rows = []
    for loan in index["loans"]:
        returned_on = (
            f'<td data-label="返してもらった日"><time class="returnedOn" datetime="{e(loan["returnedOn"])}">{e(loan["returnedOn"])}</time></td>'
            if loan["returned"] else "<td></td>"
        )
        rows.append(f"""          <tr>
            <td><span class="loanId" hidden>{e(loan["loanId"])}</span><a href="{e(loan_href(loan["loanId"]))}" class="goLoan" title="記録を開く"><span class="itemName">{e(loan["itemName"])}</span></a></td>
            <td class="borrowerName" data-label="相手">{e(loan["borrowerName"])}</td>
            <td data-label="貸した日"><time class="lentOn" datetime="{e(loan["lentOn"])}">{e(loan["lentOn"])}</time></td>
            <td>{returned_badge(loan)}</td>
            {returned_on}
          </tr>""")
    if rows:
        listing = f"""      <table>
        <thead>
          <tr><th>物の名前</th><th>相手の名前</th><th>貸した日</th><th>返してもらったか</th><th>返してもらった日</th></tr>
        </thead>
        <tbody>
{chr(10).join(rows)}
        </tbody>
      </table>"""
    else:
        listing = '      <p class="noLoan">まだ記録はありません。</p>'
    page, last = index["page"], index["lastPage"]
    nav = []
    if page > 1:
        nav.append(f'        <a href="{e(index_href(page - 1))}" class="goLoanIndex" title="一覧を見る">前のページ</a>')
    nav.append(f'        <span class="page">{page}</span> / <span class="lastPage">{last}</span>')
    if page < last:
        nav.append(f'        <a href="{e(index_href(page + 1))}" class="goLoanIndex" title="一覧を見る">次のページ</a>')
    body = f"""    <section class="LoanIndex">
      <h1>貸した物の一覧</h1>
      <form method="post" action="/loans" class="doCreateLoan">
        <label>物の名前 <input type="text" name="itemName" class="itemName" maxlength="50" required></label>
        <label>相手の名前 <input type="text" name="borrowerName" class="borrowerName" maxlength="50" required></label>
        <label>貸した日（空なら今日） <input type="date" name="lentOn" class="lentOn" max="{max_date}"></label>
        <button type="submit" title="貸したことを記録する">貸したことを記録する</button>
      </form>
{listing}
      <nav>
{chr(10).join(nav)}
      </nav>
    </section>"""
    return layout("貸した物の一覧", body)


def render_loan(loan):
    lid = e(loan["loanId"])
    hidden = f'<input type="hidden" name="loanId" value="{lid}" class="loanId">'
    if loan["returned"]:
        returned_on_row = (
            f'\n        <div><dt>返してもらった日</dt><dd><time class="returnedOn" datetime="{e(loan["returnedOn"])}">{e(loan["returnedOn"])}</time></dd></div>'
        )
        toggle = f"""      <form method="post" action="/loan-undo-return" class="doUndoReturn">
        {hidden}
        <button type="submit" title="印を外す">印を外す</button>
      </form>"""
    else:
        returned_on_row = ""
        toggle = f"""      <form method="post" action="/loan-return" class="doReturnLoan">
        {hidden}
        <button type="submit" title="返してもらった印をつける">返してもらった印をつける</button>
      </form>"""
    body = f"""    <article class="Loan">
      <span class="loanId" hidden>{lid}</span>
      <h1 class="itemName">{e(loan["itemName"])}</h1>
      <dl>
        <div><dt>相手の名前</dt><dd class="borrowerName">{e(loan["borrowerName"])}</dd></div>
        <div><dt>貸した日</dt><dd><time class="lentOn" datetime="{e(loan["lentOn"])}">{e(loan["lentOn"])}</time></dd></div>
        <div><dt>返してもらったか</dt><dd>{returned_badge(loan)}</dd></div>{returned_on_row}
      </dl>

{toggle}

      <form method="post" action="/loan-update" class="doUpdateLoan">
        {hidden}
        <label>物の名前 <input type="text" name="itemName" value="{e(loan["itemName"])}" class="itemName" maxlength="50" required></label>
        <label>相手の名前 <input type="text" name="borrowerName" value="{e(loan["borrowerName"])}" class="borrowerName" maxlength="50" required></label>
        <label>貸した日 <input type="date" name="lentOn" value="{e(loan["lentOn"])}" class="lentOn" max="{today()}"></label>
        <button type="submit" title="記録を直す">記録を直す</button>
      </form>

      <form method="post" action="/loan-delete" class="doDeleteLoan">
        {hidden}
        <button type="submit" title="記録を消す">記録を消す</button>
      </form>
    </article>"""
    return layout("貸した記録", body)


def render_error(message):
    body = f"""    <section>
      <p>{e(message)}</p>
      <p><a href="/" class="goLoanIndex" title="一覧を見る">一覧に戻る</a></p>
    </section>"""
    return layout("エラー", body)


# ---------------------------------------------------------------- app

class HttpError(Exception):
    def __init__(self, status, message):
        super().__init__(message)
        self.status = status
        self.message = message


def first_values(qs):
    return {k: v[0] for k, v in parse_qs(qs, keep_blank_values=True).items()}


def validate(schema_name, data):
    if schema_errors(schema(schema_name), data):
        raise HttpError(400, MSG_INVALID)


def check_lent_on(lent_on):
    if lent_on > today():
        raise HttpError(400, MSG_INVALID)


def parse_page(params):
    raw = params.get("page")
    if raw is None:
        return 1
    if not raw.isascii() or not raw.isdigit() or int(raw) < 1:
        raise HttpError(404, MSG_NO_PAGE)
    return int(raw)


def is_loan_id(value):
    return not schema_errors(schema("loan_update")["properties"]["loanId"], value)


class App:
    def __init__(self, db_path):
        self.db_path = db_path

    def handle(self, method, path, query, form):
        """Return (status, headers, body)."""
        conn = connect(self.db_path)
        try:
            repo = Repo(conn)
            return self.route(repo, method, path, query, form)
        except HttpError as err:
            return err.status, {}, render_error(err.message)
        finally:
            conn.close()

    def route(self, repo, method, path, query, form):
        if method == "GET":
            if path == "/":
                index = repo.page(parse_page(query))
                if index is None:
                    raise HttpError(404, MSG_NO_PAGE)
                return 200, {}, render_index(index)
            if path == "/loan":
                loan_id = query.get("loanId", "")
                loan = repo.item(loan_id) if is_loan_id(loan_id) else None
                if loan is None:
                    raise HttpError(404, MSG_NOT_FOUND)
                return 200, {}, render_loan(loan)
            raise HttpError(404, MSG_NO_PAGE)

        if method == "POST":
            if path == "/loans":
                return self.create(repo, form)
            if path == "/loan-update":
                return self.update(repo, form)
            if path == "/loan-return":
                loan = self.existing(repo, form)
                repo.mark_returned(loan["loanId"], today())
                return redirect(loan_href(loan["loanId"]))
            if path == "/loan-undo-return":
                loan = self.existing(repo, form)
                repo.unmark_returned(loan["loanId"])
                return redirect(loan_href(loan["loanId"]))
            if path == "/loan-delete":
                loan = self.existing(repo, form)
                repo.delete(loan["loanId"])
                return redirect("/")
            raise HttpError(404, MSG_NO_PAGE)

        return 405, {"Allow": "GET, POST"}, render_error(MSG_NO_PAGE)

    @staticmethod
    def existing(repo, form):
        loan_id = form.get("loanId", "")
        loan = repo.item(loan_id) if is_loan_id(loan_id) else None
        if loan is None:
            raise HttpError(404, MSG_NOT_FOUND)
        return loan

    @staticmethod
    def create(repo, form):
        data = {k: form[k] for k in ("itemName", "borrowerName", "lentOn") if k in form}
        validate("loan_create", data)
        lent_on = data.get("lentOn") or today()
        check_lent_on(lent_on)
        loan_id = repo.add(data["itemName"], data["borrowerName"], lent_on)
        return redirect(loan_href(loan_id))

    @staticmethod
    def update(repo, form):
        data = {k: form[k] for k in ("loanId", "itemName", "borrowerName", "lentOn") if k in form}
        validate("loan_update", data)
        loan = repo.item(data["loanId"])
        if loan is None:
            raise HttpError(404, MSG_NOT_FOUND)
        item_name = data.get("itemName") or loan["itemName"]
        borrower_name = data.get("borrowerName") or loan["borrowerName"]
        lent_on = data.get("lentOn") or loan["lentOn"]
        if data.get("lentOn"):
            check_lent_on(lent_on)
        repo.update(loan["loanId"], item_name, borrower_name, lent_on)
        return redirect(loan_href(loan["loanId"]))


def redirect(location):
    return 303, {"Location": location}, ""


STATIC = {
    "/alps.json": (ROOT / "alps.json", "application/alps+json; charset=utf-8"),
}
for _css in ("level1.css", "level2.css", "level3.css"):
    STATIC[f"/css/{_css}"] = (CSS_DIR / _css, "text/css; charset=utf-8")


def make_handler(app):
    class Handler(BaseHTTPRequestHandler):
        server_version = "lend"
        sys_version = ""

        def _send(self, status, headers, body, content_type="text/html; charset=utf-8", head=False):
            data = body if isinstance(body, bytes) else body.encode("utf-8")
            self.send_response(status)
            self.send_header("Content-Type", content_type)
            self.send_header("Content-Length", str(len(data)))
            self.send_header("Cache-Control", "no-store")
            self.send_header("Referrer-Policy", "no-referrer")
            self.send_header("X-Content-Type-Options", "nosniff")
            for k, v in headers.items():
                self.send_header(k, v)
            self.end_headers()
            if not head:
                self.wfile.write(data)

        def _dispatch(self, method, head=False):
            url = urlsplit(self.path)
            if method == "GET" and url.path in STATIC:
                file, ctype = STATIC[url.path]
                return self._send(200, {}, file.read_bytes(), ctype, head)
            form = {}
            if method == "POST":
                length = int(self.headers.get("Content-Length") or 0)
                raw = self.rfile.read(length).decode("utf-8", errors="replace") if length else ""
                form = first_values(raw)
            status, headers, body = app.handle(method, url.path, first_values(url.query), form)
            self._send(status, headers, body, head=head)

        def do_GET(self):
            self._dispatch("GET")

        def do_HEAD(self):
            self._dispatch("GET", head=True)

        def do_POST(self):
            self._dispatch("POST")

        def do_PUT(self):
            self._send(405, {"Allow": "GET, POST"}, render_error(MSG_NO_PAGE))

        do_DELETE = do_PUT
        do_PATCH = do_PUT

        def log_message(self, fmt, *args):
            # Do not log query strings: they may hold names only the user should see.
            sys.stderr.write("%s %s %s\n" % (self.command, urlsplit(self.path).path, args[1] if len(args) > 1 else ""))

    return Handler


def main():
    port = int(os.environ.get("PORT", "8080"))
    db_path = os.environ.get("DB_PATH") or str(ROOT / "var" / "db" / "lend.sqlite3")
    init_db(db_path)
    server = ThreadingHTTPServer(("127.0.0.1", port), make_handler(App(db_path)))
    print(f"lend: http://127.0.0.1:{port}/ (db: {db_path})", file=sys.stderr, flush=True)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()


if __name__ == "__main__":
    main()
