# BRSA Business Suite — Organisation de l'équipe de réalisation

> Document vivant. Il décrit les fonctions, les responsabilités et les livrables attendus de chaque rôle.
> Les rôles sont des **fonctions**, pas des personnes : dans cette session, plusieurs fonctions sont
> regroupées dans un même agent ou exécutées en parallèle par des sous-agents spécialisés.

## 1. Principe d'orchestration

- **Un seul chef d'orchestre** (Agent CTO / Orchestrateur) découpe, attribue, contrôle et intègre.
- **Parallélisation** : les chantiers indépendants (audit, cartographie, spécifications, documentation)
  partent simultanément ; les chantiers qui touchent les mêmes fichiers sont sérialisés.
- **Anti-conflit** : un fichier ou un module n'a qu'un seul propriétaire à la fois ; les livrables
  intermédiaires vont dans des documents séparés avant intégration.
- **Definition of done** commune : code + test (ou vérification) + documentation + revue.

## 2. Rôles couverts

### 2.1 Pilotage et architecture

| Rôle | Responsabilités | Livrables |
|---|---|---|
| **Agent CTO / Orchestrateur** | Supervision générale, architecture globale, répartition des tâches, gestion des dépendances, arbitrages techniques, intégration des livrables | Plan de chantiers, journal des décisions, revue d'intégration |
| **Architecte logiciel** | Architecture applicative, architecture SaaS multi-tenant, organisation des services, modélisation des données, interopérabilité entre modules | Schémas d'architecture, modèles de données, contrats d'interface |
| **Spécialiste ERP / Open Source** | Évaluation et intégration des composants ERP existants, réutilisation des fonctionnalités fiables, extensions spécifiques BRSA, vérification des licences et conditions de distribution SaaS | Rapport de cartographie ERP, décisions build-vs-reuse, revue de licences |

### 2.2 Développement

| Rôle | Responsabilités | Livrables |
|---|---|---|
| **Développeurs backend Python** | API, logique métier, services applicatifs, authentification, gestion des données, comptabilité, automatisations, intégrations | Code, migrations, tests, documentation API |
| **Développeurs frontend JavaScript** | Interfaces professionnelles, tableaux de bord, formulaires, navigation, expérience utilisateur, portails clients, interface d'administration | Vues Blade/JS, composants UI, design system |
| **Ingénieurs base de données** | Modélisation, migrations, optimisation, intégrité référentielle, isolation des données par entreprise | Schémas, migrations, plans d'indexation, contrôles d'intégrité |

> Note : la base actuelle est Laravel/PHP ; les rôles « Python » et « JavaScript » couvrent respectivement
> les services backend et frontend. Les modules custom peuvent être écrits en PHP (convention du socle),
> et des microservices Python/JS peuvent être ajoutés si un besoin le justifie (ex. IA, intégrations).

### 2.3 Expertise métier

| Rôle | Responsabilités | Livrables |
|---|---|---|
| **Experts métiers** | Comptabilité SYSCOHADA, immobilier, BTP et chantiers, transit et douane, transport/logistique, flotte, RH, achats et approvisionnements | Spécifications fonctionnelles, règles de gestion, jeux de données de référence, recette métier |

### 2.4 Design et sécurité

| Rôle | Responsabilités | Livrables |
|---|---|---|
| **Experts UI/UX et design** | Identité visuelle, ergonomie, design system, responsive design, cohérence des interfaces | Charte, maquettes, composants réutilisables |
| **Experts cybersécurité** | Sécurisation des accès, isolation des tenants, protection des API, gestion des permissions, audit des vulnérabilités, sécurisation des documents et sauvegardes | Audit de sécurité priorisé, tests d'intrusion, durcissement des configurations |

### 2.5 Qualité et exploitation

| Rôle | Responsabilités | Livrables |
|---|---|---|
| **Ingénieurs QA / Test** | Tests unitaires, d'intégration, fonctionnels, de non-régression, de charge, de sécurité, validation des workflows métier | Plans de test, rapports d'exécution, anomalies tracées |
| **Ingénieurs DevOps / Cloud** | Docker, serveurs, CI/CD, déploiement, sauvegardes, monitoring, restauration, gestion des environnements | Pipelines, images, scripts d'exploitation, procédures de reprise |
| **Agents documentation et intégration** | Documentation technique, utilisateur et API, guides d'installation et d'administration, vérification de la cohérence finale | Docs versionnées, guides, changelog |

## 3. Règles de collaboration

1. **Propriété exclusive** : un rôle modifie seul ses fichiers ; les autres consomment son livrable.
2. **Contrats d'interface** : toute interopérabilité passe par un contrat documenté (route, événement, table).
3. **Pas de doublon** : avant de développer, on cherche l'existant réutilisable (ERP / Open Source).
4. **Sécurité par défaut** : permissions minimales, validation des entrées, isolation des données.
5. **Métier avant code** : les experts métiers valident les règles (TVA 18 %, SYSCOHADA, statuts de dossier).
6. **Recette obligatoire** : aucun module n'est « terminé » sans test et validation métier.

## 4. Instanciation dans cette session (08/12/2026)

| Chantier | Fonctions mobilisées | Statut |
|---|---|---|
| Identité visuelle et logo officiel | UI/UX, frontend | ✅ Logo officiel installé (SVG source, PNG, emblème, favicons) |
| Localisation Sénégal + comptabilité | Experts métiers, backend, DB | ✅ XOF/FCFA, TVA 18 %, Africa/Dakar, français, SYSCOHADA activé |
| Rôles et utilisateurs BRSA | Experts métiers, sécurité, backend | ✅ 6 rôles métier + comptes de démonstration |
| Données de démonstration | Experts métiers, QA | ✅ Clients, services, dossiers, devis, dépenses, actifs, 14 ventes comptabilisées |
| Audit de sécurité | Cybersécurité, QA | 🔄 Sous-agent en cours → `docs/03-AUDIT-SECURITE.md` |
| Cartographie ERP / licences | Spécialiste ERP, Architecte | 🔄 Sous-agent en cours |
| Spécifications Transit, Immobilier, BTP, Flotte, GED, Helpdesk, CRM | Experts métiers, Architecte | 🔄 Sous-agent en cours → `docs/06-SPECIFICATIONS-METIER.md` |
| Multi-tenant SaaS, modules custom, tests, CI/CD | Architecte, backend, DB, QA, DevOps | ⏳ Prochains chantiers |

> Les rôles sont regroupés lorsque l'effectif disponible est limité, conformément à la consigne.
> Chaque sous-agent produit un livrable vérifiable et ne touche pas aux fichiers d'un autre chantier.
