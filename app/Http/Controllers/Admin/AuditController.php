<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $logs = AuditLog::with('user')
            ->when(! ($u->isSuperAdmin() || $u->data_access_scope === 'all'), fn ($q) => $q->where('user_id', $u->id))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('action', 'like', '%'.$request->q.'%')->orWhere('entity_type', 'like', '%'.$request->q.'%')))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.audit', ['logs' => $logs]);
    }
}
