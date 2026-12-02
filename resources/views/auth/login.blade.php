<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGRU — Entrar</title>
    <link rel="stylesheet" href="{{ asset('lib/tabler-icons/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('lib/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="login-page">
    <main class="login-box">
        <div class="login-brand">
            <i class="ti ti-building-community" aria-hidden="true"></i>
            <h1>SIGRU</h1>
            <p>Restaurante Universitário · Unimontes</p>
        </div>
        <div class="card mb-3"><div class="card-body">
            @include('partials.alertas')
            <form method="POST" action="{{ route('login.entrar') }}">
                @csrf
                <div class="form-group mb-3">
                    <label class="form-label" for="login">Matrícula (frequentador) ou CPF (funcionário)</label>
                    <input class="form-control" type="text" id="login" name="login" value="{{ old('login') }}" inputmode="numeric"
                           autocomplete="username" maxlength="18" required autofocus>
                </div>
                <div class="form-group mb-3">
                    <label class="form-label" for="senha">Senha</label>
                    <input class="form-control" type="password" id="senha" name="senha" autocomplete="current-password" maxlength="72" required>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="ti ti-login"></i> Entrar</button>
            </form>
        </div></div>
        <p class="text-muted small text-center">Esqueceu a senha? Procure o administrador do RU.</p>
    </main>
</body>
</html>
