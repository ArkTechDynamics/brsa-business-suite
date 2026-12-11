<?php

namespace Modules\Helpdesk\Support;

final class Duration
{
    /**
     * Formate une durée en minutes pour l'affichage (ex. 150 => « 2 h 30 min »).
     */
    public static function human(int|float|null $minutes): string
    {
        if ($minutes === null || !is_finite((float) $minutes)) {
            return '—';
        }

        $total = (int) round(abs((float) $minutes));
        if ($total < 60) {
            return $total . ' min';
        }

        $days = intdiv($total, 1440);
        $hours = intdiv($total % 1440, 60);
        $mins = $total % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = $days . ' j';
        }
        if ($hours > 0) {
            $parts[] = $hours . ' h';
        }
        if ($mins > 0 && $days === 0) {
            $parts[] = $mins . ' min';
        }

        return implode(' ', $parts);
    }
}
