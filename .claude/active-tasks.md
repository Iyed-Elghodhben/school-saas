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

### Stage 4 — Finance Module (13/06/2026) ✅
- [x] Migration `fee_structures` table
- [x] Migration `payments` table
- [x] Models: FeeStructure, Payment (tenancy global scope)
- [x] PaymentService — CRUD fee structures, CRUD payments, recordPayment, markOverdue, getStats
- [x] Request classes: StoreFeeStructureRequest, UpdateFeeStructureRequest, StorePaymentRequest, RecordPaymentRequest
- [x] Controllers: FeeStructureController, PaymentController
- [x] Routes: 14 endpoints under v1/ (fee-structures CRUD, payments CRUD + record + overdue + stats + export)
- [x] Lang files: ar/fr/en
- [x] maatwebsite/excel 3.1.69 installé + PaymentsExport class
- [x] Factories: FeeStructureFactory, PaymentFactory (+ paid/overdue states)
- [x] Tests: FeeStructureTest (9 tests) + PaymentTest (14 tests)
- [x] **61 tests totaux — 168 assertions — TOUT VERT** ✅

### Stage 5 — Frontend Vue 3 SPA ✅
- [x] Projet Vue 3 + Vite + Tailwind créé
- [x] Axios + interceptors JWT
- [x] Auth store (Pinia), DirectorLayout
- [x] Pages: Login, Dashboard, Élèves, Paiements, Frais, Rapports, Paramètres

### Stage 6 — Frontend avancé + Staff ✅
- [x] StudentDetailPage (profil, inscriptions, paiements, PDF)
- [x] FeeStructuresPage (edit/delete/bulk)
- [x] ReportsPage (KPIs + chart + breakdown)
- [x] SettingsPage (école, années, staff CRUD, mot de passe)
- [x] Rôles: cashier + secretary (accès restreint, router guard, nav badge)
- [x] Onboarding flow director

### Stage 7 — PDF Receipts ✅
- [x] barryvdh/laravel-dompdf installé
- [x] GET /payments/{id}/receipt → PDF Blade
- [x] Frontend: blob → nouvelle fenêtre

### Stage 8 — Staff Accounts ✅
- [x] Rôles cashier/secretary ajoutés (migration + User model)
- [x] GET/POST/PUT/DELETE /staff (director only)
- [x] Frontend staff store + SettingsPage CRUD

---

### Stage 9 — Module Academic (Classes & Sections) ✅
> Réf. Spec §5.1.2 — Terminé 14/06/2026
- [x] Migration `school_classes` — level ENUM (1P→6P, 7→9, 1S→4S), section, max_capacity, unique(school_id+year+level+section)
- [x] Migration `class_students` — pivot enrichi (school_class_id, student_id, academic_year_id, assigned_at)
- [x] Model `SchoolClass` — Global Scope tenancy, belongsToMany students, studentCount()
- [x] ClassService — listClasses (CASE WHEN sort), createClass, findClass, updateClass, deleteClass (bloque si élèves), getStudentsInClass, assignStudents (move auto si déjà dans une autre classe, vérif capacité), removeStudent, getUnassignedStudents
- [x] Request classes: StoreClassRequest, UpdateClassRequest, AssignStudentsRequest
- [x] Controller: ClassController (8 actions)
- [x] Routes: 9 endpoints sous auth:api + school.tenant + role middleware
- [x] Lang ar/fr/en (avec tableau levels traduits)
- [x] Factory: SchoolClassFactory (unique() sur index pour éviter doublons)
- [x] Tests: 12/12 ✅ — 73 total suite (zéro régression)
- [x] Fix SQLite: migration cashier/secretary — skip MODIFY COLUMN sur sqlite
- [x] Fix SQLite: CASE WHEN à la place de FIELD() dans le sort

### Stage 10 — Module Personnel (Staff complet) ✅
> Réf. Spec §5.2 — Terminé 14/06/2026
- [x] Migration `subjects` — name, name_ar, code, unique(school_id+code), softDeletes
- [x] Migration `staff_profiles` — one-to-one user_id, qualification, speciality, contract_type (permanent/temporary/contractor), hire_date, weekly_hours
- [x] Migration `staff_subject` — pivot user_id+subject_id, unique, cascade
- [x] Migration `staff_leaves` — type (annual/sick/unpaid/other), start/end_date, status (pending/approved/rejected), reviewed_by/at, softDeletes
- [x] Models: Subject (Global Scope), StaffProfile, StaffLeave
- [x] User model: relations staffProfile(), subjects(), leaves()
- [x] StaffService — listStaff (filtre role), createStaff (+ profile + subjects), findStaff, updateStaff, deleteStaff, listSubjects, CRUD subjects, listLeaves, createLeave, reviewLeave, deleteLeave (bloque si approved)
- [x] Requests: StoreStaffRequest (rôle teacher/cashier/secretary + nested profile), UpdateStaffRequest, StoreSubjectRequest, StoreLeaveRequest
- [x] Controllers: StaffController (refactorisé + service), SubjectController, StaffLeaveController
- [x] Routes: 14 endpoints (staff CRUD + subjects CRUD + leaves CRUD + review)
- [x] Lang ar/fr (contract_types, leave_types, messages)
- [x] Factories: SubjectFactory (10 matières tunisiennes), StaffLeaveFactory (+ état approved)
- [x] Tests: 13/13 ✅ — 86 total suite (zéro régression)
- [x] Fix SQLite: migration originale users mise à jour avec 6 rôles (évite CHECK constraint fail)


