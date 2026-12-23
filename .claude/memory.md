# 🧠 MÉMOIRE PERSISTANTE - SCHOOL SAAS

## 📊 ÉTAT GLOBAL DU PROJET (13/06/2026)

### school-saas 🟢 EN COURS - STAGE 4 À VENIR
- **Status**: Stage 1+2+3 terminés — Enrollment API + Tests 36/36 ✅
- **Stack**: Laravel 12 + Vue 3 SPA (séparé) + Tailwind CSS
- **PHP**: 8.2.29 via WAMP64
- **Location**: `C:\wamp64\www\school-saas`
- **URL locale**: `http://localhost/school-saas/public`
- **DB**: MySQL (school_saas) — ✅ Migrations: users, schools, academic_years, students, enrollments
- **Git**: master branch, 3 commits (init → Stage 2 → Stage 3 → Stage 3 tests)

---

## 🏗️ ARCHITECTURE CORE

### Pattern: Modular Monolith (inspiré Iberis/biro-web)
- Package: `artem-schander/l5-modular ^2.1`
- Auth: `tymon/jwt-auth ^2.3`
- Chaque module est auto-découvert depuis `app/Modules/`

### Modules Phase 1 (Spec §4.1)
| Module | Responsabilité | Status |
|--------|---------------|--------|
| Common | Auth, JWT, Tenancy, Settings | 🟢 Opérationnel |
| School | Profil école, année académique, staff | 🟢 Opérationnel |
| Enrollment | Inscription élèves, documents, classes | 🟢 CRUD complet |
| Finance | Frais, paiements, impayés, PDF reçus | 🟢 Opérationnel |
| Academic | Classes & sections, emploi du temps, salles | 🟡 Stage 9–11 |
| Attendance | Présences, absences, justificatifs, alertes | 🟡 Stage 12 |
| Grades | Examens, notes, bulletins PDF, signatures | 🟡 Stage 13 |
| Library | Catalogue, emprunts, retours, réservations | 🟡 Stage 14 |
| Communication | Messagerie, annonces, WhatsApp, SMS, agenda | 🟡 Stage 15–16 |
| Course (LMS) | Cours vidéo, upload chunked | 🔵 Phase 2 — hors périmètre Phase 1 |

### Rôles Utilisateurs (6 rôles — Spec §7.3)
| Rôle | Accès |
|------|-------|
| **Director** | Tout — gestion complète de l'école |
| **Teacher** | Classes, notes, présences de ses élèves |
| **Cashier** | Paiements, reçus, rapports financiers |
| **Secretary** | Élèves, inscriptions, paiements (lecture) |
| **Parent** | Lecture seule — notes, absences, frais de son enfant |
| **Student** | Lecture seule — son propre bulletin et emploi du temps |

### Structure Interne de Chaque Module
```
ModuleName/
├── Http/Controllers/     ← API endpoints JSON (pour Vue SPA)
├── Models/               ← Eloquent models
├── Services/             ← Business logic
├── routes/
│   ├── api.php           ← Routes API consommées par Vue
│   └── web.php           ← Routes web (backoffice)
└── resources/
    ├── lang/ar/          ← Traductions arabe
    ├── lang/fr/          ← Traductions français
    ├── lang/en/          ← Traductions anglais
    └── views/            ← Blade views (emails, PDF)
```

---

## 🤝 MÉTHODOLOGIE DE TRAVAIL

### Règle Absolue — Build Incrémental avec Sign-off
- **Ne jamais avancer sans confirmation** à chaque étape
- Construire en **stages visibles** — montrer quelque chose de réel avant de passer au suivant
- **Tester chaque stage** avant d'avancer — rien ne bouge si quelque chose est cassé
- **Surfacer les problèmes immédiatement** avec options — ne jamais choisir silencieusement
- À chaque décision importante: **présenter les options**, attendre le choix de l'utilisateur
- Expliquer le **pourquoi** de chaque décision en langage simple

---

## 🎯 CONTEXTE BUSINESS

### Marché Cible
- **Pays**: Tunisie
- **Clients**: Écoles privées 120–300 élèves, owner-operated
- **Décideur**: Directeur-propriétaire (décision seul, pas de comité)
- **Douleur principale**: Inscriptions papier, suivi paiements manuel, communication parents par WhatsApp

