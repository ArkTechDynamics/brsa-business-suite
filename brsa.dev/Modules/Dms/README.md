# Module Dms — GED transverse BRSA

Module Nwidart `Modules/Dms` (slug `dms`, tables `dms_*`) : gestion électronique
des documents du socle BRSA Business Suite.

## MVP livré

- Dossiers hiérarchiques (chemin matérialisé, arborescence, renommage, déplacement protégé).
- Documents avec métadonnées, tags et **versions immuables** (l'ancienne version reste téléchargeable).
- Stockage des binaires hors base sur le disque `documents` (`public/documents/dms/{dossier}`),
  noms aléatoires (`App\Support\UploadName::stamp()`), liste blanche MIME/extension.
- Téléchargement et aperçu **contrôlés** par policy + vérification SHA-256, jamais d'URL publique.
- ACL : confidentialité `public/internal/confidential/restricted` + partages utilisateur/rôle/client/fournisseur.
- Liens polymorphes `dms_document_links` vers Transit, Projets, Clients, Fournisseurs, Ventes, Achats, Dépenses
  (les classes absentes sont ignorées automatiquement).
- Archivage / restauration, recherche plein texte (index FULLTEXT + filtres), journal d'activité.
- Corbeille logique (`softDeletes`) et purge physique après 30 jours via `dms:purge-deleted`.
- Composant Blade réutilisable `<x-dms::panel :model="$record" :roles="[...]" />`.

## Phase 2

OCR / extraction de texte, prévisualisation Office, liens publics avec mot de passe
(`access_token` déjà prévu), politiques de rétention automatiques, signature électronique,
antivirus asynchrone, cycle de vie S3 (archivage froid), portail client documentaire complet.

## Commandes

```bash
php artisan dms:mark-expired
php artisan dms:purge-deleted --days=30
```

Les deux commandes sont planifiées quotidiennement par le service provider.

## Dépendances d'activation

L'enregistrement dans `app/Services/ModuleRegistry.php`, `modules_statuses.json` et la
migration de la base sont gérés par l'orchestrateur (hors périmètre de ce module).
