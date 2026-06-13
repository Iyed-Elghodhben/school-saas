# ✅ TÂCHES ACTIVES - SCHOOL SAAS

## 🟢 Complété

### Stage 1 — Skeleton Architecture (13/06/2026)
- [x] Laravel 12 installé via WAMP PHP 8.2.29
- [x] `artem-schander/l5-modular ^2.1` installé
- [x] `tymon/jwt-auth ^2.3` installé + JWT secret généré
- [x] 8 modules créés: Common, School, Enrollment, Academic, Finance, Attendance, Grades, Communication
- [x] Structure interne: Controllers, Models, Services, routes, lang (ar/fr/en)
- [x] .env configuré: MySQL + APP_URL correcte
- [x] `php artisan about` — boot propre confirmé
- [x] Dossier `.claude` créé avec memory, patterns, decisions, active-tasks

### Stage 2 — Database + Common Module (13/06/2026)
- [x] DB `school_saas` créée via MySQL CLI (WAMP MySQL 8.4.7 port 3306)
- [x] SESSION_DRIVER → `file`, QUEUE_CONNECTION → `sync`, CACHE_STORE → `file`
- [x] Fix MySQL key length — `Schema::defaultStringLength(191)` dans AppServiceProvider
- [x] Migration `schools` table — name, name_ar, slug, plan, status, trial_ends_at, softDeletes
- [x] Migration `users` table — ajout school_id, role (director/teacher/parent/student), status, softDeletes
- [x] `User` model — implémente JWTSubject, getJWTCustomClaims (school_id + role dans token)
- [x] `School` model — SoftDeletes, fillable, isActive() helper
- [x] `SchoolTenantMiddleware` — injecte school_id dans app() container depuis JWT
- [x] `AuthController` — login / me / logout / refresh
- [x] JWT `api` guard configuré dans `config/auth.php`
- [x] Seed test: École "Écôle Privée Test" + director@ecole-test.tn / password123
- [x] **Test live réussi** — JWT retourné avec school_id:1, role:"director"

---

## 🔴 Bloquants Connus

*Aucun bloquant actuel.*

---

## 📋 Backlog (Non Démarré)

### Stage 3 — Enrollment Module (13/06/2026) ✅
- [x] Migration `academic_years` table
- [x] Migration `students` table
- [x] Migration `enrollments` table
- [x] Models: AcademicYear, Student, Enrollment (all with Global Scope tenancy)
- [x] EnrollmentService — listStudents, createStudent, enroll, updateStatus
- [x] Request classes: StoreStudentRequest, UpdateStudentRequest, StoreEnrollmentRequest, StoreAcademicYearRequest
- [x] Controllers: AcademicYearController, StudentController, EnrollmentController
- [x] Routes: 14 endpoints under `v1/` with auth:api + school.tenant middleware
- [x] SchoolTenantMiddleware alias `school.tenant` registered in bootstrap/app.php
- [x] **All tests passed live**: CRUD students, enroll, list, status update, duplicate rejection

### Stage 3 — Tests PHPUnit (13/06/2026) ✅
- [x] 5 Factories créées: SchoolFactory, UserFactory (étendu), AcademicYearFactory, StudentFactory, EnrollmentFactory
- [x] HasFactory + newFactory() sur tous les modèles modules (namespace non-standard)
- [x] phpunit.xml: APP_URL=http://localhost (fix routes subdirectory en tests)
- [x] AcademicYearTest: 8 tests (list, create, current-year logic, validation, tenancy, roles)
- [x] StudentTest: 16 tests (CRUD complet, rôles, recherche, filtre genre, tenancy, soft delete)
- [x] EnrollmentTest: 12 tests (enroll, list relations, status, doublons, tenancy, validation)
- [x] **36 tests — 97 assertions — 3.2s — TOUT VERT** ✅

### Stage 4 — Finance Module
- [ ] Migration `fee_structures` table
- [ ] Migration `payments` table
- [ ] FeeController API
- [ ] PaymentService
- [ ] Logique relance impayés
- [ ] Export Excel paiements (maatwebsite/excel)

### Stage 5 — Frontend Vue 3 SPA
- [ ] Créer projet Vue 3 + Vite + Tailwind
- [ ] Axios config avec interceptors JWT
- [ ] Auth store (Pinia)
- [ ] Layout directeur
- [ ] Pages: Login, Dashboard, Élèves, Paiements

### Stage 6 — Communication Module
- [ ] Twilio SDK installé
- [ ] WhatsApp notification job
- [ ] Queue configuration
- [ ] Alertes absences automatiques
- [ ] Relances paiements automatiques

---

*Dernière mise à jour: 13/06/2026 — Stage 3 + Tests terminés*
