<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\ReviewRequest;
use App\Services\ReviewSubjects;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ReviewRequestController extends Controller
{
    private function ready(): void
    {
        abort_unless(Schema::hasTable('review_requests'), 503, 'Pengajuan menunggu penerapan migration.');
    }

    public function index(Request $request)
    {
        $ready = Schema::hasTable('review_requests');
        $rows = $ready ? ReviewRequest::where('requester_id', $request->user()->id)->latest('id')->paginate(20) : null;

        return view('reviews.index', compact('rows', 'ready'));
    }

    public function create(Request $request, ReviewSubjects $subjects)
    {
        $this->ready();
        $data = $request->validate(['kind' => ['required', Rule::in(array_keys(ReviewRequest::KINDS))], 'subject_type' => ['required', Rule::in(array_keys(ReviewSubjects::TYPES))], 'subject_id' => 'required|integer|min:1']);
        $subject = $subjects->authorized($request->user(), $data['kind'], $data['subject_type'], $data['subject_id']);

        return view('reviews.create', ['subjectTitle' => $subjects->title($subject), 'data' => $data]);
    }

    public function store(StoreReviewRequest $request, ReviewSubjects $subjects)
    {
        $this->ready();
        $data = $request->validated();
        $subjects->authorized($request->user(), $data['kind'], $data['subject_type'], $data['subject_id']);
        try {
            DB::transaction(function () use ($request, $data, $subjects) {
                $subjects->authorized($request->user(), $data['kind'], $data['subject_type'], $data['subject_id']);
                $record = new ReviewRequest(['reason' => $data['reason']]);
                $record->forceFill(['requester_id' => $request->user()->id, 'kind' => $data['kind'], 'subject_type' => $data['subject_type'], 'subject_id' => $data['subject_id'], 'status' => 'pending'])->save();
            });
        } catch (UniqueConstraintViolationException) {
            return to_route('reviews.index')->with('status', 'Masih ada pengajuan untuk data ini yang menunggu tinjauan.');
        }

        return to_route('reviews.index')->with('status', 'Pengajuan dikirim. Data asli belum berubah; admin akan meninjaunya.');
    }

    public function show(Request $request, int $review)
    {
        $this->ready();
        $review = ReviewRequest::where('requester_id', $request->user()->id)->findOrFail($review);

        return view('reviews.show', compact('review'));
    }
}
