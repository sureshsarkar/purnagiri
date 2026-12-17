<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\ExportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public const TYPES = [
        'all' => 'सभी यात्री रिपोर्ट (All Passengers)',
        'confirmed' => 'पुष्ट यात्री सूची (Confirmed)',
        'pending_payment' => 'भुगतान लंबित रिपोर्ट (Pending Payment)',
        'paid' => 'भुगतान किए यात्री (Paid)',
        'gender' => 'लिंग-वार रिपोर्ट (Gender-wise)',
        'date' => 'तिथि-वार बुकिंग रिपोर्ट (Date-wise)',
        'collection' => 'भुगतान संग्रह रिपोर्ट (Payment Collection)',
        'passenger_list' => 'छपने योग्य यात्री सूची (Printable Passenger List)',
        'cancelled' => 'रद्द बुकिंग रिपोर्ट (Cancelled)',
    ];

    /** Types that expose money need payments.view in addition to reports.view. */
    private const FINANCIAL = ['pending_payment', 'paid', 'collection'];

    private function types(Request $request): array
    {
        $u = $request->user();

        return array_filter(self::TYPES, fn ($label, $t) => ! in_array($t, self::FINANCIAL, true) || $u->hasAccess('payments.view'), ARRAY_FILTER_USE_BOTH);
    }

    public function index(Request $request)
    {
        abort_unless($request->user()->hasAccess('reports.view'), 403);

        return view('admin.reports.index', ['types' => $this->types($request), 'canExport' => $request->user()->hasAccess('reports.export')]);
    }

    public function run(Request $request, string $type, ExportService $export)
    {
        $user = $request->user();
        abort_unless(isset($this->types($request)[$type]), $user->hasAccess('reports.view') && isset(self::TYPES[$type]) ? 403 : 404);
        abort_unless($user->hasAccess('reports.view'), 403);

        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'gender' => 'nullable|in:male,female,other', 'format' => 'nullable|in:html,csv,xlsx,pdf,print']);
        $format = $request->input('format', 'html');
        // Downloads / exports need their own permission; on-screen and print views only need reports.view / reports.print.
        if (in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            abort_unless($user->hasAccess('reports.export'), 403);
        } elseif ($format === 'print') {
            abort_unless($user->hasAccess('reports.print') || $user->hasAccess('reports.export'), 403);
        }

        [$headers, $rows] = $this->build($type, $request);
        $title = self::TYPES[$type];
        AuditLog::record(in_array($format, ['csv', 'xlsx', 'pdf'], true) ? 'report.exported' : 'report.generated', null, ['type' => $type, 'format' => $format, 'rows' => count($rows)]);
        $file = 'report-'.$type.'-'.now()->format('Ymd-His');

        return $export->download($format, $title, $headers, $rows, $file, $type)
            ?? view('admin.reports.show', compact('title', 'headers', 'rows', 'type') + ['print' => $format === 'print', 'query' => $request->query(), 'canExport' => $user->hasAccess('reports.export')]);
    }

    /** @return array{0: array, 1: array} */
    public function build(string $type, Request $r): array
    {
        $user = $r->user();
        $sensitive = $user->hasAccess('passengers.view_sensitive');
        $mobile = fn ($m) => $sensitive ? $m : substr($m, 0, 2).'******'.substr($m, -2);

        if ($type === 'collection') {
            $payments = Payment::query()->visibleTo($user)->with('booking')
                ->when($r->filled('from'), fn ($q) => $q->whereDate('payment_date', '>=', $r->from))
                ->when($r->filled('to'), fn ($q) => $q->whereDate('payment_date', '<=', $r->to))
                ->orderBy('payment_date')->orderBy('id')->get();
            $rows = $payments->map(fn ($p) => [
                $p->receipt_number, $p->booking->booking_token, $p->booking->full_name, $mobile($p->booking->mobile_number),
                $p->payment_date->format('d-m-Y'), $p->method_label, $p->transaction_reference, number_format($p->amount, 2, '.', ''),
            ])->all();
            $rows[] = ['', '', '', '', '', '', 'TOTAL', number_format($payments->sum('amount'), 2, '.', '')];

            return [['Receipt No', 'Booking Token', 'Passenger', 'Mobile', 'Payment Date', 'Method', 'Reference', 'Amount (INR)'], $rows];
        }

        $q = Booking::query()->active()->visibleTo($user);
        match ($type) {
            'confirmed' => $q->where('booking_status', 'confirmed'),
            'pending_payment' => $q->whereIn('payment_status', ['pending', 'partial'])->where('booking_status', '!=', 'cancelled'),
            'paid' => $q->where('payment_status', 'paid'),
            'cancelled' => $q->where('booking_status', 'cancelled'),
            'passenger_list' => $q->where('booking_status', 'confirmed'),
            'gender' => $r->filled('gender') ? $q->where('gender', $r->gender) : $q,
            default => $q,
        };
        $q->when($r->filled('from'), fn ($x) => $x->whereDate('created_at', '>=', $r->from))
            ->when($r->filled('to'), fn ($x) => $x->whereDate('created_at', '<=', $r->to));
        $type === 'gender' ? $q->orderBy('gender')->orderBy('full_name') : ($type === 'passenger_list' ? $q->orderByRaw('seat_number is null')->orderBy('seat_number')->orderBy('id') : $q->orderBy('id'));

        $bookings = $q->get();
        $money = $user->hasAccess('payments.view');

        if ($type === 'passenger_list') {
            $headers = ['#', 'Seat', 'Booking Token', 'Passenger', 'Mobile', 'Age', 'Gender', 'Payment', 'Signature'];
            $rows = $bookings->values()->map(fn ($b, $i) => [$i + 1, $b->seat_label ?? '-', $b->booking_token, $b->full_name, $mobile($b->mobile_number), $b->age, $b->gender_label, $money ? $b->payment_status_label : '-', ''])->all();

            return [$headers, $rows];
        }

        $headers = ['#', 'Seat', 'Booking Token', 'Passenger', 'Mobile', 'Age', 'Gender', 'ID (masked)', 'Address', 'Booked On', 'Booking Status'];
        if ($money) {
            array_push($headers, 'Payment Status', 'Fee (INR)', 'Paid (INR)', 'Balance (INR)');
        }
        $rows = $bookings->values()->map(function ($b, $i) use ($mobile, $money, $sensitive) {
            $row = [$i + 1, $b->seat_label ?? '-', $b->booking_token, $b->full_name, $mobile($b->mobile_number), $b->age, $b->gender_label, $sensitive ? $b->masked_aadhaar : '-',
                preg_replace('/\s+/', ' ', $b->address), $b->created_at->format('d-m-Y'), $b->booking_status_label];
            if ($money) {
                array_push($row, $b->payment_status_label, number_format($b->payable, 2, '.', ''), number_format($b->net_paid, 2, '.', ''), number_format($b->balance, 2, '.', ''));
            }

            return $row;
        })->all();

        return [$headers, $rows];
    }
}
