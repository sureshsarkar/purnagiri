@extends('layouts.admin', ['title' => 'Admin Profile'])
@section('content')
<div class="grid max-w-4xl gap-4 md:grid-cols-2">
    <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">@csrf @method('PUT')
        <h2 class="font-bold text-maroon-800">Profile</h2>
        <div><label class="label">Name</label><input class="field" name="name" value="{{ old('name', $user->name) }}" required></div>
        <div><label class="label">Email</label><input class="field" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
        <button class="btn btn-primary btn-sm">Save</button>
    </form>
    <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-3 rounded-xl bg-white p-5 shadow-sm">@csrf @method('PUT')
        <h2 class="font-bold text-maroon-800">Change password</h2>
        <div><label class="label">Current password</label><input class="field" type="password" name="current_password" required autocomplete="current-password"></div>
        <div><label class="label">New password (min 6 characters)</label><input class="field" type="password" name="password" required autocomplete="new-password"></div>
        <div><label class="label">Confirm new password</label><input class="field" type="password" name="password_confirmation" required autocomplete="new-password"></div>
        <button class="btn btn-primary btn-sm">Change password</button>
    </form>
</div>
@endsection
