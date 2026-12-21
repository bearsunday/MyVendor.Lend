<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}貸した物の記録{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/loans">貸した物の記録</a>
    <nav>
      <a href="/loans" class="goLoanIndex" title="一覧を見る">一覧を見る</a>
    </nav>
  </header>
  <main>
    {{= getContent() }}
  </main>
  <footer>貸した物の記録</footer>
</body>
</html>
