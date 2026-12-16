<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentAdjustment;
use App\Models\Refund;
use App\Services\PaymentService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PaymentAdminController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** Payment Management: passengers with fee / paid / balance (data-scoped). */
    public function index(Request $request)
    {
        $user = $request->user();
        $q = Booking::query()->active()->visibleTo($user)->search($request->input('q'))
            ->when($request->filled('payment_status'), fn ($x) => $x->where('payment_status', $request->payment_status))
            ->latest('id');

        return view('admin.payments.index', [
            'bookings' => $q->paginate(25)->withQueryString(),
            'recent' => Payment::visibleTo($user)->with('booking')->latest('id')->limit(10)->get(),
            'pendingAdjustments' => $user->hasAccess('payments.approve') ? PaymentAdjustment::visibleTo($user)->where('status', 'pending')->with(['payment', 'booking', 'requester'])->get() : collect(),
        ]);
    }

    public function receipts(Request $request)
    {
        $q = Payment::query()->visibleTo($request->user())->with(['booking', 'recorder'])
            ->when($request->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('receipt_number', 'like', '%'.$request->q.'%')
                ->orWhereHas('booking', fn ($b) => $b->search($request->q))))
            ->latest('id');

        return view('admin.payments.receipts', ['payments' => $q->paginate(25)->withQueryString()]);
    }

    public function store(Request $request, Booking $booking)
    {
        Gate::authorize('recordPayment', $booking);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'payment_method' => ['required', Rule::in(array_keys(config('yatra.payment_methods')))],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'कृपया प्राप्त राशि लिखें।', 'amount.gt' => 'राशि 0 से अधिक होनी चाहिए।',
            'payment_date.before_or_equal' => 'भुगतान की तारीख भविष्य की नहीं हो सकती।',
        ]);

        $payment = $this->payments->record($booking, $data);
        $redirect = redirect()->route('admin.bookings.show', $booking)->with('success', 'भुगतान दर्ज हो गया। रसीद संख्या: '.$payment->receipt_number);

        return $request->user()->hasAccess('receipts.print') ? $redirect->with('receipt_id', $payment->id) : $redirect;
    }

    /** Request (or, for approvers, immediately record) a refund. */
    public function refund(Request $request, Booking $booking)
    {
        Gate::authorize('requestRefund', $booking);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'refund_date' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['nullable', Rule::in(array_keys(config('yatra.payment_methods')))],
            'reference' => ['nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $refund = $this->payments->refund($booking, $data);

        return back()->with('success', $refund->status === 'approved' ? 'धनवापसी दर्ज हो गई।' : 'धनवापसी अनुरोध Super Admin की स्वीकृति हेतु भेज दिया गया।');
    }

    public function refunds(Request $request)
    {
        $refunds = Refund::query()->visibleTo($request->user())->with('booking')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.payments.refunds', ['refunds' => $refunds]);
    }

    public function decideRefund(Request $request, Refund $refund)
    {
        abort_unless($refund->isVisibleTo($request->user()), 403);
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:300']]);
        $this->payments->decideRefund($refund, $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('success', 'धनवापसी निर्णय दर्ज हो गया।');
    }

    public function fee(Request $request, Booking $booking)
    {
        Gate::authorize('editFee', $booking);
        $data = $request->validate(['ticket_amount' => ['required', 'numeric', 'min:0', 'max:1000000'], 'discount_amount' => ['nullable', 'numeric', 'min:0']]);
        $this->payments->setFee($booking, (float) $data['ticket_amount'], (float) ($data['discount_amount'] ?? 0));

        return back()->with('success', 'यात्रा शुल्क / छूट अपडेट हो गई।');
    }

    /** Payment correction: request (or apply, for approvers). Payments can never be deleted. */
    public function correct(Request $request, Payment $payment)
    {
        Gate::authorize('correct', $payment);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'payment_method' => ['required', Rule::in(array_keys(config('yatra.payment_methods')))],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'min:5', 'max:300'],
        ]);
        $adj = $this->payments->correct($payment, $data, $data['reason']);

        return back()->with('success', $adj->status === 'approved' ? 'भुगतान सुधार लागू हो गया।' : 'सुधार अनुरोध स्वीकृति हेतु भेज दिया गया।');
    }

    public function decideAdjustment(Request $request, PaymentAdjustment $adjustment)
    {
        abort_unless($adjustment->isVisibleTo($request->user()), 403);
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:300']]);
        $this->payments->decideAdjustment($adjustment, $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('success', 'सुधार अनुरोध पर निर्णय दर्ज हो गया।');
    }

    public function receipt(Payment $payment, PdfService $pdf)
    {
        Gate::authorize('receiptPrint', $payment);
        AuditLog::record('receipt.viewed', $payment);

        return $pdf->receipt($payment)->stream('Receipt-'.$payment->receipt_number.'.pdf');
    }

    public function receiptDownload(Payment $payment, PdfService $pdf)
    {
        Gate::authorize('receiptDownload', $payment);
        AuditLog::record('receipt.downloaded', $payment);

        return $pdf->receipt($payment)->download('Receipt-'.$payment->receipt_number.'.pdf');
    }

    /** Super Admin only: removes a payment record (and its adjustments) and recalculates the booking. Logged with old values. */
    public function destroyPayment(Request $request, Payment $payment)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $booking = $payment->booking;
        $old = $payment->only(['receipt_number', 'amount', 'payment_method', 'payment_date', 'recorded_by']);
        DB::transaction(function () use ($payment, $booking) {
            PaymentAdjustment::where('payment_id', $payment->id)->delete();
            $payment->delete();
            app(\App\Services\BookingService::class)->recalculate($booking);
        });
        AuditLog::record('payment.deleted', $booking, [], $old, []);

        return back()->with('success', 'भुगतान रिकॉर्ड डिलीट कर दिया गया।');
    }

    /** Super Admin only. */
    public function destroyRefund(Request $request, Refund $refund)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $booking = $refund->booking;
        $old = $refund->only(['amount', 'status', 'refund_date']);
        DB::transaction(function () use ($refund, $booking) {
            $refund->delete();
            app(\App\Services\BookingService::class)->recalculate($booking);
        });
        AuditLog::record('refund.deleted', $booking, [], $old, []);

        return back()->with('success', 'रिफंड रिकॉर्ड डिलीट कर दिया गया।');
    }
}
