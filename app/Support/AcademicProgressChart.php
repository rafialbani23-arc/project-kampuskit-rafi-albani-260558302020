<?php

namespace App\Support;

/** Presentation geometry only: GPA values have already been calculated by AcademicGpaCalculator. */
class AcademicProgressChart
{
    public function layout(array $points): array
    {
        $width = max(720, count($points) * 84 + 100);
        $plot = [];
        $paths = ['semester_gpa' => '', 'cumulative_gpa' => ''];
        $connected = ['semester_gpa' => false, 'cumulative_gpa' => false];
        foreach ($points as $index => $point) {
            $x = count($points) === 1 ? $width / 2 : 60 + $index * ($width - 100) / (count($points) - 1);
            $item = ['x' => round($x, 2), 'show_label' => $index % max(1, (int) ceil(count($points) / 8)) === 0 || $index === count($points) - 1];
            foreach (array_keys($paths) as $series) {
                $y = $point[$series] === null ? null : round(25 + (4 - (float) $point[$series]) * 55, 2);
                $item[$series] = $y;
                if ($y === null) {
                    $connected[$series] = false;
                } else {
                    $paths[$series] .= ($connected[$series] ? ' L ' : ' M ').$item['x'].' '.$y;
                    $connected[$series] = true;
                }
            }
            $plot[] = $item;
        }

        return ['width' => $width, 'height' => 310, 'points' => $plot, 'paths' => $paths];
    }
}
