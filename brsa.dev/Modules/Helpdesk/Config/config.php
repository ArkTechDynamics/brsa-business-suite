<?php

return [
    'name' => 'Helpdesk',

    /*
    |--------------------------------------------------------------------------
    | SLA
    |--------------------------------------------------------------------------
    | Valeurs par défaut utilisées lorsqu'aucune politique SLA n'est
    | configurée. Les politiques de la table helpdesk_sla_policies
    | surchargent ces valeurs (y compris les horaires ouvrés).
    */
    'sla' => [
        'default_first_response_minutes' => 240,
        'default_resolution_minutes' => 2880,
        'alert_percent' => 80,
        'auto_close_hours' => 72,
        'reopen_days' => 7,
        'recalculate_on_priority_change' => true,
        'pause_statuses' => ['pending', 'on_hold'],
        'business_hours' => [
            'timezone' => 'Africa/Dakar',
            'days' => [1, 2, 3, 4, 5],
            'start' => '08:00',
            'end' => '18:00',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pièces jointes (MVP local, branchement GED en phase 2)
    |--------------------------------------------------------------------------
    */
    'attachments' => [
        'directory' => 'uploads/helpdesk',
        'max_kb' => 10240,
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip'],
    ],
];
