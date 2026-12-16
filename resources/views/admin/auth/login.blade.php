@extends('layouts.public', ['title' => 'Admin Login', 'noindex' => true])
@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <form method="POST" action="{{ route('admin.login') }}" class="card border-deco space-y-4 p-6">
        @csrf
        <h1 class="text-center text-2xl font-bold text-maroon-800">Super Admin Login</h1>
        <div><label class="label" for="email">Email</label><input class="field" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="password">Password</label><input class="field" id="password" type="password" name="password" required autocomplete="current-password"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="accent-saffron-600"> Remember me</label>
        <button class="btn btn-primary w-full">Login</button>
        <p class="text-center text-sm"><a href="{{ route('admin.password.request') }}" class="font-bold text-saffron-700 underline">Forgot password?</a></p>
    </form>
</div>
@endsection
