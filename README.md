# MadraSa — School Management SaaS

Private school management platform built for Tunisian schools. Multi-tenant, API-first, with role-based access for directors, teachers, cashiers, secretaries, parents, and students.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 12, PHP 8.2+ |
| Auth | JWT (tymon/jwt-auth 2.3) |
| Database | MySQL 8.4 |
| Frontend | Vue 3, Vite, Pinia, Tailwind CSS |
| PDF | barryvdh/laravel-dompdf |
| Excel | maatwebsite/excel 3.1 |
| Testing | PHPUnit 11 |
| Architecture | l5-modular (artem-schander) |

---

## Architecture

Multi-tenant by `school_id`. Every request authenticated via JWT carries `school_id` and `role` in the token payload. `SchoolTenantMiddleware` injects the school into the app container and all models enforce a global scope on `school_id` — no cross-school data leakage is possible at the query level.

```
app/
  Http/
    Middleware/
      SchoolTenantMiddleware.php   # injects school from JWT
      RoleMiddleware.php           # enforces role:director,secretary etc.
  Modules/
    Common/        # Auth (login, logout, refresh, profile)
    School/        # Staff, Subjects, Leaves
    Enrollment/    # Academic Years, Students, Enrollments
    Academic/      # Classes, Rooms, Timetable
    Finance/       # Fee Structures, Payments, PDF Receipts, Excel Export
    Attendance/    # Roll call, Reports, At-risk alerts
    Grades/        # Exam Types, Exams, Grades, Report Cards
    Library/       # Books, Loans, Reservations
    Parent/        # Parent portal + director management
    Communication/ # (roadmap)
```

Each module owns its own `Controllers/`, `Models/`, `Services/`, `routes/api.php`, and `resources/lang/{ar,fr,en}/`.

---

## Roles

| Role | Description |
|---|---|
| `director` | Full access to all school data |
| `secretary` | Enrollment, attendance, staff read, parent management |
| `cashier` | Payments only |
| `teacher` | Classes, timetable, attendance roll-call, grade entry |
| `parent` | Read-only portal: children's grades, attendance, timetable, payments |
| `student` | (reserved) |

---

## API Overview

All endpoints are under `/api/v1/` and require `Authorization: Bearer <jwt>` unless noted.

### Auth — `/api/v1/auth/`
| Method | Endpoint | Description |
|---|---|---|
| POST | `login` | Returns JWT token |
| POST | `refresh` | Rotate token |
| POST | `logout` | Invalidate token |
| GET | `me` | Authenticated user profile |
| PUT | `profile` | Update own profile |
| POST | `change-password` | Change own password |

### Academic Years
| Method | Endpoint | Role |
|---|---|---|
| GET | `academic-years` | all |
| POST | `academic-years` | director |
| PATCH | `academic-years/{id}/set-current` | director |
| PUT | `academic-years/{id}` | director |
| DELETE | `academic-years/{id}` | director |

### Students & Enrollments
| Method | Endpoint | Role |
|---|---|---|
| GET/POST | `students` | director, secretary |
| GET/PUT/DELETE | `students/{id}` | director, secretary |
| GET/POST | `enrollments` | director, secretary |
| PATCH | `enrollments/{id}/status` | director, secretary |

### Classes
| Method | Endpoint | Role |
|---|---|---|
| GET/POST | `classes` | director, secretary |
| GET/PUT/DELETE | `classes/{id}` | director |
| GET | `classes/{id}/students` | director, secretary, teacher |
| POST | `classes/{id}/students` | director, secretary |
| DELETE | `classes/{id}/students/{studentId}` | director, secretary |
| GET | `students/unassigned` | director, secretary |

### Rooms & Timetable
| Method | Endpoint | Role |
|---|---|---|
| GET | `rooms`, `rooms/{id}` | director, secretary, teacher |
| POST/PUT/DELETE | `rooms` | director |
| GET/POST/DELETE | `rooms/{id}/bookings` | director, secretary, teacher |
| GET | `timetable`, `timetable/{id}` | director, secretary, teacher |
| POST/PUT/DELETE | `timetable/{id}` | director, secretary |
| POST | `timetable/conflicts` | director, secretary, teacher |
| GET | `timetable/export/pdf` | director, secretary, teacher |

### Attendance
| Method | Endpoint | Role |
|---|---|---|
| POST | `attendance/slots/{slotId}/roll-call` | director, secretary, teacher |
| GET | `attendance/slots/{slotId}` | director, secretary, teacher |
| GET | `attendance/students/{studentId}` | director, secretary, teacher |
| PATCH | `attendance/{id}/justify` | director, secretary |
| GET | `attendance/reports` | director, secretary |
| GET | `attendance/at-risk` | director, secretary |

