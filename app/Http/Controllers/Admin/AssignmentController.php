<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\StaffRecordAssignment;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function __construct(private StaffService $staff) {}

    public function index(Request $request)
    {
        $actor = $request->user();
        $staffList = User::where('account_status', 'active')->where('id', '!=', $actor->id)->orderBy('full_name')->get()->reject->isSuperAdmin();
        $selected = $request->filled('staff') ? $staffList->firstWhere('id', (int) $request->staff) : null;

        $assigned = $selected
            ? StaffRecordAssignment::where('staff_id', $selected->id)->where('assignable_type', 'booking')->with('booking')->latest('assigned_at')->paginate(25, ['*'], 'a')->withQueryString()
            : null;

        $candidates = Booking::query()->active()->visibleTo($actor)->search($request->input('q'))
            ->when($selected, fn ($q) => $q->whereNotIn('id', StaffRecordAssignment::where('staff_id', $selected->id)->where('assignable_type', 'booking')->select('assignable_id')))
            ->latest('id')->paginate(25, ['*'], 'c')->withQueryString();

        return view('admin.staff.assignments', compact('staffList', 'selected', 'assigned', 'candidates'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['staff_id' => ['required', 'integer', 'exists:users,id'], 'bookings' => ['required', 'array', 'max:200'], 'bookings.*' => ['integer']]);
        $n = $this->staff->assignBookings($request->user(), User::findOrFail($data['staff_id']), $data['bookings']);

        return back()->with('success', $n.' booking(s) assigned.');
    }

    public function destroy(Request $request)
    {
        $data = $request->validate(['staff_id' => ['required', 'integer', 'exists:users,id'], 'bookings' => ['required', 'array', 'max:200'], 'bookings.*' => ['integer']]);
        $n = $this->staff->unassignBookings($request->user(), User::findOrFail($data['staff_id']), $data['bookings']);

        return back()->with('success', $n.' assignment(s) removed.');
    }

    public function search(Request $request)
    {
        return response()->json(Booking::query()->visibleTo($request->user())->search($request->input('q'))->limit(10)->get(['id', 'booking_token', 'full_name']));
    }
}
