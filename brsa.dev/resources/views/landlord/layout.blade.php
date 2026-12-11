<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('Administration centrale')) · BRSAFRICA</title>
    <link rel="icon" type="image/png" href="{{ asset('logo/brsa-official-favicon.png') }}">
    <style>
        :root {
            --navy: #0F2C4C; --deep: #091C31; --blue: #1D4370; --gold: #B8892B;
            --gold-soft: #F3E9D2; --bg: #F4F6F8; --text: #1F2933; --muted: #5B6774;
            --line: #C7D0DA; --ok: #1E7B4F; --warn: #B7791F; --bad: #B3261E;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', 'Segoe UI', Arial, sans-serif; background: var(--bg); color: var(--text); font-size: 14px; }
        a { color: var(--blue); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .ll-top { background: var(--navy); color: #fff; display: flex; align-items: center; justify-content: space-between; padding: 10px 22px; gap: 16px; }
        .ll-top img { height: 34px; width: auto; background: #fff; border-radius: 6px; padding: 3px 8px; }
        .ll-top .brand { font-weight: 700; letter-spacing: .03em; }
        .ll-top .brand small { display: block; font-weight: 400; color: #C9D6E4; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; }
        .ll-top nav { display: flex; align-items: center; gap: 14px; }
        .ll-top nav a, .ll-top nav button { color: #fff; font-size: 13px; }
        .ll-top nav button { background: transparent; border: 1px solid rgba(255,255,255,.4); border-radius: 6px; padding: 5px 10px; cursor: pointer; }
        .ll-main { max-width: 1180px; margin: 26px auto 60px; padding: 0 18px; }
        .ll-card { background: #fff; border: 1px solid #E3E8EE; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(15,44,76,.05); }
        .ll-card + .ll-card { margin-top: 18px; }
        .ll-grid { display: grid; gap: 14px; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom: 18px; }
        .ll-stat { background: #fff; border: 1px solid #E3E8EE; border-radius: 12px; padding: 14px 16px; }
        .ll-stat .n { font-size: 26px; font-weight: 800; color: var(--navy); }
        .ll-stat .l { color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .06em; }
        h1 { font-size: 22px; margin: 0 0 6px; color: var(--navy); }
        h2 { font-size: 17px; margin: 0 0 12px; color: var(--navy); }
        .muted { color: var(--muted); }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #EDF1F5; vertical-align: middle; }
        th { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .badge.active { background: #E3F4EA; color: var(--ok); }
        .badge.pending, .badge.provisioning { background: #FDF1DC; color: var(--warn); }
        .badge.suspended, .badge.archived { background: #FBE7E5; color: var(--bad); }
        .btn { display: inline-block; border: 0; border-radius: 8px; padding: 7px 12px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-primary { background: var(--navy); color: #fff; }
        .btn-gold { background: var(--gold); color: #fff; }
        .btn-outline { background: #fff; border: 1px solid var(--line); color: var(--text); }
        .btn-danger { background: #fff; border: 1px solid #E6B8B4; color: var(--bad); }
        .btn:hover { opacity: .9; text-decoration: none; }
        .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; }
        .alert-success { background: #E3F4EA; color: var(--ok); }
        .alert-error { background: #FBE7E5; color: var(--bad); }
        .ll-login { max-width: 420px; margin: 8vh auto 0; }
        .ll-login .ll-card { padding: 30px; }
        .ll-login img { display: block; margin: 0 auto 18px; width: 220px; max-width: 100%; height: auto; }
        .ll-login h1 { text-align: center; }
        .ll-login p { text-align: center; }
        label { display: block; font-weight: 600; margin-bottom: 12px; font-size: 13px; }
        input[type=email], input[type=password], input[type=text] { width: 100%; margin-top: 5px; padding: 10px 12px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px; }
        input:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 3px rgba(29,67,112,.12); }
        .ll-login button { width: 100%; padding: 11px; font-size: 14px; }
        .kv { display: grid; grid-template-columns: 190px 1fr; gap: 8px 16px; font-size: 13px; }
        .kv dt { color: var(--muted); }
        .kv dd { margin: 0; font-weight: 600; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .empty { text-align: center; color: var(--muted); padding: 30px 0; }
        @media (max-width: 900px) { .ll-grid { grid-template-columns: repeat(2, minmax(0,1fr)); } .kv { grid-template-columns: 1fr; } }
        @media (max-width: 560px) { .ll-grid { grid-template-columns: 1fr; } .ll-top { flex-wrap: wrap; } table { font-size: 12px; } }
    </style>
</head>
<body>
    <header class="ll-top">
        <a href="{{ route('landlord.tenants') }}" style="display:flex;align-items:center;gap:12px;color:#fff">
            <img src="{{ asset('logo/brsa-official-logo.png') }}" alt="BRSAFRICA">
            <span class="brand">BRSA Business Suite<small>{{ __('Administration centrale') }}</small></span>
        </a>
        <nav>
            @auth('central')
                <span>{{ auth('central')->user()->name }}</span>
                <form method="POST" action="{{ route('landlord.logout') }}">@csrf<button type="submit">{{ __('Déconnexion') }}</button></form>
            @endauth
        </nav>
    </header>

    <main class="ll-main">
        @if(session('message'))
            <div class="alert alert-success">{{ session('message') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-error">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
