// 貸した物の記録 — HTTP サーバー（Bun）
import { readFileSync } from "node:fs";
import { join, resolve } from "node:path";
import { LoanRepository } from "./db";
import { isValid, loadSchema } from "./validate";
import { errorPage, loanIndexPage, loanPage } from "./views";

const ROOT = join(import.meta.dir, "..");
const PER_PAGE = 20;
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/;

const MSG_NOT_FOUND = "その記録は見つかりません。";
const MSG_INVALID = "物と相手の名前を 50 文字までで書き、貸した日は今日までの日付にしてください。";
const MSG_NO_PAGE = "そのページはありません。";

const createSchema = loadSchema("loan_create.json");
const updateSchema = loadSchema("loan_update.json");

const port = Number(process.env.PORT ?? 8080);
const dbPath = resolve(process.env.DB_PATH ?? join(ROOT, "var/db/loan.sqlite"));
const repo = new LoanRepository(dbPath);

/** 日本の時刻での今日（YYYY-MM-DD） */
function today(): string {
  return new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Tokyo",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).format(new Date());
}

const css = new Map<string, string>();
for (const name of ["level1.css", "level2.css", "level3.css"]) {
  css.set(name, readFileSync(join(ROOT, "mock/css", name), "utf8"));
}

const HTML = { "Content-Type": "text/html; charset=utf-8" };

function html(body: string, status = 200): Response {
  return new Response(body, { status, headers: HTML });
}
function seeOther(location: string): Response {
  return new Response(null, { status: 303, headers: { Location: location } });
}
const notFound = () => html(errorPage(MSG_NOT_FOUND), 404);
const invalid = () => html(errorPage(MSG_INVALID), 400);
const noPage = () => html(errorPage(MSG_NO_PAGE), 404);

/** フォーム（urlencoded / multipart）、JSON、クエリから入力を読む。送られなかった項目は undefined のまま。 */
async function readInput(req: Request, url: URL): Promise<Record<string, unknown> | null> {
  const input: Record<string, unknown> = {};
  for (const [k, v] of url.searchParams) input[k] = v;
  const type = req.headers.get("content-type") ?? "";
  try {
    if (type.includes("application/json")) {
      const body = await req.json();
      if (body === null || typeof body !== "object" || Array.isArray(body)) return null;
      Object.assign(input, body);
    } else if (type.includes("application/x-www-form-urlencoded") || type.includes("multipart/form-data")) {
      const form = await req.formData();
      for (const [k, v] of form) if (typeof v === "string") input[k] = v;
    }
  } catch {
    return null;
  }
  return input;
}

function loanLocation(loanId: string): string {
  return `/loan?loanId=${encodeURIComponent(loanId)}`;
}

function idOf(input: Record<string, unknown>): string | null {
  const id = input.loanId;
  return typeof id === "string" && UUID.test(id) ? id : null;
}

// --- 各操作 ---

function goLoanIndex(url: URL): Response {
  const raw = url.searchParams.get("page");
  let page = 1;
  if (raw !== null) {
    if (!/^[1-9][0-9]*$/.test(raw)) return noPage();
    page = Number(raw);
  }
  const all = repo.list();
  const lastPage = Math.max(1, Math.ceil(all.length / PER_PAGE));
  if (page > lastPage) return noPage();
  const loans = all.slice((page - 1) * PER_PAGE, page * PER_PAGE);
  return html(loanIndexPage(loans, page, lastPage, today()));
}

function goLoan(url: URL): Response {
  const id = url.searchParams.get("loanId");
  const loan = id !== null && UUID.test(id) ? repo.item(id) : null;
  return loan ? html(loanPage(loan, today())) : notFound();
}

function doCreateLoan(input: Record<string, unknown>): Response {
  if (!isValid(createSchema, input)) return invalid();
  const now = today();
  const lentOn = input.lentOn === undefined || input.lentOn === null || input.lentOn === "" ? now : (input.lentOn as string);
  if (lentOn > now) return invalid();
  const loanId = crypto.randomUUID();
  repo.add(loanId, input.itemName as string, input.borrowerName as string, lentOn);
  return seeOther(loanLocation(loanId));
}

function doUpdateLoan(input: Record<string, unknown>): Response {
  if (!isValid(updateSchema, input)) {
    // 番号の形が正しくない記録は、見つからない記録として扱う
    return idOf(input) === null && typeof input.loanId === "string" ? notFound() : invalid();
  }
  const loanId = input.loanId as string;
  const loan = repo.item(loanId);
  if (!loan) return notFound();
  const keep = (v: unknown) => v === undefined || v === null;
  const itemName = keep(input.itemName) ? loan.itemName : (input.itemName as string);
  const borrowerName = keep(input.borrowerName) ? loan.borrowerName : (input.borrowerName as string);
  const lentOn = keep(input.lentOn) || input.lentOn === "" ? loan.lentOn : (input.lentOn as string);
  if (lentOn !== loan.lentOn && lentOn > today()) return invalid();
  repo.update(loanId, itemName, borrowerName, lentOn);
  return seeOther(loanLocation(loanId));
}

function doReturnLoan(input: Record<string, unknown>): Response {
  const loanId = idOf(input);
  if (!loanId || !repo.item(loanId)) return notFound();
  repo.markReturned(loanId, today());
  return seeOther(loanLocation(loanId));
}

function doUndoReturn(input: Record<string, unknown>): Response {
  const loanId = idOf(input);
  if (!loanId || !repo.item(loanId)) return notFound();
  repo.unmarkReturned(loanId);
  return seeOther(loanLocation(loanId));
}

function doDeleteLoan(input: Record<string, unknown>): Response {
  const loanId = idOf(input);
  if (loanId) repo.delete(loanId);
  return seeOther("/");
}

// --- ルーティング ---

type Handler = (input: Record<string, unknown>) => Response;
const writes: Record<string, { methods: string[]; handler: Handler }> = {
  "/loans": { methods: ["POST"], handler: doCreateLoan },
  "/loan-update": { methods: ["POST", "PUT"], handler: doUpdateLoan },
  "/loan-return": { methods: ["POST", "PUT"], handler: doReturnLoan },
  "/loan-undo-return": { methods: ["POST", "PUT"], handler: doUndoReturn },
  "/loan-delete": { methods: ["POST", "DELETE"], handler: doDeleteLoan },
};

async function handle(req: Request): Promise<Response> {
  const url = new URL(req.url);
  const path = url.pathname;
  const method = req.method === "HEAD" ? "GET" : req.method;

  if (method === "GET") {
    if (path === "/" || path === "/loans") return goLoanIndex(url);
    if (path === "/loan") return goLoan(url);
    const m = /^\/css\/([a-z0-9]+\.css)$/.exec(path);
    if (m && css.has(m[1])) {
      return new Response(css.get(m[1]), { headers: { "Content-Type": "text/css; charset=utf-8" } });
    }
  }

  const w = writes[path];
  if (w) {
    if (!w.methods.includes(method)) {
      return new Response(errorPage(MSG_NO_PAGE), { status: 405, headers: { ...HTML, Allow: w.methods.join(", ") } });
    }
    const input = await readInput(req, url);
    if (input === null) return invalid();
    return w.handler(input);
  }

  return noPage();
}

const server = Bun.serve({
  hostname: "127.0.0.1",
  port,
  async fetch(req) {
    try {
      return await handle(req);
    } catch (e) {
      console.error(e);
      return html(errorPage("うまく動きませんでした。もう一度お試しください。"), 500);
    }
  },
});

console.log(`lend: http://${server.hostname}:${server.port}/ (db: ${dbPath})`);
