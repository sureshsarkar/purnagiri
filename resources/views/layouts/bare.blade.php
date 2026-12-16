<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>{{ $title ?? 'Print' }}</title>@vite(['resources/css/app.css'])</head>
<body class="bg-white p-4">@yield('content')</body></html>
