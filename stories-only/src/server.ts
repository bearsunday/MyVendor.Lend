import { Database } from "bun:sqlite";

const PORT = Number(process.env.PORT ?? "3000");
const DB_PATH = process.env.DB_PATH ?? "lend.sqlite";
const PAGE_SIZE = 20;
const NAME_MAX = 50;

const MSG_NOT_FOUND = "その記録は見つかりません。";
const MSG_INVALID = "物と相手の名前を 50 文字までで書き、貸した日は今日までの日付にしてください。";
const MSG_NO_PAGE = "そのページはありません。";

// ---------- DB ----------
const db = new Database(DB_PATH, { create: true });
db.exec("PRAGMA journal_mode = WAL;");
db.exec(`CREATE TABLE IF NOT EXISTS loans (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  item TEXT NOT NULL,
  borrower TEXT NOT NULL,
  lent_on TEXT NOT NULL,
  returned_on TEXT
)`);

type Loan = { id: number; item: string; borrower: string; lent_on: string; returned_on: string | null };

// ---------- dates (Japan time) ----------
function todayJST(): string {
  return new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Tokyo", year: "numeric", month: "2-digit", day: "2-digit",
  }).format(new Date());
}

function isValidDate(s: string): boolean {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
  if (!m) return false;
  const y = +m[1], mo = +m[2], d = +m[3];
  if (y < 1 || mo < 1 || mo > 12 || d < 1) return false;
  const dt = new Date(Date.UTC(2000, mo - 1, d));
  dt.setUTCFullYear(y);
  return dt.getUTCMonth() === mo - 1 && dt.getUTCDate() === d;
}

// ---------- validation ----------
function normName(v: string): string | null {
  const s = v.trim();
  if (s === "" || [...s].length > NAME_MAX) return null;
  return s;
}

function normLentOn(v: string): string | null {
  const s = v.trim();
  if (!isValidDate(s)) return null;
  if (s > todayJST()) return null;
  return s;
}

// ---------- HTML ----------
function esc(s: string): string {
  return s.replace(/[&<>"']/g, (c) =>
    ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]!,
  );
}

function layout(title: string, body: string): string {
  return `<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>${esc(title)} - 貸した物の記録</title>
<style>
body{font-family:system-ui,sans-serif;max-width:52rem;margin:1.5rem auto;padding:0 1rem;line-height:1.5}
table{border-collapse:collapse;width:100%}th,td{border-bottom:1px solid #ddd;padding:.4rem;text-align:left;vertical-align:middle}
tr.returned td{color:#777}form.inline{display:inline}fieldset{border:1px solid #ccc;padding:.8rem}
label{display:inline-block;margin-right:.8rem}.error{color:#b00}nav.pages a,nav.pages span{margin-right:.8rem}
</style>
</head>
<body>
<h1><a href="/">貸した物の記録</a></h1>
${body}
</body>
</html>`;
}

function html(body: string, status = 200): Response {
  return new Response(body, {
    status,
    headers: {
      "Content-Type": "text/html; charset=utf-8",
      "Cache-Control": "no-store",
      "Referrer-Policy": "no-referrer",
      "X-Content-Type-Options": "nosniff",
      "X-Frame-Options": "DENY",
    },
  });
}

function errorPage(message: string, status: number): Response {
  return html(layout("エラー", `<p class="error">${esc(message)}</p>\n<p><a href="/">一覧に戻る</a></p>`), status);
}

function redirect(to: string): Response {
  return new Response(null, { status: 303, headers: { Location: to } });
}

