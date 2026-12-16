<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\PassengerDocument;
use App\Models\Payment;
use App\Models\StaffActivityLog;
use App\Models\User;
use App\Services\ExportService;
use Illuminate\Http\Request;

class StaffReportController extends Controller
{
    private function seesAll(User $u): bool
    {
        return $u->isSuperAdmin() || $u->data_access_scope === 'all';
    }

    /** Staff members the viewer may look at: everyone with "All Records" scope, otherwise only themselves. */
    private function staffFor(User $viewer)
    {
        return User::query()->where('account_status', '!=', 'archived')->when(! $this->seesAll($viewer), fn ($q) => $q->where('id', $viewer->id))->orderBy('full_name')->get();
    }

    /* ----------------------------- activity log ----------------------------- */

    public function activity(Request $request)
    {
        $user = $request->user();
        $q = StaffActivityLog::query()->with('user')
            ->when(! $this->seesAll($user), fn ($x) => $x->where('user_id', $user->id))
            ->when($request->filled('staff'), fn ($x) => $x->where('user_id', (int) $request->staff))
            ->when($request->filled('module'), fn ($x) => $x->where('module', $request->module))
            ->when($request->filled('action'), fn ($x) => $x->where('action', 'like', $request->action.'%'))
            ->when($request->filled('status'), fn ($x) => $x->where('status', $request->status))
            ->when($request->filled('from'), fn ($x) => $x->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($x) => $x->whereDate('created_at', '<=', $request->to))
            ->latest('id');

        return view('admin.staff.activity', [
            'logs' => $q->paginate(40)->withQueryString(), 'staffList' => $this->staffFor($user),
            'modules' => StaffActivityLog::query()->distinct()->orderBy('module')->pluck('module')->filter()->values(),
        ]);
    }

    /* ----------------------------- performance ----------------------------- */

