<?php

namespace App\Services;

use App\Models\AcademicCourse;
use App\Models\AcademicSemester;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\MarketListing;
use App\Models\Note;
use App\Models\ReviewRequest;
use App\Models\User;

class ReviewSubjects
{
    public const TYPES = ['semester' => 'Semester', 'course' => 'Mata kuliah/nilai', 'notes' => 'Catatan publik', 'marketplace' => 'Barang marketplace', 'topics' => 'Topik forum', 'replies' => 'Balasan forum'];

    public function authorized(User $user, string $kind, string $type, int $id)
    {
        if ($kind === 'academic_correction') {
            abort_unless($user->role === User::ROLE_USER, 403);

            return match ($type) {
                'semester' => AcademicSemester::where('user_id', $user->id)->findOrFail($id),
                'course' => AcademicCourse::whereHas('academicSemester', fn ($q) => $q->where('user_id', $user->id))->findOrFail($id),
                default => abort(404),
            };
        }
        abort_unless($kind === 'content_report', 404);

        return match ($type) {
            'notes' => Note::publicNotes()->findOrFail($id),
            'marketplace' => MarketListing::findOrFail($id),
            'topics' => ForumTopic::findOrFail($id),
            'replies' => ForumReply::findOrFail($id),
            default => abort(404),
        };
    }

    public function title($subject): string
    {
        return $subject->title ?? $subject->course_name ?? $subject->name ?? mb_substr($subject->body ?? '', 0, 100);
    }

    public function adminUrl(ReviewRequest $review): ?string
    {
        if ($review->kind === 'content_report') {
            return route('admin.moderation.index', ['type' => $review->subject_type]);
        }
        $semester = $review->subject_type === 'course' ? AcademicCourse::find($review->subject_id)?->academicSemester : AcademicSemester::find($review->subject_id);

        return $semester ? route('admin.students.semesters.show', [$semester->user_id, $semester]) : null;
    }
}
