# BRSA Business Suite — Installation locale (Windows)

## Prérequis utilisés

| Composant | Version | Emplacement |
|---|---|---|
| PHP | 8.3.37 (pdo_mysql, gd, zip, intl, mbstring, curl, bcmath) | `C:\BRSA_BM\.tools\php83\php.exe` |
| MariaDB | 11.4.14 | `C:\BRSA_BM\.tools\mariadb-11.4.14-winx64` |
| Composer | 2.11.3 | `C:\BRSA_BM\.tools\composer.phar` |
| Application | Laravel 13.44.1 / SalePro 6.3.3 | `C:\BRSA_BM\BRSA Business Suite\brsa.dev` |

## Démarrage

Double-cliquer sur `start-brsa.cmd` (racine du projet) ou :

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File "C:\BRSA_BM\BRSA Business Suite\start-brsa.ps1"
```

- MariaDB : port **3306** (données dans `C:\BRSA_BM\.tools\db-data`)
- Application : <http://127.0.0.1:8000>
- Journal serveur : `C:\BRSA_BM\.tools\logs\serve.out.log`

## Arrêt

Double-cliquer sur `stop-brsa.cmd` (arrêt propre de MariaDB via `mysqladmin shutdown`).

## Accès base de données

| Paramètre | Valeur |
|---|---|
| Base | `brsa_suite` |
| Utilisateur applicatif | `brsa` / `brsa` |
| Root (administration locale) | `root` / `root` |

## Commandes utiles

```powershell
$php = "C:\BRSA_BM\.tools\php83\php.exe"
Set-Location "C:\BRSA_BM\BRSA Business Suite\brsa.dev"

& $php artisan migrate --force        # migrations
& $php artisan db:seed --force        # données de base
& $php artisan cache:clear            # vide le cache (dont gen_setting)
& $php artisan config:clear
& $php artisan route:clear
& $php artisan storage:link
```

## Sauvegarde / restauration

```powershell
$mysql = "C:\BRSA_BM\.tools\mariadb-11.4.14-winx64\bin\mysqldump.exe"
& $mysql -u brsa -pbrsa brsa_suite > "C:\BRSA_BM\backups\brsa_suite-$(Get-Date -f yyyyMMdd-HHmm).sql"
```

Restauration :

```powershell
$mysql = "C:\BRSA_BM\.tools\mariadb-11.4.14-winx64\bin\mysql.exe"
Get-Content "chemin\sauvegarde.sql" | & $mysql -u brsa -pbrsa brsa_suite
```

> Les identifiants ci-dessus sont réservés au poste de développement local.
> La production utilisera des secrets dédiés (voir politique de sécurité).
