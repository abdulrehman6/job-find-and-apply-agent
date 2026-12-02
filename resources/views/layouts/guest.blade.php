<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'JobPilot' }}</title>
    <style>
        body { margin: 0; font-family: Georgia, serif; background: #1c1917; color: #1c1917; }
        .wrap { max-width: 420px; margin: 8vh auto; background: #fafaf9; padding: 1.5rem; border-radius: 16px; }
        input { width: 100%; padding: .6rem; margin-top: .25rem; }
        label { display: block; margin-top: .8rem; }
        button { margin-top: 1rem; background: #9a3412; color: white; border: 0; border-radius: 8px; padding: .6rem 1rem; }
        .errors { background: #fee2e2; padding: .6rem; border-radius: 8px; }
    </style>
</head>
<body>
<div class="wrap">
    @yield('content')
</div>
</body>
</html>
