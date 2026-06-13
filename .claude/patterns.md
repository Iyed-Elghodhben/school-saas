# 🏗️ PATTERNS TECHNIQUES - SCHOOL SAAS

## 🔐 Auth JWT Multi-Tenant

### ⚠️ Pattern URL API Réel (découvert en session)
l5-modular charge les routes des modules **sans** préfixe `/api/`.
Les routes dans `Module/routes/api.php` sont accessibles directement sous `/`.

```
# ❌ Ne fonctionne PAS
http://localhost/school-saas/public/api/v1/auth/login

# ✅ Correct
http://localhost/school-saas/public/v1/auth/login
```

Headers requis pour routes protégées:
```
Authorization: Bearer {jwtToken}
Content-Type: application/json
```

### Structure Réponse API Standard
```json
{
  "status": { "code": 200, "message": "success" },
  "data": { ... }
}
```

### Réponse Erreur Standard
```json
{
  "status": { "code": 422, "message": "validation_error" },
  "errors": { "field": ["message"] }
}
```

---

## 🏫 Multi-Tenancy (Isolation par École)

### Règle Absolue
Chaque requête DB doit être filtrée par `school_id`.
Le middleware `SchoolTenantMiddleware` injecte automatiquement le school_id depuis le JWT.

### Pattern Middleware Tenancy
```php
// app/Http/Middleware/SchoolTenantMiddleware.php
public function handle($request, Closure $next)
{
    $schoolId = auth()->user()->school_id;
    app()->instance('current_school_id', $schoolId);
    return $next($request);
}
```

### Pattern Model avec Tenancy
```php
// Dans chaque Model
protected static function booted()
{
    static::addGlobalScope('school', function($query) {
        if (app()->has('current_school_id')) {
            $query->where('school_id', app('current_school_id'));
        }
    });
}
```

---

## 📦 Structure Service Layer

### Principe: Logic dans Services, jamais dans Controllers
```php
// ❌ Mauvais — logic dans controller
class EnrollmentController {
    public function store(Request $request) {
        $student = Student::create([...]);
        Mail::send(...);
        // trop de logic ici
    }
}

// ✅ Bon — controller délègue au service
class EnrollmentController {
    public function store(Request $request) {
        return $this->enrollmentService->enrollStudent($request->validated());
    }
}
```

### Structure Service Type
```php
namespace App\Modules\Enrollment\Services;

class EnrollmentService
{
    public function enrollStudent(array $data): Student { ... }
    public function getStudentsBySchool(int $schoolId): Collection { ... }
    public function updateEnrollmentStatus(Student $student, string $status): bool { ... }
}
```

---

## 🌍 Internationalisation (ar/fr/en)

### Arabe = Langue Prioritaire (marché tunisien)
```php
// resources/lang/ar/enrollment.php
return [
    'enrolled_successfully' => 'تم التسجيل بنجاح',
    'student_not_found' => 'الطالب غير موجود',
];

// resources/lang/fr/enrollment.php
return [
    'enrolled_successfully' => 'Inscription réussie',
    'student_not_found' => 'Étudiant introuvable',
];
```

### Utilisation dans Controllers
```php
return response()->json([
    'status' => ['code' => 200, 'message' => __('enrollment.enrolled_successfully')]
]);
```

---

## 📊 Migrations — Convention de Nommage

```
create_schools_table
create_students_table
create_academic_years_table
create_classes_table
create_enrollments_table
create_fee_structures_table
create_payments_table
create_attendances_table
create_exams_table
create_grades_table
create_notifications_table
```

### Champs Obligatoires sur Toutes les Tables
```php
$table->unsignedBigInteger('school_id'); // tenancy
$table->index('school_id');
$table->timestamps();
$table->softDeletes(); // jamais supprimer vraiment
```

---

## 🔔 Notifications WhatsApp/SMS

### Pattern Queue + Job
```php
// Toujours via queue — ne jamais bloquer la requête HTTP
dispatch(new SendWhatsAppNotification($parent, $message));
```

### Structure Job
```php
class SendWhatsAppNotification implements ShouldQueue
{
    public int $tries = 3;
    public int $backoff = 60; // retry après 60s si échec

    public function handle(TwilioService $twilio): void
    {
        $twilio->sendWhatsApp($this->parent->phone, $this->message);
    }

    public function failed(\Throwable $e): void
    {
        // Log l'erreur — ne pas planter le système
        Log::error('WhatsApp failed', ['phone' => $this->parent->phone]);
    }
}
```

---

## 📄 Génération PDF (Bulletins, Reçus)

```php
// Dans GradesService ou FinanceService
use Mpdf\Mpdf;

public function generateReportCard(Student $student, Term $term): string
{
    $mpdf = new Mpdf(['format' => 'A4']);
    $mpdf->WriteHTML(view('grades::pdf.report-card', compact('student', 'term'))->render());
    $path = "report-cards/{$student->id}_{$term->id}.pdf";
    $mpdf->Output(storage_path("app/{$path}"), 'F');
    return $path;
}
```

