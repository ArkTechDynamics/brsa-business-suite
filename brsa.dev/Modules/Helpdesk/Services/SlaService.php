<?php

namespace Modules\Helpdesk\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Modules\Helpdesk\Entities\SlaPolicy;
use Modules\Helpdesk\Entities\TicketCategory;

class SlaService
{
    /**
     * Politique applicable : celle de la catégorie (si active), sinon la
     * politique par défaut active, sinon la première politique active.
     */
    public function policyFor(?TicketCategory $category = null): ?SlaPolicy
    {
        $policy = $category?->slaPolicy;
        if ($policy && $policy->is_active) {
            return $policy;
        }

        return SlaPolicy::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function dueDates(?SlaPolicy $policy, CarbonInterface $from): array
    {
        $firstResponse = (int) ($policy?->first_response_minutes
            ?? config('helpdesk.sla.default_first_response_minutes', 240));
        $resolution = (int) ($policy?->resolution_minutes
            ?? config('helpdesk.sla.default_resolution_minutes', 2880));
        $hours = $policy?->business_hours ?: config('helpdesk.sla.business_hours', []);

        return [
            $this->addMinutes($from, $firstResponse, $hours),
            $this->addMinutes($from, $resolution, $hours),
        ];
    }

    /**
     * Ajoute des minutes ouvrées. Sans horaires ouvrés configurés, l'ajout est
     * calendaire (24/7).
     */
    public function addMinutes(CarbonInterface $from, int $minutes, ?array $businessHours = null): Carbon
    {
        $start = Carbon::instance($from)->copy();
        if ($minutes <= 0) {
            return $start;
        }

        $hours = $this->normalizeBusinessHours($businessHours);
        if (!$hours) {
            return $start->addMinutes($minutes);
        }

        $cursor = $start->copy()->setTimezone($hours['timezone']);
        $remaining = $minutes;
        $cursor = $this->nextOpening($cursor, $hours);

        for ($guard = 0; $guard < 3660 && $remaining > 0; $guard++) {
            $dayEnd = $cursor->copy()->setTimeFromTimeString($hours['end']);
            $available = (int) floor(($dayEnd->getTimestamp() - $cursor->getTimestamp()) / 60);

            if ($available <= 0) {
                $cursor = $this->nextOpening($cursor->copy()->addDay()->startOfDay(), $hours);
                continue;
            }

            if ($remaining <= $available) {
                $cursor->addMinutes($remaining);
                $remaining = 0;
            } else {
                $remaining -= $available;
                $cursor = $this->nextOpening($cursor->copy()->addDay()->startOfDay(), $hours);
            }
        }

        return $cursor->setTimezone($start->getTimezone());
    }

    public function normalizeBusinessHours(?array $hours): ?array
    {
        if (!$hours) {
            return null;
        }

        $days = array_values(array_unique(array_map('intval', (array) ($hours['days'] ?? []))));
        $days = array_values(array_filter($days, fn (int $day) => $day >= 1 && $day <= 7));
        $start = $hours['start'] ?? null;
        $end = $hours['end'] ?? null;

        if (!$days || !$start || !$end) {
            return null;
        }

        return [
            'timezone' => $hours['timezone'] ?? 'Africa/Dakar',
            'days' => $days,
            'start' => $start,
            'end' => $end,
        ];
    }

    public function businessHoursSummary(?array $hours): string
    {
        $normalized = $this->normalizeBusinessHours($hours);
        if (!$normalized) {
            return __('24 h / 24, 7 j / 7');
        }

        $labels = [
            1 => __('Lun'), 2 => __('Mar'), 3 => __('Mer'), 4 => __('Jeu'),
            5 => __('Ven'), 6 => __('Sam'), 7 => __('Dim'),
        ];
        $days = array_map(fn (int $day) => $labels[$day] ?? (string) $day, $normalized['days']);

        return implode(', ', $days) . ' '
            . $normalized['start'] . '–' . $normalized['end']
            . ' (' . $normalized['timezone'] . ')';
    }

    /**
     * Minutes restantes avant l'échéance (négatif si dépassée).
     */
    public function remainingMinutes(?CarbonInterface $due): ?int
    {
        if (!$due) {
            return null;
        }

        return (int) floor(($due->getTimestamp() - now()->getTimestamp()) / 60);
    }

    private function nextOpening(Carbon $cursor, array $hours): Carbon
    {
        $cursor = $cursor->copy();

        for ($i = 0; $i < 8; $i++) {
            if (!in_array((int) $cursor->isoWeekday(), $hours['days'], true)) {
                $cursor = $cursor->addDay()->startOfDay();
                continue;
            }

            $open = $cursor->copy()->setTimeFromTimeString($hours['start']);
            $close = $cursor->copy()->setTimeFromTimeString($hours['end']);

            if ($close->lessThanOrEqualTo($open)) {
                $cursor = $cursor->addDay()->startOfDay();
                continue;
            }
            if ($cursor->lessThan($open)) {
                return $open;
            }
            if ($cursor->lessThan($close)) {
                return $cursor;
            }

            $cursor = $cursor->addDay()->startOfDay();
        }

        return $cursor;
    }
}
