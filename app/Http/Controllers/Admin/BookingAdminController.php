<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Services\ActivityLogger;
use App\Services\ExportService;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BookingAdminController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /** Shared by All / Registered / Confirmed / Pending / Cancelled lists. Always restricted to the user's data scope. */
    private function filtered(Request $request, ?string $scope)
    {
        $user = $request->user();
        $q = Booking::query()->visibleTo($user);
        $request->boolean('archived') ? $q->whereNotNull('archived_at') : $q->active();

        $scopeMap = ['confirmed' => 'confirmed', 'pending' => 'registered', 'cancelled' => 'cancelled'];
        if ($scope && isset($scopeMap[$scope])) {
            $q->where('booking_status', $scopeMap[$scope]);
        }

        $q->search($request->input('q'))
            ->when($request->filled('gender'), fn ($x) => $x->where('gender', $request->gender))
            ->when($request->filled('booking_status') && ! $scope, fn ($x) => $x->where('booking_status', $request->booking_status))
            ->when($request->filled('payment_status'), fn ($x) => $x->where('payment_status', $request->payment_status))
            ->when($request->filled('from'), fn ($x) => $x->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($x) => $x->whereDate('created_at', '<=', $request->to));

        return $q;
    }

    public function index(Request $request, ?string $scope = null)
    {
        $user = $request->user();
        $q = $this->filtered($request, $scope);
        $sort = in_array($request->input('sort'), ['id', 'seat_number', 'full_name', 'age', 'created_at', 'booking_status', 'payment_status'], true) ? $request->input('sort') : 'id';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $q->orderBy($sort, $dir);

        $titles = [null => 'सभी बुकिंग', 'confirmed' => 'पुष्ट बुकिंग', 'pending' => 'लंबित बुकिंग (Registered)', 'cancelled' => 'रद्द बुकिंग', 'passengers' => 'पंजीकृत यात्री'];

        $idCardCount = $user->hasAccess('tickets.download') ? (clone $q)->where('booking_status', '!=', 'cancelled')->count() : 0;

        return view('admin.bookings.index', [
            'idCardCount' => $idCardCount,
            'bookings' => $q->paginate(25)->withQueryString(),
            'scope' => $scope, 'title' => $titles[$scope] ?? $titles[null], 'sort' => $sort, 'dir' => $dir,
            'canSensitive' => $user->hasAccess('passengers.view_sensitive'),
        ]);
    }

    /**
     * Download the list exactly as filtered on screen (same search / filters / sort / data scope) as PDF, Excel or CSV.
     * Needs reports.export. Never includes Aadhaar numbers or documents; mobile numbers are masked without passengers.view_sensitive.
     */
    public function export(Request $request, ExportService $export, ?string $scope = null)
    {
        $user = $request->user();
        abort_unless($user->hasAccess('reports.export'), 403);
        $format = in_array($request->input('format'), ['pdf', 'xlsx', 'csv'], true) ? $request->input('format') : 'pdf';
        $scope = in_array($request->input('scope'), ['passengers', 'confirmed', 'pending', 'cancelled'], true) ? $request->input('scope') : null;

        $q = $this->filtered($request, $scope);
        $sort = in_array($request->input('sort'), ['id', 'seat_number', 'full_name', 'age', 'created_at', 'booking_status', 'payment_status'], true) ? $request->input('sort') : 'seat_number';
        $dir = $request->input('dir') === 'desc' ? 'desc' : 'asc';
        $sort === 'seat_number' ? $q->orderByRaw('seat_number is null')->orderBy('seat_number', $dir) : $q->orderBy($sort, $dir);
        $bookings = $q->orderBy('id')->get();

        $sens = $user->hasAccess('passengers.view_sensitive');
        $mobile = fn ($m) => $sens ? $m : substr($m, 0, 2).'******'.substr($m, -2);
        $money = $user->hasAccess('payments.view'); // paid / balance only for users allowed to see payments
        $idCol = $user->hasAccess('documents.view_sensitive'); // masked Aadhaar column (never the full number)
        $pdf = $format === 'pdf'; // the PDF is the compact printable sheet: no payment-status / fee columns

        // [header => value-callback]; the same list drives headers and rows so they can never drift apart.
        $cols = ['#' => fn ($b, $i) => $i + 1, 'Seat' => fn ($b) => $b->seat_label ?? '-', 'Booking Token' => fn ($b) => $b->booking_token,
            'Passenger' => fn ($b) => $b->full_name, 'Mobile' => fn ($b) => $mobile($b->mobile_number), 'Age' => fn ($b) => $b->age, 'Gender' => fn ($b) => $b->gender_label];
        if ($idCol) {
            $cols['Aadhaar'] = fn ($b) => $b->masked_aadhaar ?? '-';
        }
        $cols['Address'] = fn ($b) => preg_replace('/\s+/', ' ', $b->address);
        $cols['Booked On'] = fn ($b) => $b->created_at->format('d-m-Y');
        $cols['Booking Status'] = fn ($b) => $b->booking_status_label;
        if (! $pdf) {
            $cols['Payment Status'] = fn ($b) => $b->payment_status_label;
        }
        if ($money) {
            if (! $pdf) {
                $cols['Fee (INR)'] = fn ($b) => number_format($b->payable, 2, '.', '');
            }
            $cols['Paid (INR)'] = fn ($b) => number_format($b->net_paid, 2, '.', '');
            $cols['Balance (INR)'] = fn ($b) => number_format($b->balance, 2, '.', '');
        }
        $headers = array_keys($cols);
        $rows = $bookings->values()->map(fn ($b, $i) => array_map(fn ($f) => $f($b, $i), array_values($cols)))->all();

        AuditLog::record('report.exported', null, ['type' => 'booking_list', 'format' => $format, 'rows' => count($rows)]);
        $titles = [null => 'All Bookings', 'confirmed' => 'Confirmed Bookings', 'pending' => 'Pending Bookings', 'cancelled' => 'Cancelled Bookings', 'passengers' => 'Registered Passengers'];

        return $export->download($format, $titles[$scope] ?? $titles[null], $headers, $rows, 'bookings-'.now()->format('Ymd-His'), 'booking_list');
    }

    /**
     * Add / change / clear the passenger's Aadhaar number from the booking page.
     * Needs the right to edit the booking AND documents.view_sensitive (it is sensitive personal data). The number is stored encrypted,
     * only the last four digits are ever displayed, and the audit log records the action but never the number.
     */
    public function setAadhaar(Request $request, Booking $booking)
    {
        Gate::authorize('update', $booking);
        abort_unless($request->user()->hasAccess('documents.view_sensitive'), 403);
        $request->merge(['aadhaar_number' => preg_replace('/\D/', '', (string) $request->input('aadhaar_number'))]);
        $data = $request->validate(['aadhaar_number' => ['nullable', 'digits:12']], ['aadhaar_number.digits' => 'आधार नंबर 12 अंकों का होना चाहिए।']);
        $number = $data['aadhaar_number'] ?: null;

        if ($error = $this->storeAadhaar($booking, $number, $request->user()->id)) {
            return back()->withErrors(['aadhaar_number' => $error])->withInput();
        }

        return back()->with('success', $number ? 'आधार नंबर सुरक्षित हो गया।' : 'आधार नंबर हटा दिया गया।');
    }

    /** Save (or clear) the Aadhaar number: encrypted, last four kept for masking, hash for duplicate detection. Returns an error message or null. */
    private function storeAadhaar(Booking $booking, ?string $number, int $userId): ?string
    {
        if ($number && Booking::where('id', '!=', $booking->id)->where('booking_status', '!=', 'cancelled')->where('identity_hash', BookingService::identityHash($number))->exists()) {
            return 'यह आधार नंबर किसी अन्य बुकिंग में पहले से दर्ज है।';
        }
        $booking->forceFill([
            'aadhaar_number_encrypted' => $number ? \Illuminate\Support\Facades\Crypt::encryptString($number) : null,
            'aadhaar_last_four' => $number ? substr($number, -4) : null,
            'identity_hash' => $number ? BookingService::identityHash($number) : null,
            'updated_by' => $userId,
        ])->save();
        AuditLog::record($number ? 'aadhaar.saved' : 'aadhaar.cleared', $booking, []);

        return null;
    }

    public function create()
    {
        return view('admin.bookings.form', ['booking' => new Booking(['ticket_amount' => setting('ticket_price')])]);
    }

    public function store(Request $request)
    {
        $request->merge(['aadhaar_number' => preg_replace('/\D/', '', (string) $request->input('aadhaar_number'))]); // the card reader fills "2345 2345 2345"
        $data = $request->validate($this->rules(), $this->messages());
        $user = $request->user();

        // Price / identity overrides are privileged: ignore them silently unless the user holds the matching permission.
        $canFee = $user->hasAccess('payments.approve');
        if (! $canFee) {
            unset($data['ticket_amount'], $data['discount_amount']);
        }
        $file = $request->file('document');
        if (! $user->hasAccess('documents.create')) {
            $file = null;
            unset($data['document'], $data['aadhaar_number'], $data['document_type']);
        }
        if (! $user->hasAccess('documents.view_sensitive')) {
            unset($data['aadhaar_number']); // an Aadhaar number is sensitive: only for people allowed to handle it
        }

        $booking = $this->bookings->create($data, $file, byAdmin: true);
        if ($canFee && isset($data['ticket_amount']) && (float) $data['ticket_amount'] !== (float) $booking->ticket_amount) {
            app(PaymentService::class)->setFee($booking, (float) $data['ticket_amount'], (float) ($data['discount_amount'] ?? 0));
        }
        if ($user->data_access_scope === 'assigned' && ! $user->isSuperAdmin()) {
            // creator keeps access to what they just created even with an "assigned only" scope
            \App\Models\StaffRecordAssignment::firstOrCreate(['staff_id' => $user->id, 'assignable_type' => 'booking', 'assignable_id' => $booking->id], ['assigned_by' => $user->id, 'assigned_at' => now()]);
        }
        AuditLog::record('booking.created', $booking, [], [], ['token' => $booking->booking_token, 'created_by' => $user->id]);

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'बुकिंग बना दी गई: '.$booking->booking_token);
    }

    public function show(Booking $booking)
    {
        Gate::authorize('view', $booking);
        $booking->load(['payments.recorder', 'refunds', 'documents', 'histories.user', 'creator']);
        AuditLog::record('booking.viewed', $booking);

        return view('admin.bookings.show', ['booking' => $booking]);
    }

    public function edit(Booking $booking)
    {
        Gate::authorize('update', $booking);

        return view('admin.bookings.form', ['booking' => $booking]);
    }

    public function update(Request $request, Booking $booking)
    {
        Gate::authorize('update', $booking);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:120', "regex:/^[\p{L}\p{M}\s.'-]+$/u"],
            'mobile_number' => ['required', 'digits:10'],
            'age' => ['required', 'integer', 'min:1', 'max:110'],
            'gender' => ['required', Rule::in(array_keys(config('yatra.genders')))],
            'address' => ['required', 'string', 'min:10', 'max:500'],
        ], $this->messages());

        $before = $booking->only(array_keys($data));
        $booking->update($data + ['updated_by' => $request->user()->id, 'dedupe_hash' => BookingService::dedupeHash($data['full_name'], $data['mobile_number'], (int) $data['age'], $data['gender'])]);
        [$old, $new] = ActivityLogger::diff($booking, $before);
        AuditLog::record('passenger.updated', $booking, [], $old, $new);

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'यात्री विवरण अपडेट हो गया।');
    }

    /** Add or replace an identity document from the admin side. Adding needs documents.create, replacing needs documents.edit. */
    public function uploadDocument(Request $request, Booking $booking)
    {
        Gate::authorize('update', $booking);
        $request->merge(['aadhaar_number' => preg_replace('/\D/', '', (string) $request->input('aadhaar_number'))]);
        $request->validate([
            'aadhaar_number' => ['nullable', 'digits:12'],
            'document_type' => ['required', Rule::in(array_keys(config('yatra.identity_types')))],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:5120'],
        ], [
            'aadhaar_number.digits' => 'आधार नंबर 12 अंकों का होना चाहिए।',
            'document.required' => 'कृपया फ़ाइल चुनें।',
            'document.mimes' => 'केवल JPG, JPEG, PNG अथवा PDF फ़ाइल स्वीकार की जाती है।',
            'document.mimetypes' => 'केवल JPG, JPEG, PNG अथवा PDF फ़ाइल स्वीकार की जाती है।',
            'document.max' => 'फ़ाइल का आकार अधिकतम 5 MB होना चाहिए।',
        ]);
        $type = $request->input('document_type');
        $user = $request->user();
        $existing = $booking->documents()->where('document_type', $type)->get();

        if ($existing->isEmpty()) {
            abort_unless($user->hasAccess('documents.create'), 403);
        } else {
            abort_unless($user->hasAccess('documents.edit'), 403);
            if ($type === 'aadhaar') {
                abort_unless($user->hasAccess('documents.view_sensitive'), 403);
            }
        }

        $doc = $this->bookings->storeDocument($booking, $request->file('document'), $type);
        foreach ($existing as $old) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($old->private_file_path);
            $old->delete();
        }
        $booking->update(['updated_by' => $user->id]);
        AuditLog::record($existing->isEmpty() ? 'document.added' : 'document.replaced', $booking, ['document_id' => $doc->id, 'type' => $type]);

        // Aadhaar number read from the uploaded card (or typed): saved with the document, only for people allowed to handle Aadhaar numbers.
        $note = null;
        $number = $request->input('aadhaar_number') ?: null;
        if ($number && $type === 'aadhaar' && $user->hasAccess('documents.view_sensitive')) {
            $note = $this->storeAadhaar($booking, $number, $user->id) ?? 'आधार नंबर भी सुरक्षित हो गया।';
        }

        return back()->with('success', ($existing->isEmpty() ? 'दस्तावेज़ जोड़ दिया गया।' : 'दस्तावेज़ बदल दिया गया।').($note ? ' '.$note : ''));
    }

    public function status(Request $request, Booking $booking)
    {
        Gate::authorize('changeStatus', $booking);
        $data = $request->validate(['booking_status' => ['required', Rule::in(array_keys(config('yatra.booking_statuses')))], 'note' => ['nullable', 'string', 'max:300']]);
        $from = $booking->booking_status;
        $this->bookings->setBookingStatus($booking, $data['booking_status'], $data['note'] ?? null);
        AuditLog::record('booking.status_changed', $booking, [], ['status' => $from], ['status' => $data['booking_status']]);

        return back()->with('success', 'बुकिंग स्थिति अपडेट हो गई।');
    }

    public function confirm(Booking $booking)
    {
        Gate::authorize('confirm', $booking);
        $this->bookings->setBookingStatus($booking, 'confirmed', 'Confirmed by '.auth()->user()->display_name);
        AuditLog::record('booking.confirmed', $booking);

        return back()->with('success', 'बुकिंग पुष्ट कर दी गई।');
    }

    public function cancel(Request $request, Booking $booking)
    {
        Gate::authorize('cancel', $booking);
        $this->bookings->setBookingStatus($booking, 'cancelled', $request->input('note') ?: 'Cancelled by '.auth()->user()->display_name);
        AuditLog::record('booking.cancelled', $booking);

        return back()->with('success', 'बुकिंग रद्द कर दी गई। यदि भुगतान प्राप्त हुआ था तो धनवापसी दर्ज करें।');
    }

    public function archive(Booking $booking)
    {
        Gate::authorize('archive', $booking);
        $booking->update(['archived_at' => $booking->archived_at ? null : now(), 'updated_by' => auth()->id()]);
        AuditLog::record($booking->archived_at ? 'booking.archived' : 'booking.unarchived', $booking);

        return redirect()->route('admin.bookings.index')->with('success', $booking->archived_at ? 'बुकिंग आर्काइव कर दी गई।' : 'बुकिंग आर्काइव से हटा दी गई।');
    }

    /** Soft delete (recoverable from the database). Only the Super Admin may delete a booking that holds payment records. */
    public function destroy(Booking $booking)
    {
        Gate::authorize('delete', $booking);

        if (! auth()->user()->isSuperAdmin() && $booking->payments()->exists()) {
            return back()->with('error', 'इस बुकिंग में भुगतान दर्ज है, इसलिए इसे डिलीट नहीं किया जा सकता। कृपया बुकिंग रद्द या आर्काइव करें।');
        }

        AuditLog::record('booking.deleted', $booking, ['token' => $booking->booking_token]);
        $booking->update(['updated_by' => auth()->id()]);
        $booking->delete();

        return redirect()->route('admin.bookings.index')->with('success', 'बुकिंग डिलीट कर दी गई।');
    }

    public function ticket(Booking $booking, PdfService $pdf)
    {
        Gate::authorize('ticket', $booking);
        AuditLog::record('ticket.downloaded', $booking);

        return $pdf->ticket($booking)->stream('Yatra-Ticket-'.$booking->booking_token.'.pdf');
    }

    /**
     * ID cards for the passengers in the current list/filter (cancelled bookings are skipped).
     * ?layout=sheet (4 per A4, front/back pages alternate for duplex) | single (one card per page)
     * ?part=N downloads the N-th block of IdCardService::CHUNK cards. ?format=html = printable browser page.
     */
    public function idCards(Request $request, \App\Services\IdCardService $cards)
    {
        $q = $this->filtered($request, $request->input('scope') ?: null)->where('booking_status', '!=', 'cancelled')
            ->orderByRaw('seat_number is null')->orderBy('seat_number')->orderBy('id');
        $total = (clone $q)->count();
        abort_if($total === 0, 404, 'कोई यात्री नहीं मिला।');

        $part = max(1, (int) $request->input('part', 1));
        $list = $q->skip(($part - 1) * \App\Services\IdCardService::CHUNK)->take(\App\Services\IdCardService::CHUNK)->get();
        abort_if($list->isEmpty(), 404);
        $layout = $request->input('layout') === 'single' ? 'single' : 'sheet';

        AuditLog::record('idcards.downloaded', null, ['count' => $list->count(), 'part' => $part, 'layout' => $layout]);
        if ($request->input('format') === 'html') {
            return response($cards->html($list, $layout));
        }

        return $cards->pdf($list, $layout)->stream('Yatra-ID-Cards-'.now()->format('Ymd').'-part'.$part.'.pdf');
    }

    /** QR code target: staff scan -> opens the booking (login + record access still required). */
    public function verify(string $token)
    {
        $booking = Booking::where('booking_token', strtoupper($token))->firstOrFail();
        Gate::authorize('view', $booking);

        return redirect()->route('admin.bookings.show', $booking);
    }

    private function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:120', "regex:/^[\p{L}\p{M}\s.'-]+$/u"],
            'mobile_number' => ['required', 'digits:10'],
            'age' => ['required', 'integer', 'min:1', 'max:110'],
            'gender' => ['required', Rule::in(array_keys(config('yatra.genders')))],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'ticket_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'document_type' => ['nullable', Rule::in(array_keys(config('yatra.identity_types')))],
            'aadhaar_number' => ['nullable', 'digits:12'],
            'document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:5120'],
        ];
    }

    private function messages(): array
    {
        return [
            'full_name.required' => 'कृपया यात्री का पूरा नाम लिखें।',
            'full_name.regex' => 'नाम में केवल अक्षर एवं स्पेस का प्रयोग करें।',
            'mobile_number.digits' => 'मोबाइल नंबर 10 अंकों का होना चाहिए।',
            'age.*' => 'कृपया सही आयु लिखें।',
            'gender.*' => 'कृपया लिंग चुनें।',
            'address.*' => 'कृपया पूरा पता लिखें।',
            'aadhaar_number.digits' => 'आधार नंबर 12 अंकों का होना चाहिए।',
            'document.*' => 'केवल JPG, PNG अथवा PDF (अधिकतम 5 MB) स्वीकार है।',
        ];
    }
}