function listPage(page: number): Response {
  const total = (db.query("SELECT COUNT(*) AS n FROM loans").get() as { n: number }).n;
  const pages = Math.max(1, Math.ceil(total / PAGE_SIZE));
  if (page > pages) return errorPage(MSG_NO_PAGE, 404);
  const rows = db.query(
    `SELECT * FROM loans
     ORDER BY (returned_on IS NOT NULL) ASC,
              CASE WHEN returned_on IS NULL THEN lent_on END ASC,
              returned_on DESC,
              id ASC
     LIMIT ? OFFSET ?`,
  ).all(PAGE_SIZE, (page - 1) * PAGE_SIZE) as Loan[];

  const today = todayJST();
  const form = `<form method="post" action="/loans">
<fieldset><legend>貸した物を記録する</legend>
<label>物 <input name="item" required maxlength="50"></label>
<label>相手 <input name="borrower" required maxlength="50"></label>
<label>貸した日 <input type="date" name="lent_on" max="${today}"></label>
<button type="submit">記録する</button>
<div><small>貸した日を書かなければ今日（${today}）になります。</small></div>
</fieldset>
</form>`;

  let table: string;
  if (rows.length === 0) {
    table = `<p>記録はまだありません。</p>`;
  } else {
    const tr = rows.map((r) => {
      const ret = r.returned_on !== null;
      const status = ret ? `返してもらった（${esc(r.returned_on!)}）` : "まだ返してもらっていない";
      const toggle = ret
        ? `<form class="inline" method="post" action="/loans/${r.id}/unreturn"><button>印を外す</button></form>`
        : `<form class="inline" method="post" action="/loans/${r.id}/return"><button>返してもらった</button></form>`;
      return `<tr class="${ret ? "returned" : "lent"}">
<td>${esc(r.item)}</td><td>${esc(r.borrower)}</td><td>${esc(r.lent_on)}</td><td>${status}</td>
<td>${toggle} <a href="/loans/${r.id}/edit">直す</a>
<form class="inline" method="post" action="/loans/${r.id}/delete" onsubmit="return confirm('この記録を消します。元に戻せません。よろしいですか？')"><button>消す</button></form></td>
</tr>`;
    }).join("\n");
    table = `<table>
<thead><tr><th>物</th><th>相手</th><th>貸した日</th><th>状態</th><th>操作</th></tr></thead>
<tbody>
${tr}
</tbody>
</table>`;
  }

  let nav = "";
  if (pages > 1) {
    const prev = page > 1 ? `<a href="/?page=${page - 1}">前のページ</a>` : "";
    const next = page < pages ? `<a href="/?page=${page + 1}">次のページ</a>` : "";
    nav = `<nav class="pages">${prev}<span>${page} / ${pages} ページ</span>${next}</nav>`;
  }

  return html(layout("一覧", `${form}\n<h2>一覧（${total} 件）</h2>\n${table}\n${nav}`));
}

function editPage(loan: Loan): Response {
  const today = todayJST();
  const status = loan.returned_on ? `返してもらった（${esc(loan.returned_on)}）` : "まだ返してもらっていない";
  return html(layout("記録を直す", `<h2>記録を直す</h2>
<p>状態: ${status}</p>
<form method="post" action="/loans/${loan.id}/edit">
<p><label>物 <input name="item" required maxlength="50" value="${esc(loan.item)}"></label></p>
<p><label>相手 <input name="borrower" required maxlength="50" value="${esc(loan.borrower)}"></label></p>
<p><label>貸した日 <input type="date" name="lent_on" required max="${today}" value="${esc(loan.lent_on)}"></label></p>
<p><button type="submit">直す</button></p>
</form>
<p><a href="/">一覧に戻る</a></p>`));
}

// ---------- handlers ----------
function getLoan(id: number): Loan | null {
  return (db.query("SELECT * FROM loans WHERE id = ?").get(id) as Loan | null) ?? null;
}

async function readForm(req: Request): Promise<Map<string, string>> {
  const out = new Map<string, string>();
  try {
    const fd = await req.formData();
    for (const [k, v] of fd.entries()) if (typeof v === "string" && !out.has(k)) out.set(k, v);
  } catch {
    // treat unreadable body as empty form
  }
  return out;
}

function sameOrigin(req: Request): boolean {
  const origin = req.headers.get("origin");
  if (!origin || origin === "null") return origin === null;
  const host = req.headers.get("host");
  try {
    return new URL(origin).host === host;
  } catch {
    return false;
  }
}

