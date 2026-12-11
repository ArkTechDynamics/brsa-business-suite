# Accès locaux BRSA Business Suite

> Généré automatiquement le 08/12/2026.
> Ces identifiants sont des secrets : ne pas partager, ne pas publier, ne pas versionner.
> Remplacez-les avant toute mise en production.

| Compte | Rôle | Mot de passe |
|---|---|---|
| `admin@gmail.com` | Admin plateforme (rôle 1) | `fyYh[RKIe%PbQ;?}N79)` |
| `direction@brsa.sn` | Direction générale (rôle 2) | `qsr>lq}:ZjA.-<gfDZX4` |
| `comptable@brsa.sn` | Comptable (rôle 6) | `PV5)jrqi{Z1R1E3Y0ma~` |
| `commercial@brsa.sn` | Commercial (rôle 7) | `_;*ukkbsug},uu(KV4DK` |
| `operations@brsa.sn` | Opérations & Transit (rôle 8) | `ch8|CpoMtxb#zI4oPP&s` |
| `magasin@brsa.sn` | Magasinier & Achats (rôle 9) | `~3LS?mwInyOI!zw&np|}` |
| `rh@brsa.sn` | Ressources Humaines (rôle 10) | `U/F9M#14~]8|E)LRo\[Z` |
| `client.demo@brsa.sn` | Portail client (rôle 5, lié au client Téranga) | `ClientDemo#2026` |
| `admin@brsa.sn` | Administration centrale (landlord), guard `central` | `tNg0h8{BELIVEaM{G,#j` |
| `direction@brsa.sn` | Tenant `demo` (`brsa_tenant_demo`), administrateur | `<r?-gp0>H,pYkM3F:{m|` |

## Rappels

- L'inscription publique est désactivée (`general_settings.disable_signup = 1`).
- Toutes les sessions existantes ont été révoquées lors du changement de mots de passe.
- Les jetons API (`personal_access_tokens`) doivent être révoqués en cas de doute.
- Ces mots de passe sont locaux à cette installation de développement ; la production exigera
  une politique de rotation et un coffre-fort de secrets.