---

## 🧪 Convention Tests

```php
// Feature test par module
// tests/Feature/Enrollment/EnrollStudentTest.php

public function test_director_can_enroll_student(): void
{
    $school = School::factory()->create();
    $director = User::factory()->director()->for($school)->create();

    $response = $this->actingAs($director)
        ->postJson('/api/v1/enrollments', [...]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('students', ['school_id' => $school->id]);
}
```

---

---

## 🧪 Tester les Endpoints depuis WSL

### ⚠️ WSL ne peut pas atteindre localhost Windows directement
`curl` depuis WSL = exit code 7 (connection refused). Toujours tester via PowerShell script.

### Pattern Test PowerShell (écrire un fichier .ps1, l'exécuter)
```powershell
# test_login.ps1
$body = '{"email":"director@ecole-test.tn","password":"password123"}'
$r = Invoke-RestMethod -Uri 'http://localhost/school-saas/public/v1/auth/login' `
     -Method POST -ContentType 'application/json' -Body $body
$r | ConvertTo-Json -Depth 5
```
```bash
# Exécuter depuis WSL
cmd.exe /c "powershell -ExecutionPolicy Bypass -File C:\wamp64\www\school-saas\test_xyz.ps1"
```

### ⚠️ Ne jamais utiliser cmd.exe echo pour créer du JSON
`echo {"key":"value"} > file.json` dans cmd.exe écrit `{\"key\":\"value\"}` — JSON invalide.
Toujours écrire les fichiers JSON depuis WSL avec `echo '...' > /mnt/c/...`

---

## 🔧 Fix MySQL Key Length (utf8mb4 + Laravel)

Erreur: `Specified key was too long; max key length is 1000 bytes`
Fix dans `app/Providers/AppServiceProvider.php`:
```php
use Illuminate\Support\Facades\Schema;

public function boot(): void
{
    Schema::defaultStringLength(191);
}
```
**Pourquoi 191**: utf8mb4 = 4 bytes/char. Limite MySQL = 767 bytes. 767 ÷ 4 = 191.

---

---

## 🧪 Tests PHPUnit — Patterns Découverts

### ⚠️ APP_URL subdirectory casse les routes en tests
L'APP_URL en production contient un sous-dossier: `http://localhost/school-saas/public`.
En tests, `$this->getJson('/v1/students')` construit l'URL avec ce chemin complet → route non trouvée.
**Fix**: Ajouter dans `phpunit.xml` :
```xml
<env name="APP_URL" value="http://localhost"/>
```

### ⚠️ HasFactory sur modèles dans App\Modules\*
Laravel auto-découvre les factories depuis le namespace:
`App\Modules\School\Models\School` → cherche `Database\Factories\Modules\School\Models\SchoolFactory`
Notre factory est à `Database\Factories\SchoolFactory` → NOT FOUND.
**Fix**: Surcharger `newFactory()` dans chaque modèle module:
```php
protected static function newFactory(): SchoolFactory
{
    return SchoolFactory::new();
}
```

### ⚠️ Eloquent n'applique pas les défauts DB après create()
`Enrollment::create([...])` sans passer `status` → `$model->status` est null en PHP
même si la migration a `->default('pending')` (défaut DB-side, pas Eloquent-side).
**Fix**: Ajouter sur le modèle:
```php
protected $attributes = ['status' => 'pending'];
```

### Pattern Test avec actingAs JWT
Utiliser `actingAs($user, 'api')` — pas besoin de générer un vrai token JWT.
JWT Guard vérifie `$this->user !== null` en premier → retourne l'user directement.
```php
$this->actingAs($director, 'api')
    ->postJson('/v1/students', [...])
    ->assertCreated();
```

### Pattern Factory pour modèles avec unicité
Si la factory a un champ unique (ex: `name` dans academic_years avec unique school_id+name),
utiliser `fake()->unique()->numberBetween()` pour garantir pas de collision dans le même test.
```php
$start = fake()->unique()->numberBetween(2018, 2035);
'name' => "{$start}-" . ($start + 1),
```

### Exécuter les tests
```bash
# Tous les tests d'un dossier
cmd.exe /c "cd C:\wamp64\www\school-saas && C:\wamp64\bin\php\php8.2.29\php.exe artisan test tests/Feature/Enrollment --no-coverage"

# Un test spécifique
cmd.exe /c "cd C:\wamp64\www\school-saas && C:\wamp64\bin\php\php8.2.29\php.exe artisan test --filter=test_director_can_create_student --no-coverage"
```

---

*Dernière mise à jour: 13/06/2026 — Stage 3 + Tests terminés*
