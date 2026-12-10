<?php

namespace App\Services;

use App\Enums\AcademicGrade;
use App\Models\AcademicSemester;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class AcademicGpaCalculator
{
    /** Aggregate in SQL; grade weights always come from the existing enum. */
    private function totals(): QueryBuilder
    {
        $case = 'CASE grade';
        $bindings = [];
        foreach (AcademicGrade::cases() as $grade) {
            $case .= ' WHEN ? THEN ?';
            array_push($bindings, $grade->value, $grade->points());
        }
        $case .= ' ELSE 0 END';

        return DB::table('academic_courses')->selectRaw(
            'COUNT(*) as courses_count, COALESCE(SUM(credits), 0) as courses_sum_credits, '
            .'COALESCE(SUM(CASE WHEN grade IS NOT NULL THEN credits ELSE 0 END), 0) as graded_credits, '
            .'COALESCE(SUM(CASE WHEN grade IS NULL THEN credits ELSE 0 END), 0) as ungraded_credits, '
            .'COALESCE(SUM(credits * ('.$case.')), 0) as weighted_points_scaled', $bindings
        );
    }

    /** Constant query count for any number of semester cards; never loads course collections. */
    public function withSemesterStatistics(Builder $query): Builder
    {
        $totals = $this->totals()
            ->whereIn('academic_semester_id', (clone $query)->reorder()->select('academic_semesters.id'))
            ->addSelect('academic_semester_id')->groupBy('academic_semester_id');
        $query->leftJoinSub($totals, 'grade_totals', 'academic_semesters.id', '=', 'grade_totals.academic_semester_id')
            ->select('academic_semesters.*');
        foreach (['courses_count', 'courses_sum_credits', 'graded_credits', 'ungraded_credits', 'weighted_points_scaled'] as $column) {
            $query->selectRaw('COALESCE(grade_totals.'.$column.', 0) as '.$column);
        }

        return $query;
    }

    /** All graded entries count, including repeats; callers supply the authenticated user. */
    public function forUser(User $user): array
    {
        $totals = $this->totals()->whereIn('academic_semester_id', $user->academicSemesters()->select('id'))->first();

        return $this->summarize($totals);
    }

    /** Call after authorizing access to the semester; no database write or stored GPA. */
    public function forSemester(AcademicSemester $semester): array
    {
        return $this->summarize($this->totals()->where('academic_semester_id', $semester->id)->first());
    }

    /** Convert SQL integer aggregates to presentation data without rounding intermediate values. */
    public function summarize(object $totals): array
    {
        $graded = (int) $totals->graded_credits;
        $weighted = (int) $totals->weighted_points_scaled;
        $gpa = null;
        if ($graded > 0) {
            // Integer quotient and remainder implement round-half-up at the final display step only.
            $hundredths = intdiv($weighted, $graded);
            if (($weighted % $graded) * 2 >= $graded) {
                $hundredths++;
            }
            $gpa = $this->decimal($hundredths);
        }

        return [
            'courses' => (int) $totals->courses_count,
            'total_credits' => (int) $totals->courses_sum_credits,
            'graded_credits' => $graded,
            'ungraded_credits' => (int) $totals->ungraded_credits,
            'weighted_points_scaled' => $weighted,
            'weighted_points_label' => $this->decimal($weighted),
            'gpa' => $gpa,
            'gpa_label' => $gpa ?? 'Belum tersedia',
        ];
    }

    private function decimal(int $scaled): string
    {
        return intdiv($scaled, AcademicGrade::SCALE).'.'.str_pad((string) ($scaled % AcademicGrade::SCALE), 2, '0', STR_PAD_LEFT);
    }
}
