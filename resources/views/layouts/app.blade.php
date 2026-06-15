<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name') }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app"></div>

    @php($authUser = auth()->user()->load('role'))
    <script type="application/json" id="flow-data">{!! json_encode([
        'user' => [
            'id' => $authUser->id,
            'name' => $authUser->name,
            'username' => $authUser->username,
            'email' => $authUser->email,
            'role' => [
                'name' => $authUser->role?->name,
                'permissions' => \App\Services\Permission::merge($authUser->role?->permission),
            ],
        ],
        'permissions' => $authUser->role?->permission ?? [],
        'permissionSchema' => \App\Services\Permission::schema(),
        'appName' => config('app.name'),
        'logoutUrl' => route('logout'),
    ]) !!}</script>
    <script>window.FLOW = JSON.parse(document.getElementById('flow-data').textContent);</script>
</body>
</html>