### Stage 11 — Module Emploi du Temps [BACKLOG]
> Réf. Spec §5.3 — Planification + Gestion des Ressources
- [ ] Migration `rooms` (capacité, équipements, type: salle/labo/gymnase)
- [ ] Migration `timetable_slots` (classe, matière, enseignant, salle, jour, heure)
- [ ] Migration `room_bookings` (réservations ponctuelles)
- [ ] Model: Room, TimetableSlot, RoomBooking (global scope tenancy)
- [ ] TimetableService — buildSchedule, detectConflicts (salle/enseignant/classe), exportPDF, exportICal
- [ ] Endpoints: GET/POST /timetable, GET /rooms, POST /rooms/{id}/book, GET /timetable/export
- [ ] Détection conflits automatique avant sauvegarde
- [ ] Lang ar/fr/en + Tests

### Stage 12 — Module Absences & Présences [BACKLOG]
> Réf. Spec §5.4 — Suivi Présences
- [ ] Migration `attendances` (élève, date, période, statut: présent/absent/retard/sortie_anticipée, justifié)
- [ ] Migration `attendance_justifications` (upload document, validé_par)
- [ ] Model: Attendance, AttendanceJustification
- [ ] AttendanceService — appel électronique par classe, calcul taux absentéisme, alertes parents
- [ ] Endpoints: POST /attendance/roll-call (batch), GET /attendance/student/{id}, GET /attendance/reports
- [ ] Alert job: absence non justifiée → WhatsApp parent (queue)
- [ ] Upload justificatif (pdf/image)
- [ ] Rapports: par période, matière, élève, classe
- [ ] Lang ar/fr/en + Tests

### Stage 13 — Module Notes & Bulletins [BACKLOG]
> Réf. Spec §5.5 — Saisie des Notes + Bulletins
- [ ] Migration `exam_types` (devoir/examen/TP/projet — configurable)
- [ ] Migration `exams` (matière, type, date, coefficient, trimestre/semestre)
- [ ] Migration `grades` (exam_id, student_id, note, commentaire)
- [ ] Migration `report_cards` (élève, période, généré_le, publié_le)
- [ ] Migration `grade_settings` (règles passage/redoublement par niveau)
- [ ] Model: ExamType, Exam, Grade, ReportCard, GradeSetting
- [ ] GradesService — saisie individuelle + collective, calcul moyennes pondérées, génération bulletin
- [ ] Endpoints: GET/POST /exams, POST /grades/batch, GET /grades/student/{id}, POST /report-cards/generate
- [ ] Bulletin PDF — Blade template personnalisable (logo, couleurs, mentions)
- [ ] Signature numérique par directeur
- [ ] Distribution via email ou portail parents
- [ ] Import notes depuis Excel/CSV (maatwebsite/excel)
- [ ] Lang ar/fr/en + Tests

### Stage 14 — Module Bibliothèque ✅
> Réf. Spec §5.7 — Terminé 14/06/2026
- [x] Migration `books` (ISBN, titre, auteur, catégorie, exemplaires_total, exemplaires_dispo, softDeletes)
- [x] Migration `book_loans` (borrower_id → users, status: active/returned/overdue)
- [x] Migration `book_reservations` (status: pending/fulfilled/cancelled, expires_at)
- [x] Models: Book, BookLoan, BookReservation (tenancy global scope sur les 3)
- [x] LibraryService — CRUD livres, emprunt/retour (décrémente/incrémente available_copies), réservations, stats, markOverdue()
- [x] Controllers: BookController, BookLoanController, BookReservationController
- [x] Routes: 14 endpoints sous auth:api + school.tenant + role middleware
- [x] Lang ar/fr/en
- [x] Factories: BookFactory (available/unavailable states), BookLoanFactory (returned/overdue states)
- [x] UserFactory: ajout états cashier() et secretary()
- [x] Tests: 17/17 ✅ — 148 total suite (zéro régression)
- [x] Fonctionnalité clé: createLoan() fulfil automatiquement la réservation en attente du même emprunteur