async function handle(req: Request): Promise<Response> {
  const url = new URL(req.url);
  const path = url.pathname;
  const method = req.method;

  if (path === "/") {
    if (method !== "GET" && method !== "HEAD") return errorPage(MSG_NO_PAGE, 405);
    const p = url.searchParams.get("page");
    let page = 1;
    if (p !== null) {
      if (!/^[1-9]\d{0,8}$/.test(p)) return errorPage(MSG_NO_PAGE, 404);
      page = Number(p);
    }
    return listPage(page);
  }

  if (method === "POST" && !sameOrigin(req)) {
    return new Response("Forbidden", { status: 403 });
  }

  if (path === "/loans" && method === "POST") {
    const f = await readForm(req);
    const item = normName(f.get("item") ?? "");
    const borrower = normName(f.get("borrower") ?? "");
    const rawDate = (f.get("lent_on") ?? "").trim();
    const lentOn = rawDate === "" ? todayJST() : normLentOn(rawDate);
    if (item === null || borrower === null || lentOn === null) return errorPage(MSG_INVALID, 422);
    db.query("INSERT INTO loans (item, borrower, lent_on, returned_on) VALUES (?, ?, ?, NULL)")
      .run(item, borrower, lentOn);
    return redirect("/");
  }

  const m = /^\/loans\/([^/]+)(?:\/(edit|return|unreturn|delete))?$/.exec(path);
  if (m) {
    const idStr = m[1];
    const action = m[2] ?? "";
    const knownMethod =
      (action === "" && (method === "GET" || method === "HEAD")) ||
      (action === "edit" && (method === "GET" || method === "HEAD" || method === "POST")) ||
      ((action === "return" || action === "unreturn" || action === "delete") && method === "POST");
    if (!knownMethod) return errorPage(MSG_NO_PAGE, 404);
    if (!/^[1-9]\d{0,15}$/.test(idStr)) return errorPage(MSG_NOT_FOUND, 404);
    const id = Number(idStr);
    const loan = getLoan(id);
    if (!loan) return errorPage(MSG_NOT_FOUND, 404);

    if (action === "" || (action === "edit" && method !== "POST")) return editPage(loan);

    if (action === "edit") {
      const f = await readForm(req);
      const item = f.has("item") ? normName(f.get("item")!) : loan.item;
      const borrower = f.has("borrower") ? normName(f.get("borrower")!) : loan.borrower;
      const rawDate = f.has("lent_on") ? f.get("lent_on")!.trim() : "";
      const lentOn = rawDate === "" ? loan.lent_on : normLentOn(rawDate);
      if (item === null || borrower === null || lentOn === null) return errorPage(MSG_INVALID, 422);
      db.query("UPDATE loans SET item = ?, borrower = ?, lent_on = ? WHERE id = ?")
        .run(item, borrower, lentOn, id);
      return redirect("/");
    }
    if (action === "return") {
      db.query("UPDATE loans SET returned_on = ? WHERE id = ? AND returned_on IS NULL").run(todayJST(), id);
      return redirect("/");
    }
    if (action === "unreturn") {
      db.query("UPDATE loans SET returned_on = NULL WHERE id = ?").run(id);
      return redirect("/");
    }
    if (action === "delete") {
      db.query("DELETE FROM loans WHERE id = ?").run(id);
      return redirect("/");
    }
  }

  return errorPage(MSG_NO_PAGE, 404);
}

const server = Bun.serve({
  hostname: "127.0.0.1",
  port: PORT,
  async fetch(req) {
    try {
      return await handle(req);
    } catch (e) {
      console.error(e);
      return html(layout("エラー", `<p class="error">うまく処理できませんでした。</p><p><a href="/">一覧に戻る</a></p>`), 500);
    }
  },
});
console.log(`lend: http://${server.hostname}:${server.port}/ (db: ${DB_PATH})`);
