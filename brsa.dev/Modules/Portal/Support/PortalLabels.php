<?php

namespace Modules\Portal\Support;

final class PortalLabels
{
    /** @return array{label: string, color: string} */
    public static function salePayment(mixed $status): array
    {
        return match ((int) $status) {
            1 => ['label' => 'En attente', 'color' => 'secondary'],
            2 => ['label' => 'À échéance', 'color' => 'warning'],
            3 => ['label' => 'Partiel', 'color' => 'info'],
            default => ['label' => 'Payé', 'color' => 'success'],
        };
    }

    /** @return array{label: string, color: string} */
    public static function sale(mixed $status): array
    {
        return match ((int) $status) {
            1 => ['label' => 'Terminée', 'color' => 'success'],
            2 => ['label' => 'En attente', 'color' => 'warning'],
            3 => ['label' => 'Brouillon', 'color' => 'secondary'],
            4 => ['label' => 'Retournée', 'color' => 'danger'],
            5 => ['label' => 'En traitement', 'color' => 'info'],
            default => ['label' => 'Statut inconnu', 'color' => 'secondary'],
        };
    }

    /** @return array{label: string, color: string} */
    public static function transit(string $status): array
    {
        $label = (string) config('transit.dossier_statuses.' . $status, ucfirst(str_replace('_', ' ', $status)));

        $color = match ($status) {
            'closed', 'delivered' => 'success',
            'cancelled' => 'danger',
            'cleared' => 'info',
            'draft' => 'secondary',
            'on_hold' => 'warning',
            default => 'primary',
        };

        return ['label' => $label, 'color' => $color];
    }

    /** @return array{label: string, color: string} */
    public static function ticket(string $status): array
    {
        $enum = '\\Modules\\Helpdesk\\Enums\\TicketStatus';
        if (class_exists($enum) && ($case = $enum::tryFrom($status))) {
            return ['label' => $case->label(), 'color' => $case->color()];
        }

        return match ($status) {
            'new' => ['label' => 'Nouveau', 'color' => 'info'],
            'open' => ['label' => 'Ouvert', 'color' => 'primary'],
            'pending' => ['label' => 'En attente', 'color' => 'warning'],
            'resolved' => ['label' => 'Résolu', 'color' => 'success'],
            'closed' => ['label' => 'Clôturé', 'color' => 'dark'],
            'reopened' => ['label' => 'Réouvert', 'color' => 'danger'],
            default => ['label' => ucfirst($status), 'color' => 'secondary'],
        };
    }

    /** @return array{label: string, color: string} */
    public static function priority(string $priority): array
    {
        return match ($priority) {
            'urgent' => ['label' => 'Urgente', 'color' => 'danger'],
            'high' => ['label' => 'Haute', 'color' => 'warning'],
            'low' => ['label' => 'Basse', 'color' => 'secondary'],
            default => ['label' => 'Normale', 'color' => 'info'],
        };
    }
}
