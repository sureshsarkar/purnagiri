@extends('layouts.public', ['title' => 'Reset Password', 'noindex' => true])
@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <form method="POST" action="{{ route('admin.password.update') }}" class="card border-deco space-y-4 p-6">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <h1 class="text-center text-2xl font-bold text-maroon-800">Reset Password</h1>
        <div><label class="label" for="email">Email</label><input class="field" id="email" type="email" name="email" value="{{ old('email', $email) }}" required>
            @error('email')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="password">New password (min 6 characters)</label><input class="field" id="password" type="password" name="password" required autocomplete="new-password">
            @error('password')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="password_confirmation">Confirm password</label><input class="field" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
        <button class="btn btn-primary w-full">Reset password</button>
    </form>
</div>
@endsection
