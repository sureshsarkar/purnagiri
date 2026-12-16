<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PassengerDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $docs = PassengerDocument::query()->visibleTo($user)->with('booking')
            ->when(! $user->hasAccess('documents.view_sensitive'), fn ($q) => $q->where('document_type', '!=', 'aadhaar'))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('booking', fn ($b) => $b->search($request->q)))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.documents.index', ['documents' => $docs]);
    }

    public function show(PassengerDocument $document)
    {
        Gate::authorize('view', $document);

        return $this->stream($document, 'inline');
    }

    public function download(PassengerDocument $document)
    {
        Gate::authorize('download', $document);

        return $this->stream($document, 'attachment');
    }

    public function destroy(PassengerDocument $document)
    {
        Gate::authorize('delete', $document);
        Storage::disk('local')->delete($document->private_file_path);
        AuditLog::record('document.deleted', $document, ['booking_id' => $document->booking_id]);
        $document->delete();

        return back()->with('success', 'दस्तावेज़ हटा दिया गया।');
    }

    // ---- verification workflow (Document Verification module) ----
    public function verification(Request $request)
    {
        $user = $request->user();
        $docs = PassengerDocument::query()->visibleTo($user)->with(['booking'])
            ->when(! $user->hasAccess('documents.view_sensitive'), fn ($q) => $q->where('document_type', '!=', 'aadhaar'))
            ->when($request->filled('status'), fn ($q) => $q->where('verification_status', $request->status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.documents.verification', ['documents' => $docs]);
    }

    public function decide(Request $request, PassengerDocument $document)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:verify,approve,reject'],
            'remarks' => ['nullable', 'string', 'max:500', 'required_if:decision,reject'],
        ]);
        Gate::authorize('verify', [$document, $data['decision']]);

        $status = ['verify' => 'verified', 'approve' => 'approved', 'reject' => 'rejected'][$data['decision']];
        $old = ['status' => $document->verification_status];
        $document->update(['verification_status' => $status, 'verification_remarks' => $data['remarks'] ?? null, 'verified_by' => $request->user()->id, 'verified_at' => now()]);
        AuditLog::record('verification.'.$data['decision'], $document, [], $old, ['status' => $status, 'remarks' => $data['remarks'] ?? null]);

        return back()->with('success', 'दस्तावेज़ की स्थिति: '.$status);
    }

    private function stream(PassengerDocument $document, string $disposition)
    {
        abort_unless(Storage::disk('local')->exists($document->private_file_path), 404);
        AuditLog::record('document.'.($disposition === 'inline' ? 'viewed' : 'downloaded'), $document, ['booking_id' => $document->booking_id, 'sensitive' => $document->document_type === 'aadhaar']);

        $name = 'document-'.$document->booking_id.'-'.$document->id.'.'.pathinfo($document->private_file_path, PATHINFO_EXTENSION);

        return response()->file(Storage::disk('local')->path($document->private_file_path), [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => $disposition.'; filename="'.$name.'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