    private function performanceData(Request $request): array
    {
        $viewer = $request->user();
        $from = $request->input('from');
        $to = $request->input('to');
        $staff = $this->staffFor($viewer)->when($request->filled('staff'), fn ($c) => $c->where('id', (int) $request->staff));
        $money = $viewer->hasAccess('payments.view');

        $dated = fn ($q, $col) => $q->when($from, fn ($x) => $x->whereDate($col, '>=', $from))->when($to, fn ($x) => $x->whereDate($col, '<=', $to));

        $rows = $staff->map(function (User $s) use ($request, $dated, $money, $viewer) {
            $bookings = $dated(Booking::withTrashed()->visibleTo($viewer)->where('created_by', $s->id), 'created_at')
                ->when($request->filled('booking_status'), fn ($q) => $q->where('booking_status', $request->booking_status))
                ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status));
            $pay = $dated(Payment::query()->visibleTo($viewer)->where('recorded_by', $s->id), 'collected_at')
                ->when($request->filled('payment_status'), fn ($q) => $q->whereHas('booking', fn ($b) => $b->where('payment_status', $request->payment_status)));

            return [
                'user' => $s,
                'created' => (clone $bookings)->count(),
                'today' => Booking::withTrashed()->visibleTo($viewer)->where('created_by', $s->id)->whereDate('created_at', today())->count(),
                'confirmed' => $dated(Booking::withTrashed()->visibleTo($viewer)->where('confirmed_by', $s->id), 'updated_at')->count(),
                'cancelled' => $dated(Booking::withTrashed()->visibleTo($viewer)->where('cancelled_by', $s->id), 'updated_at')->count(),
                'collected' => $money ? (float) (clone $pay)->sum('amount') : null,
                'receipts' => $money ? (clone $pay)->count() : null,
                'verified' => $dated(PassengerDocument::query()->visibleTo($viewer)->where('verified_by', $s->id), 'verified_at')->count(),
                'last_login' => $s->last_login_at,
            ];
        });

        $headers = ['Employee ID', 'Staff', 'Bookings Created', 'Today', 'Confirmed', 'Cancelled'];
        if ($money) {
            array_push($headers, 'Payment Collected (INR)', 'Receipts');
        }
        array_push($headers, 'Documents Verified', 'Last Login');
        $table = $rows->map(fn ($r) => array_merge(
            [$r['user']->employee_id, $r['user']->display_name, $r['created'], $r['today'], $r['confirmed'], $r['cancelled']],
            $money ? [number_format($r['collected'], 2, '.', ''), $r['receipts']] : [],
            [$r['verified'], $r['last_login']?->format('d-m-Y H:i') ?? 'Never']
        ))->all();

        return [$rows, $headers, $table, $money];
    }

    public function performance(Request $request, ExportService $export)
    {
        [$rows, $headers, $table, $money] = $this->performanceData($request);

        if ($fmt = $request->input('format')) {
            abort_unless(in_array($fmt, ['csv', 'xlsx', 'pdf'], true) && $request->user()->hasAccess('reports.export'), 403);
            AuditLog::record('report.exported', null, ['type' => 'staff_performance', 'format' => $fmt, 'rows' => count($table)]);

            return $export->download($fmt, 'Staff Performance', $headers, $table, 'staff-performance-'.now()->format('Ymd-His'), 'staff');
        }

        $selected = $request->filled('staff') ? $rows->first()['user'] ?? null : null;
        $recent = StaffActivityLog::query()
            ->when($selected, fn ($q) => $q->where('user_id', $selected->id), fn ($q) => $q->whereIn('user_id', $rows->pluck('user.id')))
            ->when($request->filled('module'), fn ($q) => $q->where('module', $request->module))
            ->when($request->filled('activity'), fn ($q) => $q->where('action', 'like', $request->activity.'%'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest('id')->limit(20)->get();

        return view('admin.staff.performance', [
            'rows' => $rows, 'money' => $money, 'recent' => $recent, 'staffList' => $this->staffFor($request->user()),
            'modules' => StaffActivityLog::query()->distinct()->orderBy('module')->pluck('module')->filter()->values(),
            'canExport' => $request->user()->hasAccess('reports.export'),
        ]);
    }

    /* ----------------------------- staff-wise payment report ----------------------------- */

    private function paymentQuery(Request $request)
    {
        $viewer = $request->user();

        return Payment::query()->visibleTo($viewer)->with(['booking', 'recorder', 'reconciler'])
            ->when(! $this->seesAll($viewer), fn ($q) => $q->where('recorded_by', $viewer->id))
            ->when($request->filled('staff'), fn ($q) => $q->where('recorded_by', (int) $request->staff))
            ->when($request->filled('method'), fn ($q) => $q->where('payment_method', $request->method))
            ->when($request->filled('reconciled'), fn ($q) => $request->reconciled === 'yes' ? $q->whereNotNull('reconciled_at') : $q->whereNull('reconciled_at'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('collected_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('collected_at', '<=', $request->to));
    }

    public function payments(Request $request, ExportService $export)
    {
        $payments = $this->paymentQuery($request)->orderBy('recorded_by')->orderBy('id')->get();
        $summary = $payments->groupBy('recorded_by')->map(fn ($g) => [
            'user' => $g->first()->recorder, 'count' => $g->count(), 'total' => (float) $g->sum('amount'),
            'reconciled' => (float) $g->whereNotNull('reconciled_at')->sum('amount'), 'unreconciled' => (float) $g->whereNull('reconciled_at')->sum('amount'),
        ]);

        if ($fmt = $request->input('format')) {
            abort_unless(in_array($fmt, ['csv', 'xlsx', 'pdf'], true) && $request->user()->hasAccess('reports.export'), 403);
            $headers = ['Receipt', 'Collected By', 'Booking', 'Passenger', 'Method', 'Reference', 'Collected At', 'Amount (INR)', 'Reconciled'];
            $rows = $payments->map(fn ($p) => [$p->receipt_number, $p->recorder?->display_name, $p->booking->booking_token, $p->booking->full_name, $p->method_label,
                $p->transaction_reference, ($p->collected_at ?? $p->created_at)->format('d-m-Y H:i'), number_format($p->amount, 2, '.', ''), $p->reconciled_at ? 'Yes' : 'No'])->all();
            AuditLog::record('report.exported', null, ['type' => 'staff_payments', 'format' => $fmt, 'rows' => count($rows)]);

            return $export->download($fmt, 'Staff-wise Payment Collection', $headers, $rows, 'staff-payments-'.now()->format('Ymd-His'), 'staff');
        }

        return view('admin.staff.payment-reports', [
            'summary' => $summary, 'payments' => $payments, 'staffList' => $this->staffFor($request->user()),
            'canReconcile' => $request->user()->hasAccess('payments.approve'), 'canExport' => $request->user()->hasAccess('reports.export'),
        ]);
    }

    public function reconcile(Request $request)
    {
        $data = $request->validate(['payments' => ['required', 'array', 'max:500'], 'payments.*' => ['integer']]);
        $ids = Payment::query()->visibleTo($request->user())->whereIn('id', $data['payments'])->whereNull('reconciled_at')->pluck('id');
        Payment::whereIn('id', $ids)->update(['reconciled_at' => now(), 'reconciled_by' => $request->user()->id]);
        AuditLog::record('payment.reconciled', null, ['payments' => $ids->all()]);

        return back()->with('success', $ids->count().' payment(s) marked as reconciled.');
    }
}
