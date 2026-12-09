<!doctype html>
<html lang="ru" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ match ($page['view']) {
        'login' => 'Вход', 'rules' => 'Правила анализа', 'dialogue' => $page['dialogue']['subject'], default => 'Диалоги',
    } }} — Диалог</title>
    @vite('resources/js/app.js')
</head>
<body>
    <div id="app"></div>
    <script type="application/json" id="page-data">@json($page)</script>
</body>
</html>
