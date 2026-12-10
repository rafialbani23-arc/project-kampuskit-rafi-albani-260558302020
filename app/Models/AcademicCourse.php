<?php

namespace App\Models;

use App\Enums\AcademicGrade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['course_name', 'course_code', 'credits', 'grade'])]
class AcademicCourse extends Model
{
    protected function casts(): array
    {
        return ['credits' => 'integer'];
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class);
    }

    public function gradePoints(): ?int
    {
        return $this->grade === null ? null : AcademicGrade::from($this->grade)->points();
    }
}