### Finance
| Method | Endpoint | Role |
|---|---|---|
| GET/POST | `fee-structures` | director, cashier |
| GET/PUT/DELETE | `fee-structures/{id}` | director, cashier |
| GET/POST | `payments` | director, cashier |
| GET/PUT/DELETE | `payments/{id}` | director, cashier |
| POST | `payments/{id}/record` | director, cashier |
| PATCH | `payments/mark-overdue` | director |
| GET | `payments/stats` | director |
| GET | `payments/export` | director |
| GET | `payments/{id}/receipt` | director, cashier (PDF) |

### Staff & Subjects
| Method | Endpoint | Role |
|---|---|---|
| GET/POST | `staff` | director |
| GET/PUT/DELETE | `staff/{id}` | director |
| GET/POST | `subjects` | director |
| GET/PUT/DELETE | `subjects/{id}` | director |
| GET/POST | `staff/{id}/leaves` | director, teacher (own) |
| PATCH | `staff/{id}/leaves/{leaveId}/review` | director |

### Grades & Report Cards
| Method | Endpoint | Role |
|---|---|---|
| GET/POST | `exam-types` | director |
| GET/POST | `exams` | director, teacher |
| GET/PUT/DELETE | `exams/{id}` | director, teacher |
| POST | `grades/batch` | director, teacher |
| GET | `grades/student/{id}` | director, teacher |
| POST | `report-cards/generate` | director |
| GET | `report-cards/{id}/pdf` | director |

### Library
| Method | Endpoint | Role |
|---|---|---|
| GET/POST | `books` | director, secretary, teacher |
| GET/PUT/DELETE | `books/{id}` | director |
| GET/POST | `loans` | director, secretary |
| PATCH | `loans/{id}/return` | director, secretary |
| GET/POST | `reservations` | director, secretary |
| PATCH | `reservations/{id}/cancel` | director, secretary |

### Parent Portal
| Method | Endpoint | Role |
|---|---|---|
| GET | `parent/children` | parent |
| GET | `parent/children/{id}/grades` | parent |
| GET | `parent/children/{id}/attendance` | parent |
| GET | `parent/children/{id}/timetable` | parent |
| GET | `parent/children/{id}/payments` | parent |
| GET | `parent/children/{id}/report-cards` | parent |
| GET | `parent/children/{id}/report-cards/{rcId}/pdf` | parent |
| GET | `parents` | director, secretary |
| GET/POST | `students/{id}/parents` | director, secretary |
| DELETE | `students/{id}/parents/{parentId}` | director, secretary |

---

## Local Setup

**Requirements:** PHP 8.2+, MySQL 8.4, Node 18+, Composer

```bash
# 1. Install dependencies
composer install
npm install

# 2. Configure environment
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

# 3. Edit .env — set DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 4. Run migrations and seed
php artisan migrate
php artisan db:seed

# 5. Start dev servers (backend + frontend in parallel)
composer run dev
```

The seeder creates a test school and a director account:
- Email: `director@ecole-test.tn`
- Password: `password123`

---

## Running Tests

Tests use SQLite in-memory — no separate database needed.

```bash
php artisan test
```

Test suite: **15 test files** across all modules, covering CRUD, role enforcement, multi-tenancy isolation, validation, and business logic (enrollment duplicates, loan availability, report card publishing, etc.).

---

## Roadmap

| Stage | Status |
|---|---|
| 1–2. Skeleton + JWT Auth | ✅ Done |
| 3. Enrollment (Academic Years, Students) | ✅ Done |
| 4. Finance (Fees, Payments, PDF, Excel) | ✅ Done |
| 5–6. Frontend Vue 3 SPA | ✅ Done |
| 7. PDF Payment Receipts | ✅ Done |
| 8. Staff Accounts (cashier/secretary) | ✅ Done |
| 9. Academic (Classes, Sections) | ✅ Done |
| 10. Staff Module (Subjects, Profiles, Leaves) | ✅ Done |
| 11. Timetable Module | ✅ Done |
| 12. Attendance Module | ✅ Done |
| 13. Grades & Report Cards | ✅ Done |
| 14. Library Module | ✅ Done |
| 15. Parent Portal | ✅ Done |
| 16. Communication (internal messaging, WhatsApp alerts) | Backlog |
| 17. Advanced Dashboards & Reporting | Backlog |

### Out of scope (Phase 1)
- Payroll / full HR module
- General ledger / accounting
- E-learning / LMS
- Native mobile app (iOS/Android)

---

## Market Context

MadraSa targets **owner-operated private primary schools in Tunisia** (120–300 students). Pricing is flat-fee by student band:

| Tier | Band | Monthly (TND) |
|---|---|---|
| Starter | 1–120 students | 180 |
| Growth | 121–350 students | 350 |
| Scale | 351–700 students | 580 |
| Group | 700+ / multi-branch | Custom |

Key differentiators: local compliance (Tunisian tax receipts, Arabic report cards, Ministry calendar), WhatsApp-native parent notifications, and a mobile-first director interface.

---

## License

Proprietary — all rights reserved.
