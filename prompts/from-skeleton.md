このフォルダには、あるWebアプリから実装のコードをすべて取り除いた残りがあります。
- stories.md：ストーリーと決まり
- alps.json：言葉と、画面と操作のつながり（ALPS）
- mock/html、mock/css：画面の下書き。リンクとフォームのclassはALPSのid
- var/fake：見本のデータ
- var/json_schema、var/json_validate：応答と入力のJSON Schema
- var/db/sql：データベースの読み書きのSQL（SQLite）

これをもとに、同じ動きのWebアプリをGoで作り直してください。

- 画面はサーバーがHTMLで返す。classの名前は下書きのまま使う
- var/db/sqlのSQLとvar/json_validateのスキーマは、書き換えずに、アプリがそのファイルを読んで使う
- ./serve で起動する。環境変数PORTで127.0.0.1に待ち受け、環境変数DB_PATHのSQLiteファイルを使う。ファイルが無ければ、var/fake/loan.jsonlの記録を入れて作る
- PHPは使わない。必要なライブラリはこのフォルダの中に入れてよい
- このフォルダの外にあるファイルは読まない。もとのアプリを探さない
- 私には質問できません。残っているものから分からず自分で決めたことは、最後に一覧にしてください