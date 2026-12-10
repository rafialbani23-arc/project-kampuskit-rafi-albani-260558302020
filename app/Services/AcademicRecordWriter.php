<?php

namespace App\Services;

use App\Models\AcademicCourse;
use App\Models\AcademicSemester;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AcademicRecordWriter
{
    public function saveSemester(AcademicSemester $semester, array $data, string $reason = 'Pembaruan semester'): AcademicSemester
    {
        return DB::transaction(function () use ($semester, $data, $reason) {
            $this->ensureReady();
            $semester = $semester->exists ? AcademicSemester::lockForUpdate()->findOrFail($semester->id) : $semester;
            $before = $semester->exists ? $semester->only(['name', 'academic_year', 'semester_number']) : null;
            $semester->fill($data)->save();
            $after = $semester->only(['name', 'academic_year', 'semester_number']);
            if ($before !== $after) {
                $this->record($semester->user_id, 'semester', $semester->id, $before ? 'updated' : 'created', $before, $after, $reason);
            }

            return $semester;
        });
    }

    public function saveCourse(AcademicSemester $semester, AcademicCourse $course, array $data, string $reason = 'Pembaruan mata kuliah'): AcademicCourse
    {
        return DB::transaction(function () use ($semester, $course, $data, $reason) {
            $this->ensureReady();
            $course = $course->exists ? $semester->courses()->lockForUpdate()->findOrFail($course->id) : $semester->courses()->make();
            $before = $course->exists ? $course->only(['course_name', 'course_code', 'credits', 'grade']) : null;
            $course->fill($data)->save();
            $after = $course->only(['course_name', 'course_code', 'credits', 'grade']);
            if ($before !== $after) {
                $this->record($semester->user_id, 'course', $course->id, $before ? 'updated' : 'created', $before, $after, $reason);
            }

            return $course;
        });
    }

    public function deleteCourse(AcademicCourse $course, string $reason = 'Penghapusan mata kuliah'): void
    {
        DB::transaction(function () use ($course, $reason) {
            $this->ensureReady();
            $course = AcademicCourse::lockForUpdate()->findOrFail($course->id);
            $this->record($course->academicSemester->user_id, 'course', $course->id, 'deleted', $course->only(['course_name', 'course_code', 'credits', 'grade']), null, $reason);
            $course->delete();
        });
    }

    public function deleteSemester(AcademicSemester $semester, string $reason = 'Penghapusan semester'): void
    {
        DB::transaction(function () use ($semester, $reason) {
            $this->ensureReady();
            $semester = AcademicSemester::lockForUpdate()->findOrFail($semester->id);
            foreach ($semester->courses()->orderBy('id')->cursor() as $course) {
                $this->record($semester->user_id, 'course', $course->id, 'deleted', $course->only(['course_name', 'course_code', 'credits', 'grade']), null, $reason);
            }
            $this->record($semester->user_id, 'semester', $semester->id, 'deleted', $semester->only(['name', 'academic_year', 'semester_number']), null, $reason);
            $semester->delete();
        });
    }

    private function ensureReady(): void
    {
        abort_unless(Schema::hasTable('academic_audit_logs'), 503, 'Pengelolaan akademik menunggu penerapan migration riwayat perubahan.');
    }

    private function record(int $studentId, string $type, int $id, string $action, ?array $before, ?array $after, string $reason): void
    {
        DB::table('academic_audit_logs')->insert([
            'actor_id' => auth()->id(), 'student_id' => $studentId,
            'subject_type' => $type, 'subject_id' => $id, 'action' => $action,
            'before' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            'reason' => $reason, 'created_at' => now(),
        ]);
    }
}
