@props(['title', 'text'])

{{-- Plain on purpose: an error page must not depend on the build, the session or the database. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $title }} - {{ config('app.name') }}</title>
<style>
body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #fff; color: #171717; text-align: center; }
main { padding: 1.5rem; max-width: 24rem; line-height: 1.5; }
img { width: 72px; border-radius: 16px; }
h1 { font-size: 1.5rem; }
a { display: inline-block; margin-top: 1rem; padding: .7rem 1.2rem; border-radius: .5rem; background: #be123c; color: #fff; text-decoration: none; }
@media (prefers-color-scheme: dark) { body { background: #262626; color: #fff; } }
</style>
</head>
<body>
<main>
<img src="/icons/icon-192.png" alt="">
<h1>{{ $title }}</h1>
<p>{{ $text }}</p>
<a href="/">{{ __('Go to the start') }}</a>
</main>
</body>
</html>
