# OCR documentaire (GED) et télématique flotte

Ce document couvre deux briques transverses de BRSA Business Suite :

1. **OCR documentaire** dans `Modules/Dms` (extraction de texte des PDF/images, recherche plein texte).
2. **Télématique flotte** dans `Modules/Fleet` (ingestion de positions GPS, compteur kilométrique, webhook).

Tout est **additif** : aucune table, route ou vue existante n'est renommée ou supprimée.

---

## 1. OCR documentaire (Modules/Dms)

### 1.1 Fonctionnement

| Élément | Rôle |
| --- | --- |
| `Modules/Dms/Services/Ocr/OcrDriver.php` | Interface commune (`name`, `isAvailable`, `supports`, `extract`). |
| `Modules/Dms/Services/Ocr/TesseractDriver.php` | Implémentation Tesseract (images + PDF via poppler). |
| `Modules/Dms/Services/Ocr/NullDriver.php` | OCR désactivé proprement (aucun binaire requis). |
| `Modules/Dms/Services/OcrService.php` | Résolution du driver, extraction, persistance du statut. |
| `Modules/Dms/Console/ProcessDocumentOcr.php` | Commande `dms:ocr`. |

Colonnes ajoutées à `dms_documents` par migration additive (vérifiées avec `Schema::hasColumn`) :

- `ocr_text` (`longText`, nullable) : texte extrait.
- `ocr_status` (`string(20)`, indexé) : `pending`, `done`, `failed` ou `unsupported`.

À l'upload (PDF/image), l'OCR est tenté ; **il ne bloque jamais l'upload**. En cas d'absence du moteur,
le document est simplement marqué `unsupported` avec `ocr_text` vide. La recherche GED (`q`) inclut
désormais `ocr_text` en plus du titre, de la description et du nom de fichier.

### 1.2 Installation de Tesseract

