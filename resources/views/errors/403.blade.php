<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Access Denied</title>
@vite(['resources/css/app.css'])</head>
<body class="flex min-h-screen items-center justify-center bg-cream p-4">
    <div class="card border-deco max-w-lg p-8 text-center">
        <div class="text-5xl">🔒</div>
        <h1 class="mt-3 text-2xl font-bold text-maroon-800">Access Denied</h1>
        <p class="mt-3 text-lg">You do not have permission to perform this action. Please contact the Super Admin.</p>
        <p class="mt-1 text-sm text-stone-500">HTTP 403 – Forbidden</p>
        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ url('/admin') }}" class="btn btn-primary btn-sm">Back to dashboard</a>
            <a href="{{ url('/') }}" class="btn btn-ghost btn-sm">Website</a>
        </div>
    </div>
</body></html>
