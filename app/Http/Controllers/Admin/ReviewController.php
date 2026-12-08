<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReviewRequest;
use App\Notifications\ReviewRequestUpdated;
use App\Services\ReviewSubjects;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(array_keys(ReviewRequest::STATUSES))], 'kind' => ['nullable', Rule::in(array_keys(ReviewRequest::KINDS))]]);
        $ready = Schema::hasTable('review_requests');
        $rows = $ready ? ReviewRequest::with('requester:id,name')->when(filled($data['status'] ?? null), fn ($q) => $q->where('status', $data['status']))->when(filled($data['kind'] ?? null), fn ($q) => $q->where('kind', $data['kind']))->latest('id')->paginate(20)->withQueryString() : null;

        return view('admin.reviews.index', ['rows' => $rows, 'filters' => $data, 'ready' => $ready]);
    }

    public function show(int $review, ReviewSubjects $subjects)
    {
        abort_unless(Schema::hasTable('review_requests'), 503);
        $review = ReviewRequest::with('requester:id,name,email')->findOrFail($review);

        return view('admin.reviews.show', ['review' => $review, 'subjectUrl' => $subjects->adminUrl($review)]);
    }

    public function update(Request $request, int $review)
    {
        abort_unless(Schema::hasTable('review_requests') && Schema::hasTable('academic_audit_logs'), 503);
        $data = $request->validate(['status' => ['required', Rule::in(['resolved', 'rejected'])], 'response' => 'required|string|min:10|max:2000'], ['response.required' => 'Tanggapan wajib diisi.', 'response.min' => 'Tanggapan setidaknya 10 karakter.']);
        DB::transaction(function () use ($request, $review, $data) {
            $record = ReviewRequest::lockForUpdate()->findOrFail($review);
            abort_unless($record->status === 'pending', 409, 'Pengajuan ini sudah ditinjau. Muat ulang untuk melihat tanggapan.');
            $record->forceFill([...$data, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();
            DB::table('academic_audit_logs')->insert(['actor_id' => $request->user()->id, 'student_id' => $record->requester_id, 'subject_type' => 'review', 'subject_id' => $record->id, 'action' => 'reviewed', 'before' => json_encode(['status' => 'pending']), 'after' => json_encode(['status' => $data['status']]), 'reason' => $data['response'], 'created_at' => now()]);
            $record->requester->notify(new ReviewRequestUpdated($record));
        });

        return to_route('admin.reviews.show', $review)->with('status', 'Tanggapan disimpan dan notifikasi dalam aplikasi dikirim.');
    }
}
