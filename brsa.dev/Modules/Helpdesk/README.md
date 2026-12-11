# Module Helpdesk (BRSA Business Suite)

Support client et interne : tickets, priorités, SLA, assignation, conversation,
notes internes, pièces jointes et base de connaissances.

## Activation

Le module est un module Nwidart standard (`Modules/Helpdesk`). L'activation du
code se fait dans `modules_statuses.json` :

```json
{
    "Helpdesk": true
}
```

L'enregistrement métier se fait dans `app/Services/ModuleRegistry.php`
(fichier socle, non modifié par le module) :

```php
'helpdesk' => [
    'module_name' => 'Helpdesk',
    'label' => 'Support',
    'group' => 'Operations',
    'description' => 'Support helpdesk : tickets, SLA, base de connaissances.',
    'access_permission' => 'module.helpdesk.access',
    'permissions' => [
        'helpdesk-ticket-view' => 'View support tickets',
        'helpdesk-ticket-create' => 'Create support tickets',
        'helpdesk-ticket-reply' => 'Reply to support tickets',
        'helpdesk-ticket-assign' => 'Assign support tickets',
        'helpdesk-ticket-manage' => 'Manage support tickets',
        'helpdesk-ticket-delete' => 'Delete support tickets',
        'helpdesk-sla-manage' => 'Manage SLA policies',
        'helpdesk-kb-view' => 'View knowledge base',
        'helpdesk-kb-manage' => 'Manage knowledge base',
        'helpdesk-report-view' => 'View support reports',
        'helpdesk-settings-manage' => 'Manage support settings',
    ],
    'legacy_access' => 'permissions',
],
```

Entrée de menu (le fichier `resources/views/backend/layout/sidebar.blade.php`
appartient au socle) :

```blade
@module('helpdesk')
@can('module.helpdesk.access')
@include('helpdesk::backend.layout.sidebar-menu')
@endcan
@endmodule
```

## Installation

```bash
php artisan migrate
php artisan module:seed Helpdesk
```

La migration `2026_12_08_000011_add_helpdesk_permissions.php` crée les
12 permissions et les attribue aux rôles 1, 2 et 8.

## Tâche planifiée

```bash
php artisan helpdesk:process
```

À planifier (cron scheduler) : clôture automatique 72 h après résolution
(R-HD-04) et historisation des dépassements SLA. Option `--dry-run`.

## Tables

| Table | Rôle |
|---|---|
| `helpdesk_sla_policies` | Politiques de délais (1re réponse, résolution, horaires ouvrés) |
| `helpdesk_ticket_categories` | Catégories et rattachement SLA |
| `helpdesk_tickets` | Ticket (racine) |
| `helpdesk_ticket_replies` | Réponses publiques et notes internes |
| `helpdesk_ticket_activities` | Journal d'activité |
| `helpdesk_ticket_attachments` | Pièces jointes (MVP local, GED en phase 2) |
| `helpdesk_kb_categories` | Catégories de la base de connaissances |
| `helpdesk_kb_articles` | Articles d'aide |

Les tables portent le préfixe `helpdesk_` ; la spec §6 nomme les mêmes
objets `tickets`, `ticket_*`, `sla_*`, `kb_*`.

## Portail client (phase 2)

Les routes `/support` du portail client ne sont pas livrées. Les fondations
sont présentes : `KbArticle::scopePortalVisible()`, les statuts de ticket
`reopened`, les champs CSAT et le polymorphisme `requester_type/requester_id`.
