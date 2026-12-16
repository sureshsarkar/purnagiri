<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use App\Services\StaffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Deleted bookings and staff. Everything here is Super Admin only (enforced server-side, not by a permission that could be handed out). */
class TrashController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
    }

    public function index(Request $request)
    {
        $this->guard($request);

        return view('admin.trash.index', [
            'bookings' => Booking::onlyTrashed()->orderByDesc('deleted_at')->paginate(25, ['*'], 'bp'),
            'staff' => User::onlyTrashed()->orderByDesc('deleted_at')->get(),
        ]);
    }

    public function restoreBooking(Request $request, int $id)
    {
        $this->guard($request);
        $booking = Booking::onlyTrashed()->findOrFail($id);
        $booking->restore();
        app(BookingService::class)->recalculate($booking);
        AuditLog::record('booking.restored', $booking);

        return back()->with('success', 'बुकिंग '.$booking->booking_token.' वापस restore कर दी गई।');
    }

    /** Irreversible: removes the booking, its payments, refunds, history and uploaded identity files. */
    public function purgeBooking(Request $request, int $id)
    {
        $this->guard($request);
        $booking = Booking::onlyTrashed()->with('documents')->findOrFail($id);
        $token = $booking->booking_token;
        foreach ($booking->documents as $doc) {
            Storage::disk('local')->delete($doc->private_file_path);
        }
        AuditLog::record('booking.purged', $booking, ['token' => $token]);
        DB::transaction(fn () => $booking->forceDelete());

        return back()->with('success', 'बुकिंग '.$token.' हमेशा के लिए डिलीट कर दी गई।');
    }

    public function restoreStaff(Request $request, int $id)
    {
        $this->guard($request);
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();
        // Comes back switched off: the Super Admin must re-activate deliberately.
        $user->forceFill(['account_status' => 'inactive'])->save();
        AuditLog::record('staff.restored', $user);

        return back()->with('success', 'Staff account restored as Inactive. Activate it from the staff page when ready.');
    }

    public function destroyStaff(Request $request, User $user, StaffService $staff)
    {
        $this->guard($request);
        $staff->assertManageable($request->user(), $user);
        $staff->revokeSessions($user);
        AuditLog::record('staff.deleted', $user, ['email' => $user->email]);
        $user->forceFill(['account_status' => 'archived'])->save();
        $user->delete();

        return redirect()->route('admin.staff.index')->with('success', 'Staff account deleted. It can be restored from Trash.');
    }
}