### Modèle de Prix
| Tier | Élèves | Prix/mois |
|------|--------|-----------|
| Starter | 1–120 | 180 TND |
| Growth | 121–350 | 350 TND |
| Scale | 351–700 | 580 TND |

### MVP — 3 Features Core Seulement
1. Inscription en ligne (Enrollment)
2. Suivi des frais + paiements (Finance)
3. Portail parents — notes + absences (Grades + Attendance)

### Concurrents Directs (Tunisie)
| Concurrent | Faiblesses à exploiter |
|------------|----------------------|
| **Acurschool** | Interface vieille, desktop-heavy, pas de WhatsApp, pas mobile |
| **EduSolution.tn** | Complexe à onboarder, pas adapté petites écoles, pas d'app parent |

**Notre avantage**: Mobile-first, WhatsApp natif, onboarding < 1 jour, arabe prioritaire, prix transparent.

### Stratégie Commerciale Clé
- **Facturation annuelle obligatoire** — discount 17%, contrat signé avant juin (évite churn estival)
- **Churn d'été**: Juillet-Août = zone danger. Les écoles annulent en été. Verrouiller les contrats en avril.
- **Pilot Program**: 3 écoles max, 90 jours gratuits, en échange de: feedback hebdo + témoignage + 2 introductions
- **GTM priorité**: Visites physiques fin août/septembre (moment de douleur max), puis Facebook ads ciblés directeurs
- **Vue SPA location**: Non encore décidée — à définir avant Stage 5

---

## 🔧 ENVIRONNEMENT DE DÉVELOPPEMENT

### ⚠️ RÈGLE CRITIQUE — Toujours utiliser WAMP PHP via cmd.exe
**Pourquoi**: WSL a PHP 8.1 mais il lui manque les extensions critiques (pdo_mysql, mbstring, zip, curl).
Utiliser `php artisan` directement dans WSL = erreurs silencieuses ou crash.
**Toujours** passer par `cmd.exe` pour appeler WAMP PHP 8.2.

### Commandes PHP/Artisan
```bash
# Artisan — toujours via WAMP PHP 8.2
cmd.exe /c "cd C:\wamp64\www\school-saas && C:\wamp64\bin\php\php8.2.29\php.exe artisan [commande]"

# Composer — toujours via WAMP PHP 8.2
cmd.exe /c "cd C:\wamp64\www\school-saas && C:\wamp64\bin\php\php8.2.29\php.exe C:\composer\composer.phar [commande]"
```

### Projet de Référence Architecture
- **Iberis** → `C:\wamp64\www\iberis\biro-web`
- Même pattern modulaire (l5-modular), même JWT, même structure Controllers/Services/Models
- Consulter en cas de doute sur un pattern

### Variables .env Clés
```
APP_URL=http://localhost/school-saas/public
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=school_saas   ← à créer dans phpMyAdmin (utf8mb4_unicode_ci)
DB_USERNAME=root
DB_PASSWORD=
JWT_SECRET=[généré]
```

---

## 🔄 HISTORIQUE SESSIONS

### Session 13/06/2026 - Architecture Initiale + Common Module
**Objectifs**: Scaffolding + DB + Auth JWT fonctionnelle

**Stage 1 — Résultats**:
- ✅ Laravel 12 + l5-modular + jwt-auth installés
- ✅ 8 modules créés avec structure complète (Controllers/Models/Services/routes/lang)
- ✅ .env configuré pour MySQL, SESSION/QUEUE/CACHE → file/sync/file

**Stage 2 — Résultats**:
- ✅ DB `school_saas` créée (MySQL 8.4.7, port 3306)
- ✅ Fix `Schema::defaultStringLength(191)` pour MySQL utf8mb4
- ✅ `schools` table + `users` table étendue (school_id, role, softDeletes)
- ✅ User model implémente JWTSubject — token contient school_id + role
- ✅ School model créé dans `app/Modules/School/Models/School.php`
- ✅ SchoolTenantMiddleware — isolation automatique par école
- ✅ AuthController — login/me/logout/refresh opérationnels
- ✅ Test live: JWT retourné avec `school_id:1, role:"director"`

