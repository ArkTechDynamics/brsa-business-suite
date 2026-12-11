# BRSA Business Suite — OCR documentaire et télématique flotte

> Documentation technique des modules GED (`Modules/Dms`) et Flotte (`Modules/Fleet`).
> Livrée le 10/12/2026.

## 1. OCR documentaire (GED)

### Objectif
Extraire le texte des documents déposés dans la GED (PDF/images) pour permettre la
recherche plein texte, sans jamais bloquer un upload si l'OCR n'est pas disponible.

### Architecture
- `Modules/Dms/Services/OcrService.php` : orchestrateur.
- `Modules/Dms/Services/Ocr/OcrDriver.php` : contrat du driver.
- `Modules/Dms/Services/Ocr/TesseractDriver.php` : OCR local via le binaire `tesseract`.
- `Modules/Dms/Services/Ocr/NullDriver.php` : OCR désactivé proprement.
- `Modules/Dms/Services/Ocr/OcrResult.php`, `OcrException.php`, `OcrUnavailableException.php`.

Le driver est résolu depuis la configuration `dms.ocr` :
- `auto` (défaut) : Tesseract si le binaire est présent, sinon désactivé ;
- `tesseract` : impose Tesseract (erreur claire s'il manque) ;
- `null` : OCR désactivé.

`OcrService::process()` ne lève jamais d'exception : le statut est enregistré dans
`dms_documents.ocr_status` (`pending`, `done`, `failed`, `unsupported`).

### Base de données
Migration additive `Modules/Dms/Database/Migrations/2026_12_09_100001_add_ocr_columns_to_dms_documents.php` :
- `dms_documents.ocr_text` (longText, nullable) ;
- `dms_documents.ocr_status` (string(20), défaut `pending`, indexé).

La migration vérifie chaque colonne avec `Schema::hasColumn`, elle est donc rejouable.

### Installation de Tesseract (optionnel)
1. Installer Tesseract OCR (Windows : `tesseract.exe`, Linux : `apt install tesseract-ocr tesseract-ocr-fra`).
2. Vérifier `tesseract --version` dans le PATH du serveur web.
3. Sans Tesseract, l'OCR est simplement marqué indisponible ; la GED fonctionne normalement.

### Commandes
```bash
php artisan dms:ocr              # traite les documents en attente ou en échec
php artisan dms:ocr 42           # traite le document #42 (id ou UUID)
php artisan dms:ocr 42 --force   # force une nouvelle extraction
php artisan dms:ocr --limit=100  # limite le lot
```

### Recherche
La recherche documentaire de la GED inclut désormais `ocr_text` en plus du titre et de
la description.

### Limites
- OCR des PDF scannés uniquement si le driver sait convertir le PDF en image (Tesseract
  traite les images ; pour les PDF, prévoir Ghostscript en phase 2).
- Langue française à installer séparément (`fra`) pour de meilleurs résultats.
- Pas d'OCR asynchrone par file : la commande peut être planifiée par cron.

---

## 2. Télématique flotte

### Objectif
Ingérer les positions GPS et les kilométrages des véhicules depuis un CSV ou un webhook,
mettre à jour les compteurs, détecter les vitesses anormales.

### Base de données
Migration additive `Modules/Fleet/Database/Migrations/2026_12_09_000001_create_fleet_telematics_positions.php` :

| Colonne | Type | Détail |
|---|---|---|
| `vehicle_id` | bigint | véhicule |
| `recorded_at` | datetime | horodatage de la position |
| `latitude`, `longitude` | decimal | coordonnées |
| `speed_kmh` | decimal(6,2) | vitesse |
| `odometer_km` | decimal(12,1) | compteur |
| `ignition` | boolean | contact |
| `source` | string(30) | `csv`, `api`, fournisseur |
| `raw_payload` | json | charge d'origine |

### Import CSV
```bash
php artisan fleet:telematics-import "C:\chemin\positions.csv" --source=csv
```
- Séparateur détecté automatiquement (`,` ou `;`).
- En-têtes normalisés ; alias acceptés : `lat` → `latitude`, `speed`/`vitesse` → `speed_kmh`,
  et les variantes françaises documentées dans `TelematicsService::HEADER_ALIASES`.
- Colonnes minimales : `vehicle_id` (ou immatriculation/code véhicule résolu), `recorded_at`,
  `latitude`, `longitude`. Colonnes optionnelles : `speed_kmh`, `odometer_km`, `ignition`.
- Déduplication sur `(vehicle_id, recorded_at)` : un rejeu ne crée pas de doublon.
- Le compteur du véhicule n'est mis à jour que si `odometer_km` est supérieur au compteur actuel.
- Les vitesses supérieures au seuil (`fleet.telematics.speed_threshold_kmh`, 140 km/h par défaut)
  sont journalisées comme suspectes.

### Webhook
- Endpoint : `POST /api/fleet/telematics/webhook` (JSON).
- Authentification : en-tête `X-Telematics-Secret` égal à `FLEET_TELEMATICS_SECRET` (`.env`).
- Si le secret est vide, le webhook est désactivé (403).
- Accepte un objet position ou un tableau de positions, avec les mêmes alias de champs.

### Page de suivi
- `GET /fleet/telematics` : dernières positions par véhicule (permission `fleet-vehicle-view`).

### Tests
`tests/Unit/BrsaModules/Fleet/TelematicsServiceTest.php` et
`tests/Unit/BrsaModules/Dms/OcrDriversTest.php` couvrent l'ingestion, la déduplication,
la mise à jour du compteur, la détection des vitesses suspectes et les drivers OCR.

Exécution :
```bash
php vendor/bin/phpunit -c tests/phpunit.xml tests/Unit/BrsaModules/Dms tests/Unit/BrsaModules/Fleet
```
Résultat constaté : **OK (18 tests, 301 assertions)**.

### Limites / phase 2
- Pas de protocole fournisseur propriétaire (Wialon, Traccar…) : passer par CSV ou webhook générique.
- Pas de géofencing ni d'alerte en temps réel (à brancher sur les notifications).
- La consommation carburant télématique pourra alimenter les entrées `fleet_fuel_logs`.
