<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'JobPilot' }}</title>
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        body { margin: 0; font-family: Georgia, "Times New Roman", serif; background: #f4f1ea; color: #1c1917; }
        a { color: #9a3412; }
        .shell { display: grid; grid-template-columns: 220px 1fr; min-height: 100vh; }
        aside { background: #1c1917; color: #fafaf9; padding: 1.25rem; }
        aside a { color: #fafaf9; text-decoration: none; display: block; padding: .45rem 0; }
        main { padding: 1.5rem 2rem; }
        .card { background: white; border: 1px solid #e7e5e4; border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .55rem .4rem; border-bottom: 1px solid #e7e5e4; vertical-align: top; }
        input, textarea, select { width: 100%; padding: .55rem .7rem; border: 1px solid #d6d3d1; border-radius: 8px; font: inherit; }
        button, .button { background: #9a3412; color: white; border: 0; border-radius: 8px; padding: .55rem .9rem; cursor: pointer; text-decoration: none; display: inline-block; }
        .secondary { background: #44403c; }
        .quiet { background: #e7e5e4; color: #1c1917; }
        .flash { background: #ecfccb; border-radius: 8px; padding: .75rem 1rem; margin-bottom: 1rem; }
        .errors { background: #fee2e2; border-radius: 8px; padding: .75rem 1rem; margin-bottom: 1rem; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
        label { display: block; font-size: .9rem; margin: .8rem 0 .25rem; }
        @media (max-width: 800px) { .shell, .grid { display: block; } aside { padding-bottom: .5rem; } }
    </style>
</head>
<body>
<div class="shell">
    <aside>
        <strong>JobPilot</strong>
        <p style="color:#d6d3d1;font-size:.9rem;">Nothing is sent without your approval.</p>
        @auth
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('jobs.index') }}">Jobs</a>
            <a href="{{ route('approvals.index') }}">Pending</a>
            <a href="{{ route('applications.index') }}">Applications</a>
            <a href="{{ route('profile.edit') }}">Profile</a>
            <a href="{{ route('settings.edit') }}">Settings</a>
            <a href="{{ route('runs.index') }}">Run logs</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="secondary" type="submit">Log out</button></form>
        @endauth
    </aside>
    <main>
        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="errors">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>