**Bugs résolus en session**:
- MySQL key length trop long → `defaultStringLength(191)`
- `plan` ENUM ne contient pas 'trial' (c'est le `status`) → corrigé dans seeder
- `school_id` manquant après migration partielle → `migrate:fresh --seed`
- Routes l5-modular sans préfixe `/api/` → URL correcte `/v1/auth/login`
- cmd.exe echo crée JSON invalide → écriture fichiers depuis WSL
- WSL curl ne peut pas atteindre localhost Windows → PowerShell scripts

**Session 13/06/2026 (suite) — Stage 3 + Tests**:
- ✅ Module Enrollment complet: academic_years, students, enrollments tables
- ✅ 14 endpoints API opérationnels, testés live avec PowerShell
- ✅ SchoolTenantMiddleware alias `school.tenant` enregistré dans bootstrap/app.php
- ✅ 5 Factories (School, User étendu, AcademicYear, Student, Enrollment)
- ✅ 36 tests PHPUnit — 97 assertions — 100% VERT
- ✅ Fix critique découvert: APP_URL subdirectory cause 404 en tests (résolu via phpunit.xml)
- ✅ Fix: Enrollment.status null après create (résolu via $attributes default sur le modèle)
- ✅ 2 commits: `a24bcf5` (feat enrollment), `8801f77` (test enrollment)

**Prochaine étape**: Stage 4 — Finance Module

---

## 🚀 PROCHAINES PRIORITÉS (Spec §4.1/§5)

### Stages complétés ✅
1-4: Backend (Auth, School, Enrollment, Finance) | 5-6: Frontend SPA + Staff | 7: PDF | 8: Rôles cashier/secretary

### Roadmap Phase 1 — à venir
- [ ] **Stage 9**: Classes & Sections (Academic module)
- [ ] **Stage 10**: Personnel complet (profils, contrats, congés, planning heures)
- [ ] **Stage 11**: Emploi du Temps (drag-and-drop, conflits, PDF/iCal)
- [ ] **Stage 12**: Absences & Présences (appel électronique, alertes WhatsApp, justificatifs)
- [ ] **Stage 13**: Notes & Bulletins (saisie, moyennes pondérées, bulletins PDF)
- [ ] **Stage 14**: Bibliothèque (catalogue, emprunts, alertes retard)
- [ ] **Stage 15**: Portail Parents & Élèves (lecture seule, multi-enfants, messagerie)
- [ ] **Stage 16**: Communication (messagerie interne, annonces, SMS/WhatsApp groupés)
- [ ] **Stage 17**: Dashboards & Rapports avancés (KPIs, exports, audit trail)

### Phase 2 (après validation Phase 1)
- Application mobile native iOS/Android
- Module Course / LMS (vidéo upload — architecture déjà dans patterns.md)
- Intégrations paiement en ligne (Flouci / Konnect)

### ⚠️ OUT OF SCOPE Phase 1 (Spec §4.2)
Paie personnel | Comptabilité générale | LMS/e-learning | Mobile natif

## 🎬 MODULE COURSE — ARCHITECTURE VALIDÉE (13/06/2026)

### Tables (6)
`courses`, `lessons`, `videos`, `video_upload_sessions`, `course_enrollments`, `lesson_progress`

### Flow Upload
1. `POST /v1/videos/upload/initiate` → session UUID + chunk_size (5MB)
2. `PATCH /v1/videos/upload/{uuid}/chunk` × N → chunks 5MB séquentiels
3. `HEAD /v1/videos/upload/{uuid}/offset` → resume si coupure réseau
4. `POST /v1/videos/upload/{uuid}/complete` → fusionne chunks, dispatch `ProcessVideoJob`
5. `GET /v1/videos/{id}` → polling status (processing→ready)
6. `GET /v1/videos/{id}/stream` → Range requests pour lecteur HTML5

### Driver Pattern
- `VIDEO_DRIVER=local` → dev: fichier brut, status ready immédiatement
- `VIDEO_DRIVER=bunny` → prod: Bunny Stream API, CDN HLS URL

### Sécurité
- Session ID = UUID (non-guessable)
- MIME check + quota école (50GB défaut) à l'initiation
- Streaming = enrollment check (403 si non inscrit)
- Session expire après 24h
