<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Admin' }} | Yatra Admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 text-[15px]" x-data="{ side: false }">
@php
    $me = auth()->user();
    // [label, route, icon, active-pattern, required permission(s) (any)]
    $menu = [
        ["Dashboard", "admin.dashboard", "layout-dashboard", "admin.dashboard", null],
        ["All Bookings", "admin.bookings.index", "ticket", "admin.bookings.index", ["bookings.view", "passengers.view"]],
        ["Add New Booking", "admin.bookings.create", "plus", "admin.bookings.create", ["bookings.create"]],
        ["Registered Passengers", ["admin.bookings.scope", "passengers"], "users", "admin.bookings.scope", ["passengers.view", "bookings.view"]],
        ["Confirmed Bookings", ["admin.bookings.scope", "confirmed"], "check-circle", null, ["bookings.view", "passengers.view"]],
        ["Pending Bookings", ["admin.bookings.scope", "pending"], "hourglass", null, ["bookings.view", "passengers.view"]],
        ["Cancelled Bookings", ["admin.bookings.scope", "cancelled"], "x-circle", null, ["bookings.view", "passengers.view"]],
        ["Payment Management", "admin.payments.index", "wallet", "admin.payments.index", ["payments.view"]],
        ["Payment Receipts", "admin.payments.receipts", "receipt", "admin.payments.receipts", ["receipts.view"]],
        ["Refund Management", "admin.refunds.index", "rotate-ccw", "admin.refunds.*", ["refunds.view"]],
        ["Passenger Documents", "admin.documents.index", "folder", "admin.documents.index", ["documents.view"]],
        ["Document Verification", "admin.documents.verification", "folder", "admin.documents.verification", ["doc_verification.view"]],
        ["Yatra Schedule", "admin.schedule", "calendar", "admin.schedule*", ["schedule.view"]],
        ["Destination Management", "admin.destinations", "landmark", "admin.destinations*", ["destinations.view"]],
        ["Photo Gallery", "admin.gallery", "image", "admin.gallery*", ["gallery.view"]],
        ["Website Content", "admin.content", "file-text", "admin.content*", ["content.view"]],
        ["Reports", "admin.reports", "file-spreadsheet", "admin.reports*", ["reports.view"]],
        ["Website Settings", "admin.settings", "settings", "admin.settings*", ["settings.manage"]],
        ["Admin Profile", "admin.profile", "user-circle", "admin.profile*", null],
        ["Audit Logs", "admin.audit", "scroll-text", "admin.audit", ["audit.view"]],
        ["Trash (Super Admin)", "admin.trash", "rotate-ccw", "admin.trash*", ["trash.superadmin"]],
    ];
    $staffMenu = [
        ["All Staff", "admin.staff.index", "users", "admin.staff.index", ["staff.view"]],
        ["Add New Staff", "admin.staff.create", "plus", "admin.staff.create", ["staff.create"]],
        ["Manage Roles", "admin.roles.index", "shield", "admin.roles.index", ["roles.view"]],
        ["Create New Role", "admin.roles.create", "plus", "admin.roles.create", ["roles.manage"]],
        ["Module Permissions", "admin.modules", "list-checks", "admin.modules", ["permissions.view"]],
        ["Individual Permissions", "admin.individual", "key", "admin.individual", ["permissions.view"]],
        ["Record Assignments", "admin.staff.assignments", "link", "admin.staff.assignments*", ["staff.assign"]],
        ["Staff Activity Logs", "admin.staff.activity", "scroll-text", "admin.staff.activity", ["audit.view"]],
        ["Staff Performance", "admin.staff.performance", "bar-chart-3", "admin.staff.performance", ["staff.view"]],
        ["Staff Payment Reports", "admin.staff.payments", "wallet", "admin.staff.payments", ["payments.view", "staff.view"]],
    ];
    $allowed = fn ($perms) => $perms === null || $me->hasAnyAccess($perms);
@endphp
<div class="flex min-h-screen">
    <aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full overflow-y-auto bg-maroon-900 text-cream transition lg:static lg:translate-x-0 no-print" :class="side && '!translate-x-0'">
        <div class="flex items-center gap-2 border-b border-white/10 p-4">
            <img src="{{ asset('images/emblem.png') }}" class="h-10 w-10" alt="">
            <div><div class="font-bold text-gold-300">Yatra Admin</div><div class="text-xs text-cream/70">जय माता दी</div></div>
        </div>
        <nav class="p-2" aria-label="Admin">
            @foreach(["" => $menu, "Staff & Access Control" => $staffMenu] as $group => $items)
                @php $items = array_filter($items, fn ($i) => $allowed($i[4])); @endphp
                @if($items && $group)<div class="mb-1 mt-3 px-3 text-[11px] font-bold uppercase tracking-wider text-gold-300">{{ $group }}</div>@endif
                @foreach($items as [$label, $route, $icon, $match])
                    @php
                        $href = is_array($route) ? route($route[0], $route[1]) : route($route);
                        $active = is_array($route)
                            ? request()->routeIs($route[0]) && request()->route("scope") === $route[1]
                            : ($match && request()->routeIs($match));
                    @endphp
                    <a href="{{ $href }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold hover:bg-white/10 {{ $active ? "bg-saffron-600 text-white" : "text-cream/90" }}"><i data-lucide="{{ $icon }}" class="h-4 w-4"></i>{{ $label }}</a>
                @endforeach
            @endforeach
            <form method="POST" action="{{ route('admin.logout') }}">@csrf
                <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold text-cream/90 hover:bg-white/10"><i data-lucide="log-out" class="h-4 w-4"></i>Logout</button>
            </form>
        </nav>
    </aside>
    <div x-show="side" x-cloak class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="side=false"></div>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b bg-white px-4 py-3 shadow-sm no-print">
            <div class="flex items-center gap-3">
                <button class="lg:hidden" @click="side=true" aria-label="Menu"><i data-lucide="menu" class="h-6 w-6"></i></button>
                <h1 class="text-xl font-bold text-maroon-800">{{ $title ?? 'Admin' }}</h1>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('home') }}" target="_blank" class="font-semibold text-saffron-700 hover:underline">View website ↗</a>
                <span class="hidden text-stone-500 sm:inline">{{ auth()->user()->display_name }}</span>
            </div>
        </header>
        <main class="p-4 lg:p-6">
            @if(session('success'))<div class="mb-4 rounded-lg border border-green-300 bg-green-50 px-4 py-3 font-semibold text-green-800">{{ session('success') }}
                @if(session('receipt_id'))<a class="ml-2 underline" target="_blank" href="{{ route('admin.receipts.show', session('receipt_id')) }}">रसीद देखें / प्रिंट</a>@endif</div>@endif
            @if(session('error'))<div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 font-semibold text-red-800">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
