@extends('layouts.admin', ['title' => $u->exists ? 'Edit Staff' : 'Add New Staff'])
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $u->exists ? route('admin.staff.update', $u) : route('admin.staff.store') }}" class="space-y-6">
    @csrf @if($u->exists) @method('PUT') @endif
    <div class="grid gap-4 rounded-xl bg-white p-5 shadow-sm md:grid-cols-2">
        <div><label class="label" for="fn">Staff full name *</label><input class="field" id="fn" name="full_name" value="{{ old('full_name', $u->full_name) }}" required>@error('full_name')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="em">Email address *</label><input class="field" id="em" type="email" name="email" value="{{ old('email', $u->email) }}" required>@error('email')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="mb">Mobile number *</label><input class="field" id="mb" name="mobile_number" inputmode="numeric" maxlength="10" value="{{ old('mobile_number', $u->mobile_number) }}" required>@error('mobile_number')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="gn">Gender *</label><select class="field" id="gn" name="gender" required>@foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $l)<option value="{{ $k }}" @selected(old('gender', $u->gender) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div><label class="label" for="ds">Designation</label><input class="field" id="ds" name="designation" value="{{ old('designation', $u->designation) }}"></div>
        <div><label class="label" for="ph">Profile photo (JPG/PNG, max 2 MB)</label><input class="field" id="ph" type="file" name="profile_photo" accept="image/png,image/jpeg">@error('profile_photo')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="md:col-span-2"><label class="label" for="ad">Address</label><textarea class="field" id="ad" name="address" rows="2">{{ old('address', $u->address) }}</textarea></div>
        <div><label class="label">Employee ID</label><input class="field bg-stone-100" value="{{ $u->employee_id ?? 'Generated automatically (EMP-0001…)' }}" disabled></div>
        @unless($u->exists)
            <div><label class="label" for="st">Account status</label><select class="field" id="st" name="account_status"><option value="active">Active</option><option value="inactive" @selected(old('account_status') === 'inactive')>Inactive</option></select></div>
            <div><label class="label" for="pw">Password * (min 6 characters)</label><input class="field" id="pw" type="password" name="password" required autocomplete="new-password">@error('password')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="pw2">Confirm password *</label><input class="field" id="pw2" type="password" name="password_confirmation" required autocomplete="new-password"></div>
            <p class="text-sm text-stone-600 md:col-span-2">The staff member must change this password at first login.</p>
        @endunless
        @if($u->exists && auth()->user()->isSuperAdmin() && ! $u->isSuperAdmin() && ! $u->is(auth()->user()))
            <div><label class="label" for="npw">New password <span class="font-normal text-stone-500">(leave blank to keep the current one)</span></label><input class="field" id="npw" type="password" name="new_password" minlength="6" autocomplete="new-password">@error('new_password')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="npw2">Confirm new password</label><input class="field" id="npw2" type="password" name="new_password_confirmation" autocomplete="new-password"></div>
            <label class="flex items-center gap-2 text-sm md:col-span-2"><input type="checkbox" name="must_change" value="1" class="h-4 w-4"> Ask the staff member to change it at next login</label>
        @endif
        <div><label class="label" for="rl">Assign role</label><select class="field" id="rl" name="role"><option value="">— No role (individual permissions only) —</option>@foreach($roles as $r)<option @selected(old('role', $u->getRoleNames()->first()) === $r->name)>{{ $r->name }}</option>@endforeach</select>@error('role')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="sc">Data access scope</label>
            <select class="field" id="sc" name="data_access_scope" @disabled(! $canScope)>@foreach(\App\Models\User::SCOPES as $k => $l)<option value="{{ $k }}" @selected(old('data_access_scope', $u->data_access_scope) === $k) @disabled(! $canScope && $k !== $u->data_access_scope && $k !== 'own')>{{ $l }}</option>@endforeach</select>
            @unless($canScope)<input type="hidden" name="data_access_scope" value="{{ $u->data_access_scope ?: 'own' }}">@endunless
            <p class="mt-1 text-xs text-stone-500">All records · only records this person created · only records assigned to them.</p></div>
    </div>
    @unless($u->exists)<p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Modules and individual permissions can be fine-tuned afterwards in Staff → Permissions (allow / deny per permission).</p>@endunless
    <div class="flex gap-2"><button class="btn btn-primary">{{ $u->exists ? 'Save changes' : 'Create staff account' }}</button><a class="btn btn-ghost" href="{{ route('admin.staff.index') }}">Cancel</a></div>
</form>
@endsection
