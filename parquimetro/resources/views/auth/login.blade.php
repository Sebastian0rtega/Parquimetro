<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | Parquímetro</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <main class="auth-page">
        <section class="auth-card">
            <h1>Parquímetro</h1>
            <p>Inicia sesión para continuar.</p>

            @if ($errors->any())
                <p class="error" role="alert">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf

                <label for="email">Correo electrónico</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    required
                    autofocus
                >

                <label for="password">Contraseña</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                >

                <label class="remember-option" for="remember">
                    <input id="remember" name="remember" type="checkbox" value="1">
                    Mantener la sesión iniciada
                </label>

                <button type="submit">Iniciar sesión</button>
            </form>
        </section>
    </main>
</body>
</html>
