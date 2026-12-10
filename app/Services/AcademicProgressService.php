<?php

namespace App\Services;

use App\Models\User;

class AcademicProgressService
{
    public function __construct(private AcademicGpaCalculator $calculator) {}

    public function forUser(User $user): array
    {
        $semesters = $this->calculator->withSemesterStatistics($user->academicSemesters()->getQuery())
            ->orderBy('academic_year')->orderBy('semester_number')->orderBy('academic_semesters.id')->get();
        $totals = (object) ['courses_count' => 0, 'courses_sum_credits' => 0, 'graded_credits' => 0, 'ungraded_credits' => 0, 'weighted_points_scaled' => 0];
        $points = [];
        $graded = [];
        foreach ($semesters as $semester) {
            $summary = $this->calculator->summarize($semester);
            foreach (array_keys(get_object_vars($totals)) as $field) {
                $totals->$field += (int) $semester->$field;
            }
            $cumulative = $this->calculator->summarize($totals);
            $point = [
                'id' => $semester->id, 'name' => $semester->name, 'academic_year' => $semester->academic_year,
                'semester_number' => $semester->semester_number,
                'semester_gpa' => $summary['gpa'], 'cumulative_gpa' => $cumulative['gpa'],
                'total_credits' => $summary['total_credits'], 'graded_credits' => $summary['graded_credits'],
                'weighted_points_scaled' => $summary['weighted_points_scaled'],
            ];
            $points[] = $point;
            if ($summary['gpa'] !== null) {
                $graded[] = $point;
            }
        }

        return ['points' => $points, 'summary' => $this->calculator->summarize($totals),
            'has_grades' => count($graded) > 0, 'trend' => $this->trend($graded)];
    }

    private function trend(array $graded): array
    {
        $latest = count($graded) ? $graded[array_key_last($graded)] : null;
        $previous = count($graded) > 1 ? $graded[count($graded) - 2] : null;
        if ($previous === null) {
            return ['status' => $latest ? 'insufficient' : 'empty', 'latest' => $latest, 'previous' => null, 'difference' => null,
                'message' => $latest ? 'Data belum cukup untuk membandingkan tren IP semester. Tambahkan nilai pada semester lain.' : 'Belum ada nilai untuk melihat tren IP semester.'];
        }
        // Compare exact weighted ratios; never derive a trend from rounded display GPAs.
        $difference = $latest['weighted_points_scaled'] * $previous['graded_credits'] - $previous['weighted_points_scaled'] * $latest['graded_credits'];
        $formatted = $this->calculator->summarize((object) [
            'courses_count' => 0, 'courses_sum_credits' => 0,
            'graded_credits' => $latest['graded_credits'] * $previous['graded_credits'],
            'ungraded_credits' => 0, 'weighted_points_scaled' => abs($difference),
        ])['gpa'];
        $status = $difference > 0 ? 'up' : ($difference < 0 ? 'down' : 'steady');

        return ['status' => $status, 'latest' => $latest, 'previous' => $previous,
            'difference' => ($difference > 0 ? '+' : ($difference < 0 ? '−' : '')).$formatted,
            'message' => match ($status) {
                'up' => 'IP semester naik dibanding semester sebelumnya yang memiliki nilai.', 'down' => 'IP semester turun dibanding semester sebelumnya yang memiliki nilai.', default => 'IP semester tetap dibanding semester sebelumnya yang memiliki nilai.'
            }];
    }
}
