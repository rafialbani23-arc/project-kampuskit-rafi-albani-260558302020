<?php

namespace App\Services;

use App\Enums\AcademicGrade;
use App\Models\AcademicSemester;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class AcademicTargetSimulator
{
    // Targets support six decimal places; all comparisons use exact integer fractions.
    private const TARGET_SCALE = 1000000;

    public function __construct(private AcademicGpaCalculator $calculator) {}

    public function cumulative(User $user, string $target, int $plannedCredits): array
    {
        if ($plannedCredits < 1 || $plannedCredits > 24) {
            throw new InvalidArgumentException('Rencana SKS harus antara 1 dan 24.');
        }

        return $this->simulate($this->calculator->forUser($user), $target, $plannedCredits, 'cumulative');
    }

    public function semester(AcademicSemester $semester, string $target): array
    {
        Gate::authorize('view', $semester);
        $summary = $this->calculator->forSemester($semester);

        return $this->simulate($summary, $target, $summary['ungraded_credits'], 'semester', $semester->id);
    }

    private function targetUnits(string $target): int
    {
        if (! preg_match('/^[0-4](?:\.[0-9]{1,6})?$/D', $target)) {
            throw new InvalidArgumentException('Target harus desimal 0–4 dengan maksimal enam angka desimal.');
        }
        [$whole, $fraction] = array_pad(explode('.', $target), 2, '');
        $units = (int) $whole * self::TARGET_SCALE + (int) str_pad($fraction, 6, '0');
        if ($units > 4 * self::TARGET_SCALE) {
            throw new InvalidArgumentException('Target maksimal 4.00.');
        }

        return $units;
    }

    private function simulate(array $summary, string $target, int $planned, string $mode, ?int $semesterId = null): array
    {
        $targetUnits = $this->targetUnits($target);
        $current = $summary['graded_credits'];
        $weighted = $summary['weighted_points_scaled'];
        $factor = intdiv(self::TARGET_SCALE, AcademicGrade::SCALE);
        $grades = AcademicGrade::cases();
        $minimum = min(array_map(fn ($grade) => $grade->points(), $grades)) * $factor;
        $maximum = max(array_map(fn ($grade) => $grade->points(), $grades)) * $factor;
        $total = $current + $planned;
        $numerator = $targetUnits * $total - $weighted * $factor;
        $denominator = $planned * self::TARGET_SCALE;
        $status = $planned === 0
            ? ($summary['courses'] === 0 ? 'empty' : 'no_remaining_credits')
            : ($numerator <= $minimum * $planned ? 'already_secured' : ($numerator > $maximum * $planned ? 'impossible' : 'achievable'));
        $messages = [
            'empty' => 'Semester belum memiliki mata kuliah. Tidak ada SKS untuk disimulasikan.',
            'no_remaining_credits' => 'Seluruh mata kuliah sudah dinilai. Tidak ada SKS tersisa untuk disimulasikan.',
            'already_secured' => 'Target minimal sudah aman secara matematis bahkan jika seluruh SKS rencana mendapat E.',
            'impossible' => 'Target tidak dapat dicapai pada jumlah SKS ini, bahkan dengan rata-rata nilai maksimum.',
            'achievable' => 'Target dapat dicapai secara matematis. Hasil aktual bergantung pada nilai yang diperoleh.',
        ];

        return [
            'mode' => $mode,
            'semester_id' => $semesterId,
            'current_gpa' => $summary['gpa'],
            'target_gpa' => $this->format($targetUnits, self::TARGET_SCALE),
            'target_exact' => ['numerator' => $targetUnits, 'denominator' => self::TARGET_SCALE],
            'current_credits' => $current,
            'current_weighted_points_scaled' => $weighted,
            'planned_credits' => $planned,
            'required_average' => $planned ? $this->format($numerator, $denominator) : null,
            'required_average_exact' => $planned ? ['numerator' => $numerator, 'denominator' => $denominator] : null,
            // Capped for the future UI scale; impossible status means this capped value is NOT sufficient.
            'effective_minimum_average' => $planned ? $this->ceiling(max($minimum * $planned, min($maximum * $planned, $numerator)), $denominator) : null,
            'effective_minimum_is_sufficient' => $planned > 0 && $status !== 'impossible',
            'minimum_possible' => $total ? $this->format($weighted * $factor + $minimum * $planned, $total * self::TARGET_SCALE) : null,
            'maximum_possible' => $total ? $this->format($weighted * $factor + $maximum * $planned, $total * self::TARGET_SCALE) : null,
            'target_met_now' => $current > 0 ? $weighted * $factor >= $targetUnits * $current : null,
            'mathematically_possible' => $planned ? $status !== 'impossible' : null,
            'status' => $status,
            'message' => $messages[$status],
            'recommendations' => [
                'grade_scale' => array_map(fn ($grade) => ['grade' => $grade->value, 'weight' => $this->format($grade->points(), AcademicGrade::SCALE)], $grades),
                'message' => 'Kebutuhan adalah rata-rata tertimbang SKS, bukan satu nilai huruf yang pasti cukup untuk seluruh mata kuliah. Kombinasi nilai dapat berbeda. Simulasi bukan jaminan hasil; skala KampusKit dapat berbeda dari kampusmu.',
            ],
        ];
    }

    /** Round an effective minimum upward so two-decimal display never understates the threshold. */
    private function ceiling(int $numerator, int $denominator): string
    {
        $scaled = intdiv($numerator * AcademicGrade::SCALE, $denominator);
        if (($numerator * AcademicGrade::SCALE) % $denominator !== 0) {
            $scaled++;
        }

        return $this->format($scaled, AcademicGrade::SCALE);
    }

    /** Exact round-half-up to two decimals, including negative required averages. */
    private function format(int $numerator, int $denominator): string
    {
        $absolute = abs($numerator) * AcademicGrade::SCALE;
        $scaled = intdiv($absolute, $denominator);
        if (($absolute % $denominator) * 2 >= $denominator) {
            $scaled++;
        }

        return ($numerator < 0 && $scaled > 0 ? '-' : '').intdiv($scaled, AcademicGrade::SCALE).'.'.str_pad((string) ($scaled % AcademicGrade::SCALE), 2, '0', STR_PAD_LEFT);
    }
}
