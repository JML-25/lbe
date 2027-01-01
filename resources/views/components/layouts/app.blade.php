<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LanguageByExample{{ isset($title) ? ' — ' . $title : '' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @livewireStyles
    <style>
        /* ── Menu hamburger (mobile uniquement) ─────────────────── */
        .nav-toggle {
            display: none;
            flex-direction: column;
            justify-content: center;
            gap: 5px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 4px;
            margin-left: auto;
        }
        .nav-toggle span {
            display: block;
            width: 24px;
            height: 2px;
            background: white;
            border-radius: 2px;
            transition: all 0.25s;
        }
        .nav-toggle.open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
        .nav-toggle.open span:nth-child(2) { opacity: 0; }
        .nav-toggle.open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

        .nav-logout {
            margin-left: auto;
            color: rgba(255,255,255,0.65);
            font-size: 0.82rem;
            padding: 0.25rem 0.6rem;
            border-radius: 4px;
            border: 1px solid rgba(255,255,255,0.25);
            transition: all 0.15s;
            white-space: nowrap;
        }
        .nav-logout:hover { background: rgba(255,255,255,0.15); color: white; text-decoration: none; }

        @media (max-width: 680px) {
            nav.main-nav {
                flex-wrap: wrap;
                height: auto;
                padding: 0.6rem 1rem;
                gap: 0;
            }
            .nav-brand { flex: 1; }
            .nav-toggle { display: flex; margin-left: 0.5rem; }
            .nav-logout { margin-left: 0.5rem; font-size: 0.75rem; padding: 0.2rem 0.5rem; }

            .nav-links {
                display: none;
                flex-direction: column;
                width: 100%;
                padding: 0.4rem 0 0.2rem;
                gap: 0;
            }
            .nav-links.open { display: flex; }

            nav.main-nav a {
                padding: 0.6rem 0.5rem;
                border-radius: 0;
                border-top: 1px solid rgba(255,255,255,0.1);
                font-size: 0.95rem;
            }
        }

        @media (min-width: 681px) {
            .nav-links { display: flex !important; gap: 1.5rem; }
            .nav-toggle { display: none; }
        }
    </style>
</head>
<body>

<nav class="main-nav">
    <span class="nav-brand">LanguageByExample</span>

    <button class="nav-toggle" id="navToggle" onclick="toggleMenu()" aria-label="Menu">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <div class="nav-links" id="navLinks">
        <a href="{{ route('cards.index') }}"
           class="{{ request()->routeIs('cards.index') ? 'active' : '' }}">
            Gérer les fiches
        </a>
        <a href="{{ route('cards.import') }}"
           class="{{ request()->routeIs('cards.import') ? 'active' : '' }}">
            Importer
        </a>
        <a href="{{ route('sessions.index') }}"
           class="{{ request()->routeIs('sessions.*') ? 'active' : '' }}">
            Sessions
        </a>
        <a href="{{ route('cards.review') }}"
           class="{{ request()->routeIs('cards.review') ? 'active' : '' }}">
            Réviser
        </a>
        <a href="{{ route('offline') }}"
           class="{{ request()->routeIs('offline') ? 'active' : '' }}">
            Réviser offline
        </a>
    </div>

    <a href="{{ route('logout') }}" class="nav-logout">Déconnexion</a>
</nav>

<div class="container">
    {{ $slot }}
</div>

@livewireScripts

<script>
    function toggleMenu() {
        const toggle = document.getElementById('navToggle');
        const links  = document.getElementById('navLinks');
        toggle.classList.toggle('open');
        links.classList.toggle('open');
    }
    document.querySelectorAll('.nav-links a').forEach(a => {
        a.addEventListener('click', () => {
            document.getElementById('navToggle').classList.remove('open');
            document.getElementById('navLinks').classList.remove('open');
        });
    });
</script>
</body>
</html>
