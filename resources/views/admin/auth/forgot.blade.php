@extends('layouts.public', ['title' => 'Forgot Password', 'noindex' => true])
@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <form method="POST" action="{{ route('admin.password.email') }}" class="card border-deco space-y-4 p-6">
        @csrf
        <h1 class="text-center text-2xl font-bold text-maroon-800">Forgot Password</h1>
        <div><label class="label" for="email">Admin email</label><input class="field" id="email" type="email" name="email" value="{{ old('email') }}" required>
            @error('email')<p class="err">{{ $message }}</p>@enderror</div>
        <button class="btn btn-primary w-full">Send reset link</button>
        <p class="text-center text-sm"><a href="{{ route('admin.login') }}" class="font-bold text-saffron-700 underline">Back to login</a></p>
    </form>
</div>
@endsection
