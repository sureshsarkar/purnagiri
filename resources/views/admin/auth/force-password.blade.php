@extends('layouts.public', ['title' => 'Change Password', 'noindex' => true])
@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <form method="POST" action="{{ route('admin.password.force.update') }}" class="card border-deco space-y-4 p-6">
        @csrf
        <h1 class="text-center text-2xl font-bold text-maroon-800">Set a new password</h1>
        <p class="text-sm text-stone-600">For security you must change your temporary password before continuing.</p>
        @if($errors->any())<div class="rounded bg-red-50 p-2 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        <div><label class="label" for="cp">Current (temporary) password</label><input class="field" id="cp" type="password" name="current_password" required autocomplete="current-password"></div>
        <div><label class="label" for="np">New password (min 6 characters)</label><input class="field" id="np" type="password" name="password" required autocomplete="new-password"></div>
        <div><label class="label" for="np2">Confirm new password</label><input class="field" id="np2" type="password" name="password_confirmation" required autocomplete="new-password"></div>
        <button class="btn btn-primary w-full">Save password</button>
    </form>
    <form method="POST" action="{{ route('admin.logout') }}" class="mt-3 text-center">@csrf<button class="text-sm underline">Logout</button></form>
</div>
@endsection