**Windows** (exemple avec l'installeur UB Mannheim) :

1. Télécharger et installer Tesseract : <https://github.com/UB-Mannheim/tesseract/wiki>
2. Installer les données de langue **Français** et **Anglais** (`fra.traineddata`, `eng.traineddata`).
3. Ajouter le dossier d'installation à `PATH`, ou renseigner le chemin complet dans la configuration
   (`tesseract_binary`).

```powershell
# Vérification
tesseract --version
tesseract --list-langs
```

**Linux (Debian/Ubuntu)** :

```bash
sudo apt install tesseract-ocr tesseract-ocr-fra tesseract-ocr-eng poppler-utils
```

`poppler-utils` fournit `pdftotext` et `pdftoppm`, nécessaires pour les PDF.

### 1.3 Configuration

Bloc `ocr` de `Modules/Dms/Config/config.php` :

```php
'ocr' => [
    'enabled' => true,
    'driver' => 'auto',          // auto | tesseract | null
    'tesseract_binary' => 'tesseract',
    'pdftotext_binary' => 'pdftotext',
    'pdftoppm_binary' => 'pdftoppm',
    'languages' => ['fra', 'eng'],
    'max_pdf_pages' => 10,        // pages OCRisées pour un PDF scanné
    'timeout_seconds' => 120,
    'max_size_kb' => 20480,
    'sync_on_upload' => true,     // false = marquer « pending » et traiter en différé
],
```

Modes du driver :

- `auto` (défaut) : Tesseract si le binaire est présent, sinon OCR désactivé (`NullDriver`).
- `tesseract` : impose Tesseract ; si le binaire manque, l'erreur est explicite dans les logs.
- `null` : OCR désactivé.

### 1.4 Commande

```bash
# Traiter les documents en attente / en échec (max 50 par défaut)
php artisan dms:ocr

# Traiter un document précis (id ou UUID)
php artisan dms:ocr 42
php artisan dms:ocr 4f0c1d0e-7d8a-4a4f-9d24-9bb4a4c1e2f1

# Forcer une nouvelle extraction (même si déjà OCRisé)
php artisan dms:ocr 42 --force

# Augmenter la limite du lot
php artisan dms:ocr --limit=200
```

Statuts possibles : `done` (texte extrait, éventuellement vide), `failed` (erreur d'exécution,
détail dans les logs), `unsupported` (type non géré, moteur absent, fichier trop gros), `pending`
(en attente si `sync_on_upload` est désactivé).

### 1.5 Limites OCR

- Tesseract n'est **pas embarqué** dans l'application : il doit être installé sur le serveur.
- Les PDF scannés nécessitent poppler (`pdftoppm`) ; seules les `max_pdf_pages` premières pages sont traitées.
- Le stockage doit être local (le driver a besoin d'un chemin de fichier) ; un disque objet (S3)
  donnera un statut `failed` explicite.
- L'OCR est synchrone à l'upload par défaut : pour de gros volumes, passer `sync_on_upload` à `false`
  et planifier `dms:ocr` (cron).
- La qualité dépend de la résolution du scan et des langues installées.

---

## 2. Télématique flotte (Modules/Fleet)

### 2.1 Table et service

Table additive `fleet_telematics_positions` :

| Colonne | Type | Notes |
| --- | --- | --- |
| `vehicle_id` | FK `fleet_vehicles` | suppression en cascade |
| `recorded_at` | datetime | horodatage de la position |
| `latitude` / `longitude` | decimal | WGS-84 |
| `speed_kmh` | decimal nullable | vitesse instantanée |
| `odometer_km` | decimal nullable | compteur du boîtier |
| `ignition` | boolean nullable | contact allumé/éteint |
| `source` | string(30) | `csv`, `api`, fournisseur… |
| `raw_payload` | JSON nullable | charge utile d'origine |

Contrainte **unique `(vehicle_id, recorded_at)`** : un rejeu de CSV ou un retry de webhook ne crée
jamais de doublon.

`Modules/Fleet/Services/TelematicsService.php` :

- `ingest(array $positions, string $source)` : ingestion d'un lot, ligne invalide ignorée sans bloquer le lot.
- `ingestCsv(string $path, string $source = 'csv')` : lecture CSV (délimiteur `,` ou `;` détecté).
- `latestPerVehicle()` : dernière position par véhicule.
- Mise à jour du compteur véhicule **uniquement si `odometer_km` est supérieur** au relevé courant.
- Détection des positions suspectes : `speed_kmh > fleet.telematics.speed_threshold_kmh`, journalisée
  en `warning` (`fleet.telematics.suspicious_speed`). Chaque import est journalisé (`fleet.telematics.import`).

### 2.2 Format CSV

En-têtes normalisés (insensible à la casse, espaces/tirets → `_`, alias français acceptés) :

| Colonne | Alias acceptés | Obligatoire |
| --- | --- | --- |
| `vehicle_id` | | oui* |
| `plate_number` | `immatriculation`, `plaque`, `matricule` | oui* |
| `code` | | oui* |
| `recorded_at` | `date`, `datetime`, `horodatage`, `timestamp` | oui |
| `latitude` | `lat` | oui |
| `longitude` | `lng`, `lon` | oui |
| `speed_kmh` | `speed`, `vitesse` | non |
| `odometer_km` | `odometer`, `compteur` | non |
| `ignition` | `contact` | non |

\* un seul identifiant véhicule suffit : `vehicle_id`, `plate_number` ou `code`.

Exemple :

```csv
vehicle_id;recorded_at;latitude;longitude;speed_kmh;odometer_km;ignition
12;2026-12-09 08:15:00;14.6928;-17.4467;42.5;125430.5;1
12;2026-12-09 08:16:00;14.6941;-17.4452;180.0;125432.1;1
```

Les décimaux peuvent utiliser la virgule (`42,5`). Les dates sont interprétées dans le fuseau de
l'application.

Import :

```bash
php artisan fleet:telematics-import storage/app/telematics.csv
php artisan fleet:telematics-import storage/app/telematics.csv --source=TrackerX
```

### 2.3 Webhook API

```
POST /api/fleet/telematics/webhook
Content-Type: application/json
X-Telematics-Secret: <secret>
```

Le secret se configure via `FLEET_TELEMATICS_SECRET` (`.env`) ou `fleet.telematics.webhook_secret`
dans `Modules/Fleet/Config/config.php`. **Secret vide = webhook désactivé (HTTP 503).**

```json
{
  "positions": [
    {
      "vehicle_id": 12,
      "recorded_at": "2026-12-09 08:15:00",
      "latitude": 14.6928,
      "longitude": -17.4467,
      "speed_kmh": 42.5,
      "odometer_km": 125430.5,
      "ignition": true
    }
  ]
}
```

Réponse :

```json
{
  "ok": true,
  "stats": {
    "received": 1, "created": 1, "duplicates": 0, "suspicious": 0,
    "odometer_updates": 1, "skipped": 0, "errors": []
  }
}
```

Codes HTTP : `200` traité, `401` secret invalide, `422` payload invalide, `503` webhook non configuré.
Le point d'entrée accepte de 1 à 1000 positions par appel.

### 2.4 Page de suivi

`Flotte → Télématique` (`GET /fleet/telematics`, permission `fleet-vehicle-view`) affiche :

- la dernière position par véhicule (coordonnées, vitesse, compteur, contact, source) ;
- les 50 dernières positions reçues ;
- les compteurs (positions totales, véhicules suivis, véhicules sans position) ;
- les vitesses au-delà du seuil en rouge.

### 2.5 Configuration

```php
'telematics' => [
    'speed_threshold_kmh' => 140,
    'webhook_secret' => env('FLEET_TELEMATICS_SECRET', ''),
],
```

### 2.6 Limites télématique

- Pas de carte interactive ni de tracé d'itinéraire (positions en tableau).
- Le compteur véhicule est mis à jour directement ; aucun relevé `fleet_odometer_logs` n'est créé pour
  éviter le bruit (l'audit passe par les logs applicatifs).
- Pas de géofencing ni d'alerte temps réel : la détection se limite au seuil de vitesse journalisé.
- Le webhook ne gère pas de signature HMAC : secret statique comparé en temps constant (`hash_equals`).
- En mode SaaS multi-tenant, le webhook API n'initialise le tenant que si le middleware de tenancy
  s'applique (même logique que les routes web du module).

---

## 3. Tests

```bash
# Base de test dédiée (tests/phpunit.xml), à migrer une fois :
#   php artisan migrate --env=testing

php vendor/bin/phpunit -c tests/phpunit.xml tests/Unit/BrsaModules/Dms/OcrDriversTest.php
php vendor/bin/phpunit -c tests/phpunit.xml tests/Unit/BrsaModules/Fleet/TelematicsServiceTest.php
```

Couverture : contrats des drivers OCR (Null/Tesseract indisponible, types supportés), ingestion CSV,
déduplication `(vehicle_id, recorded_at)`, mise à jour du compteur sans régression, détection de vitesse
suspecte, ligne invalide ignorée, webhook (secret invalide / ingestion).
