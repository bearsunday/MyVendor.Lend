# 貸した物の記録（`lend`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの [Kata](https://github.com/bearsunday/BEAR.Kata/blob/1.x/index.md) で実装するかの対応。Kata のリンク先は `https://github.com/bearsunday/BEAR.Kata/blob/1.x/kata/<名前>.md`。

| 遷移 | リソース | Kata |
|---|---|---|
| `goLoanIndex` | `GET app://self/loans` | `db-read-list-pager` `db-entity-factory` `hal-link` |
| `goLoan` | `GET app://self/loan` | `api-get-hal-resource` `db-read-one-entity` `db-entity-factory` `not-found-response` `hal-link` |
| `doCreateLoan` | `POST app://self/loans` | `api-post-input-dto` `json-schema-validation` `db-command-write` |
| `doUpdateLoan` | `PUT app://self/loan-update` | `api-put-tristate-input` `json-schema-validation` `not-found-response` |
| `doReturnLoan` `doUndoReturn` | `PUT app://self/loan-return` `PUT app://self/loan-undo-return` | `state-transition-resource` `not-found-response` |
| `doDeleteLoan` | `DELETE app://self/loan-delete` | `api-delete-no-content` `not-found-response` |

どの遷移にも共通して使う Kata: `semantic-fake-data`、`json-schema-generated`、`fake-sql-query`、`src-layout`。HTML のページは `page-resource-list`、`page-resource-qiq-detail`、`admin-prg-form`、`csrf-same-origin-protection`。

## 実装の前に決めたこと

選んだ Kata の「着手前チェック」が問うことへの答えと、[stories.md](stories.md) の決まりの実現方法。

| 問い・決まり | 決めたこと |
|---|---|
| 記録の自然キー | 無い（同じ物・同じ相手の記録が 2 つあってよい）。`loanId` はアプリが INSERT の前に発行する文字列（UUID）。作成の応答は `201` と `Location`、読み戻しは `Location` の GET に任せる。`lastInsertId` は使わない。 |
| 一覧と 1 件 | 一覧 `loans` と 1 件 `loan` を別のリソースにする。一覧のメソッドは `list()`、SQL は `loan_list.sql`。 |
| `doCreateLoan` の入力 | 3 項目で `lentOn` を省略できるので DTO（`LoanCreateInput`）。`lentOn` が無いか空文字なら、時計の今日（日本の日付）にする。 |
| `doUpdateLoan` の入力 | DTO（`LoanUpdateInput`）。どの項目も `string\|null $x = null` で受け、`null`（送らなかった）は元のまま、値は置き換える。3 項目とも空にできない（名前は必須、貸した日は外せない）ので、空の名前はスキーマで 400、空の `lentOn` は「送らなかった」と同じに扱い元のまま。ALPS が idempotent なので PUT。 |
| 名前の決まり | `itemName`・`borrowerName` は必須、`maxLength: 50`、`"pattern": "\\S"`（空白だけを断る）。入力の前後の空白は入力クラスで `trim()` する。 |
| 貸した日の決まり | `lentOn` は日付だけ（`YYYY-MM-DD`、`format: date`）。明日以降は 400 と `message` の body（スキーマでは今日と比べられないので、リソースが時計の今日と比べる）。過ぎた日は通す。 |
| 返してもらった日 | `returnedOn` は日付だけ。印をつけた時点の時計の今日（`Asia/Tokyo` の日付）。まだなら `null`。 |
| `returned` | 列を持たない。`returnedOn` が `null` でなければ `true`。 |
| 印をつける・外す | フィールドの編集（`loan-update`）と分け、遷移ごとのリソースにする。ALPS が idempotent で繰り返しを成功と約束しているので、繰り返しても 409 にせず、`loan?loanId=` へ 303。印のついた物にもう一度つけても `returnedOn` を上書きしない（`WHERE returned_on IS NULL`）。 |
| 見つからないとき | 例外を投げず、404 と `message` の body を返す。書き込み（直す・印・消す）も、記録が無ければ 404。 |
| 削除 | あれば `/loans` へ 303（Kata の 204 ではなく、ほかの書き込みと同じ 303）。無ければ 404。 |
| 一覧の並び | `returned_on IS NOT NULL`（まだが先）、まだの物は `lent_on` の古い順、返してもらった物は `returned_on` の新しい順、最後に `id`（ページの境目を安定させるため。利用者には「同じ日の並びは決めない」）。 |
| ページング | 1 ページ 20 件で固定。範囲外の `page` は最初か最後のページに丸める。body は `page` と `lastPage` を持つ。記録が 0 件でも `lastPage` は 1。 |
| 書き込みの応答 | 作成（POST）は `201` と `Location`、body は `loanId`。PUT と DELETE は遷移の `rt` の状態へ `303` と `Location`、body は空。400（貸した日）・404 は `message` を持つ body。 |
| 専用のパス | ページが POST する遷移は、App と Page で同じ専用のパスにする: `/loan-update`・`/loan-return`・`/loan-undo-return`・`/loan-delete`。作成はページも `/loans` へ POST。 |
| 時計と ID | `ClockInterface`（`DateTimeImmutable` を返す）と `IdGeneratorInterface`。テストは Fake の固定値。 |
| リンクの宣言と出し分け | 各状態から行ける遷移を `#[Link]` ですべて宣言し、どれを見せるかはテンプレートが決める（印のある記録には「印を外す」だけ、ない記録には「印をつける」だけ）。ページが出さないリンクをたどる row は `apiOnly()` に置く。 |
| `#[Embed]` | 使わない。body はリテラルの配列を代入する。 |
| link rel | ALPS の遷移の id をそのまま使う。 |

