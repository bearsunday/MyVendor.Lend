<!DOCTYPE html>
<html lang="{{h messages()->language }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}{{h messages()->appName }}{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/loans">{{h messages()->appName }}</a>
    <nav>
      <a href="/loans" class="goLoanIndex" title="{{h messages()->viewList }}">{{h messages()->list }}</a>
    </nav>
  </header>
  <main>
    {{= getContent() }}
  </main>
  <footer>{{h messages()->appName }}</footer>
</body>
</html>
