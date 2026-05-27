<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LanguageByExample — Connexion</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: var(--color-bg);
        }
        .login-wrap {
            width: 100%;
            max-width: 380px;
            padding: 0 1rem;
        }
        .login-box {
            background: var(--color-white);
            border-radius: 10px;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--color-border);
        }
        .login-brand {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .login-brand h1 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--color-primary);
        }
        .login-brand p {
            font-size: 0.85rem;
            color: var(--color-text-muted);
            margin-top: 0.3rem;
        }
        .login-box .btn {
            width: 100%;
            padding: 0.6rem;
            font-size: 1rem;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="login-wrap">
        <div class="login-box">
            <div class="login-brand">
                <h1>LanguageByExample</h1>
                <p>Connectez-vous pour accéder à l'application</p>
            </div>

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form method="POST" action="/login">
                @csrf
                <div class="form-group">
                    <label for="login">Identifiant</label>
                    <input type="text" id="login" name="login"
                           class="form-control" autofocus autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password"
                           class="form-control" autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary">
                    Se connecter
                </button>
            </form>
        </div>
    </div>
</body>
</html>