## BDR の対応表

- エンティティ: `Loan(loanId, itemName, borrowerName, lentOn, returnedOn)`（`returned` は `returnedOn` から導く）
- テーブル: `loans(id, item_name, borrower_name, lent_on, returned_on)`

### 読み取り側（状態 → 読む SQL）

| 状態 | 読む SQL（Query のメソッド → SQL id） | 持つ値 |
|---|---|---|
| `LoanIndex` | `LoanQueryInterface::list()` → `loan_list` | 記録の一覧（まだが先・決まりの順）、`page`、`lastPage` |
| `Loan` | `LoanQueryInterface::item()` → `loan_item` | 1 件の全項目 |

### 書き込み側（遷移 → Command と、DB が守る不変条件）

| 遷移 | Command → SQL id | DB が守ること | 繰り返したとき |
|---|---|---|---|
| `doCreateLoan` | `LoanCommandInterface::add()` → `loan_add` | `item_name`・`borrower_name`・`lent_on` が NOT NULL | 記録がもう 1 件できる |
| `doUpdateLoan` | `LoanCommandInterface::update()` → `loan_update` | `returned_on` に触れない | 同じ結果 |
| `doReturnLoan` | `LoanCommandInterface::markReturned()` → `loan_mark_returned` | `WHERE returned_on IS NULL`。返してもらった日を上書きしない | `returnedOn` は最初の値のまま |
| `doUndoReturn` | `LoanCommandInterface::unmarkReturned()` → `loan_unmark_returned` | `returned_on` を NULL にする | 同じ結果 |
| `doDeleteLoan` | `LoanCommandInterface::delete()` → `loan_delete` | 無し | 404 |

## 横断する Kata

| 関心 | 決めたこと |
|---|---|
| ログインと権限 | 作らない。使うのは 1 人で、相手の名前は利用者だけが見る（[stories.md](stories.md)）。人ごとに分けるなら `admin-session-login` と `resource-permission-authorization`。 |
| CSRF | ページの POST を `csrf-same-origin-protection` で守る。門は Page にだけ付け、App には付けない。付け忘れを見つけるテスト（Page の POST メソッドすべてに属性があるか）を入れる。 |
| キャッシュ | 入れない。書き込みのたびに一覧が変わり、読むのも 1 人だけ。 |
| 失敗の見せ方 | 記録が見つからない 404 と、貸した日が明日以降の 400 は、App の body の `message` ではなく、ページが `partial/Message` で決まりの文と一覧へのリンクを出す。入力の誤り（空・空白だけ・51 文字以上の名前、必須の引数が無い POST、日付の形の違い）は 400、無いパスは 404 で、`QiqErrorModule` が `templates/Error.php` を描く。どちらもエラーの JSON とサーバのパスは出さない。 |
| 入口 | `/` を開いたら `/loans` へ 303。 |
| 時刻 | 日付だけを扱い、時刻は持たない。「今日」は `Asia/Tokyo` の日付。 |
| 画面の言語 | 文言は `Messages`（英語）が持ち、`JapaneseMessages` が日本語に上書きする。`HtmlModule` は日本語を、`en-` のコンテキスト（`EnModule`）は英語を束縛する。ALPS の用語は `title` と同じ語にする。リソースの body と JSON の API は言語で変わらない。英語の ALPS は `en/`、見本データの対訳は `var/fake/en/names.json` に置き、日本語版とのずれは `tests/Language/` が見つける。 |
