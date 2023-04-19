<?php

namespace App\Traits;

trait CalculatePercentage
{
    public function calculatePercentage($current, $previous) {
        $percentage = "0%";
        if ($previous == 0 && $current == 0) {
            return $percentage;
        }
        if ($previous == 0 && $current != 0) {
            $percentage = "+100%";
            return $percentage;
        }
        if ($previous != 0 && $current == 0) {
            $percentage = "-100%";
            return $percentage;
        }
        if ($current > $previous) {
            $increase = $current - $previous;
            $percentage = "+".round(($increase / $previous) * 100, 2)."%";
        }
        if ($current < $previous) {
            $decrease = $previous - $current;
            $percentage = "-".round(($decrease / $current) * 100, 2)."%";
        }
        return $percentage;
    }
}