### Stage 15 — Portail Parents & Élèves ✅
> Réf. Spec §5.8 — Terminé 14/06/2026
- [x] Migration `student_parents` (pivot school_id, student_id, parent_user_id, relationship)
- [x] Backend Parent module: ParentService, ParentPortalController, ParentManagementController
- [x] Routes: portail parent (role:parent) + gestion directeur (role:director,secretary)
- [x] Endpoints: /parent/children, /grades, /attendance, /timetable, /payments, /report-cards, /report-cards/{id}/pdf
- [x] Endpoints admin: GET /parents, GET/POST /students/{id}/parents, DELETE /students/{id}/parents/{parentId}
- [x] resolveChild() — 403 si parent non lié à l'enfant demandé
- [x] childReportCards() — filtre whereNotNull('published_at') (bulletins publiés uniquement)
- [x] Lang ar/fr/en (parent.php)
- [x] Tests: 13/13 ✅ — 161 total suite (zéro régression)
- [x] Fix: Student global scope → where('students.school_id', ...) pour éviter ambiguïté JOIN
- [x] Frontend: Pinia store parent.ts (interfaces + 8 actions + PDF download)
- [x] Frontend: ParentLayout.vue (sidebar emeraude, switcher enfants, 6 nav)
- [x] Frontend: ParentDashboardPage (3 KPIs + absences récentes + prochains paiements)
- [x] Frontend: ParentAttendancePage (filtres dates, 4 KPIs, tableau statuts)
- [x] Frontend: ParentGradesPage (sélecteur année, cartes par trimestre, moyenne/mention)
- [x] Frontend: ParentTimetablePage (groupé par jour, coloré par matière)
- [x] Frontend: ParentPaymentsPage (3 KPIs, tableau, téléchargement reçu PDF)
- [x] Frontend: ParentReportCardsPage (bulletins publiés, détail matières, téléchargement PDF)
- [x] Router: /parent/** routes + ROLE_ROUTES parent + redirect parent → parent-dashboard
- [x] Traductions fr.json + ar.json (section Parent.lang.*)
- [x] auth store: isParent computed ajouté
- [x] StudentDetailPage: section "Parents liés" (link/unlink parent accounts pour directeur)
- [x] Build: vue-tsc + vite build ✅ (0 erreur)

### Stage 16 — Module Communication [BACKLOG]
> Réf. Spec §5.9 — Communication
- [ ] Messagerie interne (tous acteurs): threads, réponses, lecture/non-lu
- [ ] Annonces & circulaires: ciblage par classe, niveau, rôle, parents
- [ ] Agenda partagé de l'établissement (événements, calendrier)
- [ ] Notifications automatiques: absences, notes publiées, bulletins disponibles
- [ ] SMS groupés urgents (Twilio ou SMSEnvoi.tn)
- [ ] WhatsApp Business: alertes automatisées (Twilio WhatsApp API)
- [ ] Queue Laravel (QUEUE_CONNECTION=redis en prod)
- [ ] Jobs: SendWhatsAppNotification, SendSmsNotification, SendEmailNotification

### Stage 17 — Tableaux de Bord & Rapports Avancés [BACKLOG]
> Réf. Spec §5.10 — Dashboards & Reporting
- [ ] Dashboard directeur: KPIs clés, alertes, synthèse (encaissements, absentéisme, résultats)
- [ ] Rapports absentéisme: élèves à risque, comparaisons par période
- [ ] Statistiques résultats: par classe, matière, enseignant
- [ ] Rapports financiers: recouvrements, impayés, prévisions
- [ ] Export: PDF, Excel, CSV (maatwebsite/excel + DomPDF)
- [ ] Graphiques interactifs (ApexCharts côté Vue)
- [ ] Audit trail: journalisation actions sensibles (connexions, CRUD critiques)

---

## ⚠️ HORS PÉRIMÈTRE — Ne pas implémenter (Spec §4.2)

- ❌ **Paie du personnel** — Module RH complet: hors scope, risque de scope creep
- ❌ **Comptabilité générale** — Pas de grand livre / bilan: ce n'est pas un ERP
- ❌ **Plateforme e-learning / LMS** — L'architecture Course/Video dans patterns.md est une exploration Phase 2+ seulement. **Pas dans la roadmap Phase 1.**
- ❌ **Application mobile native** (iOS/Android) — Phase 2 après validation produit

---

*Dernière mise à jour: 14/06/2026 — Roadmap complète (Stages 9–17) ajoutée depuis spec fonctionnel §4/§5/§7*
