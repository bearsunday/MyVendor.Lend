// SQLite の読み書き。SQL は var/db/sql のファイルをそのまま読んで使う。
import { Database } from "bun:sqlite";
import { existsSync, mkdirSync, readFileSync } from "node:fs";
import { dirname, join } from "node:path";

const ROOT = join(import.meta.dir, "..");

const sqlCache = new Map<string, string>();
function sql(name: string): string {
  let s = sqlCache.get(name);
  if (s === undefined) {
    s = readFileSync(join(ROOT, "var/db/sql", `${name}.sql`), "utf8");
    sqlCache.set(name, s);
  }
  return s;
}

const CREATE_TABLE = `
CREATE TABLE IF NOT EXISTS loans (
  id            TEXT PRIMARY KEY,
  item_name     TEXT NOT NULL,
  borrower_name TEXT NOT NULL,
  lent_on       TEXT NOT NULL,
  returned_on   TEXT
)`;

export interface Loan {
  loanId: string;
  itemName: string;
  borrowerName: string;
  lentOn: string;
  returned: boolean;
  returnedOn: string | null;
}

interface Row {
  id: string;
  item_name: string;
  borrower_name: string;
  lent_on: string;
  returned_on: string | null;
}

function toLoan(r: Row): Loan {
  return {
    loanId: r.id,
    itemName: r.item_name,
    borrowerName: r.borrower_name,
    lentOn: r.lent_on,
    returned: r.returned_on !== null,
    returnedOn: r.returned_on,
  };
}

export class LoanRepository {
  private db: Database;

  constructor(path: string) {
    const fresh = !existsSync(path);
    if (fresh) mkdirSync(dirname(path), { recursive: true });
    this.db = new Database(path, { create: true, strict: true });
    this.db.exec("PRAGMA journal_mode = WAL");
    if (fresh) this.seed();
  }

  private seed(): void {
    const lines = readFileSync(join(ROOT, "var/fake/loan.jsonl"), "utf8")
      .split("\n")
      .filter((l) => l.trim() !== "");
    this.db.transaction(() => {
      this.db.exec(CREATE_TABLE);
      for (const line of lines) {
        const r = JSON.parse(line);
        this.add(r.loanId, r.itemName, r.borrowerName, r.lentOn);
        if (r.returnedOn) this.markReturned(r.loanId, r.returnedOn);
      }
    })();
  }

  list(): Loan[] {
    return (this.db.query(sql("loan_list")).all() as Row[]).map(toLoan);
  }

  item(loanId: string): Loan | null {
    const row = this.db.query(sql("loan_item")).get({ loanId }) as Row | null;
    return row ? toLoan(row) : null;
  }

  add(loanId: string, itemName: string, borrowerName: string, lentOn: string): void {
    this.db.query(sql("loan_add")).run({ loanId, itemName, borrowerName, lentOn });
  }

  update(loanId: string, itemName: string, borrowerName: string, lentOn: string): void {
    this.db.query(sql("loan_update")).run({ loanId, itemName, borrowerName, lentOn });
  }

  markReturned(loanId: string, returnedOn: string): void {
    this.db.query(sql("loan_mark_returned")).run({ loanId, returnedOn });
  }

  unmarkReturned(loanId: string): void {
    this.db.query(sql("loan_unmark_returned")).run({ loanId });
  }

  delete(loanId: string): void {
    this.db.query(sql("loan_delete")).run({ loanId });
  }
}
