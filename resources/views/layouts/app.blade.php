<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: #f4f5f7; color: #1f2933; }
        .wrap { max-width: 960px; margin: 0 auto; padding: 24px 16px; }
        h1 { font-size: 22px; margin: 0 0 16px; }
        .card { background: #fff; border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.08); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { color: #6b7280; font-weight: 600; }
        .btn { display: inline-block; padding: 8px 14px; border-radius: 6px; border: 0; font-size: 14px; cursor: pointer; text-decoration: none; background: #2563eb; color: #fff; }
        .btn-light { background: #e5e7eb; color: #1f2933; }
        .btn-danger { background: #dc2626; }
        .btn-sm { padding: 5px 10px; font-size: 13px; }
        .row { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .b-aws, .b-cache { background: #dcfce7; color: #166534; }
        .b-env { background: #e5e7eb; color: #374151; }
        .b-error { background: #fee2e2; color: #991b1b; }
        .kv { display: grid; grid-template-columns: 140px 1fr; gap: 6px 12px; font-size: 14px; margin: 12px 0 0; }
        .kv dt { color: #6b7280; }
        .kv dd { margin: 0; font-family: monospace; word-break: break-all; }
        .flash { background: #dbeafe; color: #1e40af; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .error { background: #fee2e2; color: #991b1b; padding: 10px 14px; border-radius: 6px; margin-top: 12px; font-size: 14px; word-break: break-word; }
        label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 6px; }
        input, select, textarea { width: 100%; padding: 9px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; margin-bottom: 4px; font-family: inherit; background: #fff; }
        textarea { min-height: 90px; resize: vertical; }
        .nav { display: flex; gap: 6px; margin-bottom: 16px; }
        .nav a { padding: 6px 12px; border-radius: 6px; text-decoration: none; color: #374151; font-size: 14px; }
        .nav a.on { background: #fff; color: #2563eb; font-weight: 600; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .field { margin-bottom: 16px; }
        .field small { color: #dc2626; }
        .actions { display: flex; gap: 6px; }
        .actions form { margin: 0; }
    </style>
</head>
<body>
<div class="wrap">
    <nav class="nav">
        <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'on' : '' }}">Users</a>
        <a href="{{ route('smtp.index') }}" class="{{ request()->routeIs('smtp.*') ? 'on' : '' }}">SMTP checker</a>
    </nav>
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @yield('content')
</div>
</body>
</html>
