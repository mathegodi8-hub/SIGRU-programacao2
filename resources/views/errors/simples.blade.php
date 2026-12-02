<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGRU — {{ $titulo }}</title>
    <link rel="stylesheet" href="{{ asset('lib/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="login-page">
    <main class="login-box text-center">
        <div class="card mb-3"><div class="card-body">
            <h1 class="h4">{{ $titulo }}</h1>
            <p class="mb-3">{{ $texto }}</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Ir para o início</a>
        </div></div>
    </main>
</body>
</html>
