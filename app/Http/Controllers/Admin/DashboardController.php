<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /** Landing order used when a staff member has no dashboard.view. */
    private const LANDING = [
        'bookings.view' => 'admin.bookings.index', 'bookings.create' => 'admin.bookings.create', 'payments.view' => 'admin.payments.index',
        'receipts.view' => 'admin.payments.receipts', 'documents.view' => 'admin.documents.index', 'doc_verification.view' => 'admin.documents.verification',
        'reports.view' => 'admin.reports', 'schedule.view' => 'admin.schedule', 'destinations.view' => 'admin.destinations', 'gallery.view' => 'admin.gallery',
        'content.view' => 'admin.content', 'settings.manage' => 'admin.settings', 'staff.view' => 'admin.staff.index', 'roles.view' => 'admin.roles.index',
        'audit.view' => 'admin.audit',
    ];

    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user->hasAccess('dashboard.view')) {
            foreach (self::LANDING as $perm => $route) {
                if ($user->hasAccess($perm)) {
                    return redirect()->route($route);
                }
            }

            return redirect()->route('admin.profile');
        }

        $can = [
            'bookings' => $user->hasAccess('bookings.view') || $user->hasAccess('passengers.view'),
            'payments' => $user->hasAccess('payments.view'),
            'refunds' => $user->hasAccess('refunds.view'),
        ];

        $stats = $charts = [];
        $recentBookings = $recentPayments = collect();

        if ($can['bookings']) {
            $b = Booking::query()->active()->visibleTo($user);
            $count = fn (string $col, string $val) => (clone $b)->where($col, $val)->count();
            $stats = [
                'total' => (clone $b)->count(), 'today' => (clone $b)->whereDate('created_at', today())->count(),
                'male' => $count('gender', 'male'), 'female' => $count('gender', 'female'), 'other' => $count('gender', 'other'),
                'confirmed' => $count('booking_status', 'confirmed'), 'registered' => $count('booking_status', 'registered'),
                'cancelled' => $count('booking_status', 'cancelled'), 'completed' => $count('booking_status', 'completed'),
                'paid' => $count('payment_status', 'paid'), 'unpaid' => $count('payment_status', 'pending'), 'partial' => $count('payment_status', 'partial'),
            ];

            $days = collect(range(13, 0))->map(fn ($i) => today()->subDays($i));
            $daily = (clone $b)->whereDate('created_at', '>=', $days->first())->get(['created_at'])->groupBy(fn ($r) => $r->created_at->toDateString());
            $weeks = collect(range(7, 0))->map(fn ($i) => today()->startOfWeek()->subWeeks($i));
            $weekly = (clone $b)->where('created_at', '>=', $weeks->first())->get(['created_at'])->groupBy(fn ($r) => Carbon::parse($r->created_at)->startOfWeek()->toDateString());
            $charts = [
                'daily' => ['labels' => $days->map->format('d M')->all(), 'data' => $days->map(fn ($d) => $daily->get($d->toDateString())?->count() ?? 0)->all()],
                'weekly' => ['labels' => $weeks->map(fn ($d) => $d->format('d M'))->all(), 'data' => $weeks->map(fn ($d) => $weekly->get($d->toDateString())?->count() ?? 0)->all()],
                'gender' => ['labels' => ['Male', 'Female', 'Other'], 'data' => [$stats['male'], $stats['female'], $stats['other']]],
                'status' => ['labels' => array_values(config('yatra.booking_statuses')), 'data' => array_map(fn ($k) => $count('booking_status', $k), array_keys(config('yatra.booking_statuses')))],
            ];
            $recentBookings = (clone $b)->latest('id')->limit(8)->get();
        }

        if ($can['payments']) {
            $live = Booking::query()->active()->visibleTo($user)->where('booking_status', '!=', 'cancelled');
            $expected = (float) $live->selectRaw('COALESCE(SUM(ticket_amount - discount_amount),0) as t')->value('t');
            $collected = (float) Payment::visibleTo($user)->sum('amount');
            $refunded = (float) Refund::visibleTo($user)->where('status', 'approved')->sum('amount');
            $stats += ['expected' => $expected, 'collected' => $collected, 'refunded' => $refunded, 'pending_amount' => max(0, $expected - ($collected - $refunded))];

            $days ??= collect(range(13, 0))->map(fn ($i) => today()->subDays($i));
            $payDaily = Payment::visibleTo($user)->whereDate('payment_date', '>=', $days->first())->get(['payment_date', 'amount'])->groupBy(fn ($r) => $r->payment_date->toDateString());
            $charts['payments'] = ['labels' => $days->map->format('d M')->all(), 'data' => $days->map(fn ($d) => (float) ($payDaily->get($d->toDateString())?->sum('amount') ?? 0))->all()];
            $recentPayments = Payment::visibleTo($user)->with('booking')->latest('id')->limit(8)->get();
        }

        return view('admin.dashboard', compact('stats', 'charts', 'can', 'recentBookings', 'recentPayments'));
    }
}
