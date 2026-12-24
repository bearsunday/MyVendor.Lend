// サーバーが返す HTML。class の名前は mock/html の下書き（ALPS の id）のまま。
import type { Loan } from "./db";

export function esc(s: string): string {
  return s
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

const APP_TITLE = "貸した物の記録";

function layout(title: string, main: string): string {
  return `<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${esc(title)}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/">${APP_TITLE}</a>
    <nav>
      <a href="/" class="goLoanIndex" title="一覧を見る">一覧</a>
    </nav>
  </header>
  <main>
${main}
  </main>
</body>
</html>
`;
}

function returnedMark(loan: Loan): string {
  return loan.returned
    ? `<span class="returned" data-returned="true">返してもらった</span>`
    : `<span class="returned" data-returned="false">まだ</span>`;
}

function time(cls: string, date: string): string {
  return `<time class="${cls}" datetime="${esc(date)}">${esc(date)}</time>`;
}

function pageHref(page: number): string {
  return page === 1 ? "/" : `/?page=${page}`;
}

export function loanIndexPage(loans: Loan[], page: number, lastPage: number, today: string): string {
  const rows = loans
    .map((l) => {
      const id = esc(l.loanId);
      return `          <tr>
            <td><span class="loanId" hidden>${id}</span><a href="/loan?loanId=${id}" class="goLoan" title="記録を開く"><span class="itemName">${esc(l.itemName)}</span></a></td>
            <td class="borrowerName" data-label="相手">${esc(l.borrowerName)}</td>
            <td data-label="貸した日">${time("lentOn", l.lentOn)}</td>
            <td>${returnedMark(l)}</td>
            ${l.returnedOn ? `<td data-label="返してもらった日">${time("returnedOn", l.returnedOn)}</td>` : "<td></td>"}
          </tr>`;
    })
    .join("\n");

  const body =
    loans.length === 0
      ? `      <p class="noLoan">まだ記録はありません。</p>`
      : `      <table>
        <thead>
          <tr><th>物の名前</th><th>相手の名前</th><th>貸した日</th><th>返してもらったか</th><th>返してもらった日</th></tr>
        </thead>
        <tbody>
${rows}
        </tbody>
      </table>`;

  const prev = page > 1 ? `\n        <a href="${pageHref(page - 1)}" class="goLoanIndex" title="一覧を見る">前のページ</a>` : "";
  const next = page < lastPage ? `\n        <a href="${pageHref(page + 1)}" class="goLoanIndex" title="一覧を見る">次のページ</a>` : "";

  return layout(
    `貸した物の一覧 - ${APP_TITLE}`,
    `    <section class="LoanIndex">
      <h1>貸した物の一覧</h1>
      <form method="post" action="/loans" class="doCreateLoan">
        <label>物の名前 <input type="text" name="itemName" class="itemName" maxlength="50" required></label>
        <label>相手の名前 <input type="text" name="borrowerName" class="borrowerName" maxlength="50" required></label>
        <label>貸した日（空なら今日） <input type="date" name="lentOn" class="lentOn" max="${esc(today)}"></label>
        <button type="submit" title="貸したことを記録する">貸したことを記録する</button>
      </form>
${body}
      <nav>${prev}
        <span class="page">${page}</span> / <span class="lastPage">${lastPage}</span>${next}
      </nav>
    </section>`,
  );
}

export function loanPage(l: Loan, today: string): string {
  const id = esc(l.loanId);
  const hiddenId = `<input type="hidden" name="loanId" value="${id}" class="loanId">`;
  const returnedOnRow = l.returnedOn
    ? `\n        <div><dt>返してもらった日</dt><dd>${time("returnedOn", l.returnedOn)}</dd></div>`
    : "";
  const markForm = l.returned
    ? `      <form method="post" action="/loan-undo-return" class="doUndoReturn">
        ${hiddenId}
        <button type="submit" title="印を外す">印を外す</button>
      </form>`
    : `      <form method="post" action="/loan-return" class="doReturnLoan">
        ${hiddenId}
        <button type="submit" title="返してもらった印をつける">返してもらった印をつける</button>
      </form>`;

  return layout(
    `貸した記録 - ${APP_TITLE}`,
    `    <article class="Loan">
      <span class="loanId" hidden>${id}</span>
      <h1 class="itemName">${esc(l.itemName)}</h1>
      <dl>
        <div><dt>相手の名前</dt><dd class="borrowerName">${esc(l.borrowerName)}</dd></div>
        <div><dt>貸した日</dt><dd>${time("lentOn", l.lentOn)}</dd></div>
        <div><dt>返してもらったか</dt><dd>${returnedMark(l)}</dd></div>${returnedOnRow}
      </dl>

${markForm}

      <form method="post" action="/loan-update" class="doUpdateLoan">
        ${hiddenId}
        <label>物の名前 <input type="text" name="itemName" value="${esc(l.itemName)}" class="itemName" maxlength="50" required></label>
        <label>相手の名前 <input type="text" name="borrowerName" value="${esc(l.borrowerName)}" class="borrowerName" maxlength="50" required></label>
        <label>貸した日 <input type="date" name="lentOn" value="${esc(l.lentOn)}" class="lentOn" max="${esc(today)}"></label>
        <button type="submit" title="記録を直す">記録を直す</button>
      </form>

      <form method="post" action="/loan-delete" class="doDeleteLoan">
        ${hiddenId}
        <button type="submit" title="記録を消す">記録を消す</button>
      </form>
    </article>`,
  );
}

export function errorPage(message: string): string {
  return layout(
    APP_TITLE,
    `    <section>
      <p>${esc(message)}</p>
      <p><a href="/" class="goLoanIndex" title="一覧を見る">一覧に戻る</a></p>
    </section>`,
  );
}
