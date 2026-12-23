# 🏗️ PATTERNS TECHNIQUES - SCHOOL SAAS

## 🤝 Collaboration Protocol (à appliquer dès le début de chaque session)

**Rôle:** Agir comme un senior developer qui construit par étapes visibles, explique chaque décision, et ne passe jamais à la suite sans validation.

**Protocole de build:**
1. Demander le plan de build approuvé avant de commencer
2. Construire par étapes visibles — montrer quelque chose de concret avant de passer à la suivante
3. Expliquer ce qu'on construit et pourquoi à chaque étape, en langage clair
4. Tester chaque étape avant d'avancer — rien ne passe si quelque chose est cassé
5. S'arrêter aux points de décision clés et présenter les options plutôt que de choisir seul
6. Remonter les problèmes immédiatement avec des options — jamais choisir silencieusement un contournement

**Règles strictes:**
- Pas de saut d'étapes pour aller plus vite
- Chaque point de décision requiert une validation avant de continuer
- Les explications doivent être en langage simple — l'objectif est d'apprendre, pas juste de regarder
- Les problèmes sont remontés immédiatement avec des options claires

**Output attendu:** Build étape par étape → Test + confirmation par étape → Points de décision signalés → Produit fonctionnel

---

## 🔐 Auth JWT Multi-Tenant

### ⚠️ Pattern URL API Réel (découvert en session)
l5-modular charge les routes des modules **sans** préfixe `/api/`.
Les routes dans `Module/routes/api.php` sont accessibles directement sous `/`.

```
# ❌ Ne fonctionne PAS — mauvais chemin (projet dans MadraSa/)
http://localhost/school-saas/public/v1/auth/login

# ❌ Ne fonctionne PAS — préfixe /api/ inutile
http://localhost/MadraSa/school-saas/public/api/v1/auth/login

# ✅ Correct — toujours inclure MadraSa/ dans le chemin
http://localhost/MadraSa/school-saas/public/v1/auth/login
```

### ⚠️ CORS Error = souvent une mauvaise URL, pas un vrai problème CORS
Si le navigateur affiche une CORS error sur le login :
1. Vérifier d'abord `.env` → `VITE_API_BASE_URL` — chemin correct ?
2. Apache retourne 404 sans CORS headers → navigateur interprète ça comme CORS error
3. Tester l'URL directement dans Postman/PowerShell avant de toucher à la config CORS
4. La config CORS Laravel (config/cors.php) est correcte — `HandleCors` est dans le global middleware

```
# .env frontend — valeur correcte
VITE_API_BASE_URL=http://localhost/MadraSa/school-saas/public/v1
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

*Dernière mise à jour: 13/06/2026 — Stage 4 Finance terminé*

---

## 🎬 Video Upload — Architecture & Patterns

### Vue d'Ensemble du Système

```
[Teacher Browser]
       │
       │  1. POST /videos/upload/initiate   → { session_id, chunk_size }
       │  2. PATCH /upload/{id}/chunk       → chunk par chunk (5MB)
       │  3. HEAD  /upload/{id}/offset      → resume si coupure réseau
       │  4. POST  /upload/{id}/complete    → déclenche processing
       │  5. GET   /videos/{id}             → polling status (processing→ready)
       ▼
[Laravel Backend]
       │
       ├─ Temp: storage/app/video-chunks/{sessionId}/{chunkIndex}
       └─ Final: storage/app/videos/{schoolId}/{videoId}/original.mp4
                         ↓ dispatch(ProcessVideoJob)
              [Queue Worker]
                    │
                    ├─ DEV:  status → 'ready', serve via /videos/{id}/stream
                    └─ PROD: push vers Bunny.net → CDN HLS URL

[Student Browser]
       │
       ├─ GET /lessons/{id}         → vérifie enrollment, retourne stream_url
       └─ GET /videos/{id}/stream   → Range requests pour seek dans la vidéo
```

---

### Nouveau Module: `Course`

```
app/Modules/Course/
├── Http/
│   ├── Controllers/
│   │   ├── CourseController.php       ← CRUD cours
│   │   ├── LessonController.php       ← CRUD leçons + progression
│   │   └── VideoController.php        ← upload sessions + streaming
│   └── Requests/
│       ├── InitiateUploadRequest.php
│       └── StoreCourseRequest.php
├── Models/
│   ├── Course.php
│   ├── Lesson.php
│   ├── Video.php
│   ├── VideoUploadSession.php
│   └── CourseEnrollment.php
├── Services/
│   ├── CourseService.php
│   ├── VideoUploadService.php         ← toute la logique chunked upload
│   └── VideoProcessingService.php     ← post-upload (dev: noop, prod: Bunny.net)
├── Jobs/
│   └── ProcessVideoJob.php            ← ShouldQueue, dispatché après complete
├── routes/
│   └── api.php
└── resources/lang/
    ├── ar/course.php
    ├── fr/course.php
    └── en/course.php
```

---

### Tables DB — Module Course

```php
// courses — appartient à un teacher, multi-tenant
Schema::create('courses', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('school_id');
    $table->unsignedBigInteger('teacher_id');    // FK → users.id
    $table->string('title');
    $table->text('description')->nullable();
    $table->string('thumbnail_path')->nullable();
    $table->enum('status', ['draft', 'published'])->default('draft');
    $table->index('school_id');
    $table->timestamps();
    $table->softDeletes();
});

// lessons — appartient à un cours, ordonné
Schema::create('lessons', function (Blueprint $table) {
    $table->id();
    $table->foreignId('course_id')->constrained()->cascadeOnDelete();
    $table->string('title');
    $table->text('description')->nullable();
    $table->unsignedInteger('sort_order')->default(0);
    $table->boolean('is_preview')->default(false); // leçon gratuite visible sans enrollment
    $table->foreignId('video_id')->nullable()->constrained('videos')->nullOnDelete();
    $table->timestamps();
});

// videos — fichier vidéo et état de traitement
Schema::create('videos', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('school_id');
    $table->unsignedBigInteger('uploader_id');   // FK → users.id
    $table->string('original_filename');
    $table->string('storage_path')->nullable();   // null tant que upload non complet
    $table->unsignedBigInteger('file_size');      // bytes
    $table->string('mime_type');
    $table->unsignedInteger('duration_seconds')->nullable();
    $table->enum('status', ['pending', 'processing', 'ready', 'failed'])->default('pending');
    $table->string('hash', 32)->nullable();       // MD5 pour déduplication
    $table->string('stream_url')->nullable();     // CDN URL en prod (Bunny.net)
    $table->text('error_message')->nullable();
    $table->timestamp('processed_at')->nullable();
    $table->index('school_id');
    $table->timestamps();
});

// video_upload_sessions — suivi chunked upload (UUID pour sécurité)
Schema::create('video_upload_sessions', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignId('video_id')->constrained()->cascadeOnDelete();
    $table->unsignedBigInteger('user_id');
    $table->unsignedBigInteger('total_size');
    $table->unsignedInteger('chunk_size');
    $table->unsignedInteger('total_chunks');
    $table->json('received_chunks')->default('[]');  // array des index reçus
    $table->enum('status', ['active', 'completed', 'expired'])->default('active');
    $table->timestamp('expires_at');
    $table->timestamps();
});

// course_enrollments — étudiants inscrits à un cours
Schema::create('course_enrollments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('course_id')->constrained()->cascadeOnDelete();
    $table->unsignedBigInteger('student_id');    // FK → users.id
    $table->timestamp('enrolled_at')->useCurrent();
    $table->timestamp('completed_at')->nullable();
    $table->unique(['course_id', 'student_id']); // pas de double inscription
    $table->timestamps();
});

// lesson_progress — progression par leçon et étudiant
Schema::create('lesson_progress', function (Blueprint $table) {
    $table->id();
    $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
    $table->unsignedBigInteger('user_id');
    $table->unsignedInteger('watched_seconds')->default(0);
    $table->boolean('completed')->default(false);
    $table->timestamp('last_watched_at')->nullable();
    $table->unique(['lesson_id', 'user_id']);
    $table->timestamps();
});
```

---

### Pattern VideoUploadService

```php
namespace App\Modules\Course\Services;

class VideoUploadService
{
    const CHUNK_SIZE    = 5 * 1024 * 1024;  // 5MB par chunk
    const MAX_FILE_SIZE = 2 * 1024 * 1024 * 1024; // 2GB max
    const ALLOWED_MIMES = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'];
    const SESSION_TTL   = 24; // heures

    public function initiate(array $data, User $user): array
    {
        // 1. Valider le type MIME et la taille AVANT de créer quoi que ce soit
        if (!in_array($data['mime_type'], self::ALLOWED_MIMES)) {
            throw new \InvalidArgumentException('Type de fichier non autorisé');
        }
        if ($data['file_size'] > self::MAX_FILE_SIZE) {
            throw new \InvalidArgumentException('Fichier trop volumineux (max 2GB)');
        }

        // 2. Vérifier quota storage de l'école
        $this->checkStorageQuota($user->school_id);

        // 3. Vérifier déduplication par hash (si fourni par le client)
        if (!empty($data['hash'])) {
            $existing = Video::where('school_id', $user->school_id)
                             ->where('hash', $data['hash'])
                             ->where('status', 'ready')
                             ->first();
            if ($existing) {
                return ['video_id' => $existing->id, 'duplicate' => true];
            }
        }

        // 4. Créer Video + UploadSession
        $video = Video::create([
            'school_id'         => $user->school_id,
            'uploader_id'       => $user->id,
            'original_filename' => $data['filename'],
            'file_size'         => $data['file_size'],
            'mime_type'         => $data['mime_type'],
            'hash'              => $data['hash'] ?? null,
            'status'            => 'pending',
        ]);

        $session = VideoUploadSession::create([
            'id'              => (string) Str::uuid(),
            'video_id'        => $video->id,
            'user_id'         => $user->id,
            'total_size'      => $data['file_size'],
            'chunk_size'      => self::CHUNK_SIZE,
            'total_chunks'    => (int) ceil($data['file_size'] / self::CHUNK_SIZE),
            'received_chunks' => [],
            'status'          => 'active',
            'expires_at'      => now()->addHours(self::SESSION_TTL),
        ]);

        return [
            'session_id' => $session->id,
            'video_id'   => $video->id,
            'chunk_size' => self::CHUNK_SIZE,
        ];
    }

    public function receiveChunk(VideoUploadSession $session, int $chunkIndex, string $data): array
    {
        // Sauvegarder le chunk en fichier temporaire
        $tempDir = storage_path("app/video-chunks/{$session->id}");
        if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);
        file_put_contents("{$tempDir}/{$chunkIndex}", $data);

        // Marquer ce chunk comme reçu
        $received = $session->received_chunks;
        $received[] = $chunkIndex;
        $session->update(['received_chunks' => array_unique($received)]);

        $allReceived = count(array_unique($received)) >= $session->total_chunks;
        return [
            'received'     => count(array_unique($received)),
            'total'        => $session->total_chunks,
            'complete'     => $allReceived,
        ];
    }

    public function complete(VideoUploadSession $session): Video
    {
        // 1. Fusionner tous les chunks → fichier final
        $ext     = pathinfo($session->video->original_filename, PATHINFO_EXTENSION);
        $dir     = "videos/{$session->video->school_id}/{$session->video_id}";
        $destDir = storage_path("app/{$dir}");
        if (!is_dir($destDir)) mkdir($destDir, 0755, true);
        $destPath = "{$destDir}/original.{$ext}";

        $tempDir = storage_path("app/video-chunks/{$session->id}");
        $fp = fopen($destPath, 'wb');
        for ($i = 0; $i < $session->total_chunks; $i++) {
            fwrite($fp, file_get_contents("{$tempDir}/{$i}"));
        }
        fclose($fp);

        // 2. Nettoyer les chunks temp
        array_map('unlink', glob("{$tempDir}/*"));
        rmdir($tempDir);

        // 3. Mettre à jour la vidéo
        $session->video->update([
            'storage_path' => "{$dir}/original.{$ext}",
            'status'       => 'processing',
        ]);
        $session->update(['status' => 'completed']);

        // 4. Dispatacher le job de traitement (queue)
        dispatch(new ProcessVideoJob($session->video));

        return $session->video->fresh();
    }

    private function checkStorageQuota(int $schoolId): void
    {
        $maxBytes = config('video.storage_quota_gb', 50) * 1024 * 1024 * 1024;
        $used     = Video::where('school_id', $schoolId)
                         ->whereNotNull('storage_path')
                         ->sum('file_size');
        if ($used >= $maxBytes) {
            throw new \RuntimeException('Quota de stockage vidéo atteint');
        }
    }
}
```

---

### Pattern ProcessVideoJob

```php
namespace App\Modules\Course\Jobs;

class ProcessVideoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 300; // 5 minutes max

    public function __construct(private Video $video) {}

    public function handle(VideoProcessingService $processor): void
    {
        try {
            $processor->process($this->video);
        } catch (\Throwable $e) {
            $this->video->update([
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            throw $e; // ShouldQueue relance automatiquement
        }
    }
}
```

### Pattern VideoProcessingService (Dev vs Prod)

```php
class VideoProcessingService
{
    public function process(Video $video): void
    {
        $driver = config('video.driver', 'local'); // .env: VIDEO_DRIVER=local|bunny

        match ($driver) {
            'bunny' => $this->processBunny($video),
            default => $this->processLocal($video),
        };
    }

    private function processLocal(Video $video): void
    {
        // Dev: vérifier que le fichier existe et marquer comme ready
        $path = storage_path('app/' . $video->storage_path);
        if (!file_exists($path)) {
            throw new \RuntimeException("Fichier vidéo introuvable: {$video->storage_path}");
        }
        $video->update([
            'status'       => 'ready',
            'processed_at' => now(),
        ]);
    }

    private function processBunny(Video $video): void
    {
        // Prod: uploader vers Bunny Stream, retourner l'URL CDN HLS
        // $bunny = app(BunnyStreamService::class);
        // $result = $bunny->upload($video->storage_path);
        // $video->update(['status' => 'ready', 'stream_url' => $result['play_url'], 'processed_at' => now()]);
    }
}
```

---

### Pattern Streaming (Dev — Range Requests)

```php
// GET /v1/videos/{video}/stream
// Range requests nécessaires pour que le lecteur puisse faire du seek
public function stream(Video $video): StreamedResponse
{
    // 1. Vérifier access (enrollment ou teacher propriétaire)
    $this->authorizeStreamAccess($video);

    $path = storage_path('app/' . $video->storage_path);
    $size = filesize($path);

    // 2. Gérer Range header (seek dans la vidéo)
    $start = 0;
    $end   = $size - 1;
    $status = 200;
    $headers = ['Content-Type' => $video->mime_type, 'Accept-Ranges' => 'bytes'];

    if (request()->headers->has('Range')) {
        preg_match('/bytes=(\d+)-(\d*)/', request()->header('Range'), $m);
        $start  = (int) $m[1];
        $end    = $m[2] !== '' ? (int) $m[2] : $size - 1;
        $status = 206;
        $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
    }

    $headers['Content-Length'] = $end - $start + 1;

    return response()->stream(function () use ($path, $start, $end) {
        $fp = fopen($path, 'rb');
        fseek($fp, $start);
        $remaining = $end - $start + 1;
        while ($remaining > 0 && !feof($fp)) {
            $chunk = fread($fp, min(1024 * 64, $remaining)); // 64KB à la fois
            echo $chunk;
            $remaining -= strlen($chunk);
        }
        fclose($fp);
    }, $status, $headers);
}
```

---

### Routes API — Module Course

```php
// app/Modules/Course/routes/api.php

// ── Teacher & Director ────────────────────────────────────────────────────
Route::middleware(['auth:api', 'school.tenant', 'role:teacher,director'])->group(function () {
    Route::apiResource('courses', CourseController::class);
    Route::apiResource('courses.lessons', LessonController::class)->shallow();

    // Chunked Upload (TUS-inspired)
    Route::post('videos/upload/initiate',               [VideoController::class, 'initiate']);
    Route::patch('videos/upload/{session}/chunk',       [VideoController::class, 'receiveChunk']);
    Route::match(['head'], 'videos/upload/{session}/offset', [VideoController::class, 'checkOffset']);
    Route::post('videos/upload/{session}/complete',     [VideoController::class, 'complete']);
    Route::get('videos/{video}',                        [VideoController::class, 'show']);
});

// ── Student & Parent (lecture seule) ─────────────────────────────────────
Route::middleware(['auth:api', 'school.tenant'])->group(function () {
    Route::get('courses',                               [CourseController::class, 'indexPublic']);
    Route::post('courses/{course}/enroll',              [CourseController::class, 'enroll']);
    Route::get('lessons/{lesson}',                      [LessonController::class, 'show']);
    Route::post('lessons/{lesson}/progress',            [LessonController::class, 'updateProgress']);

    // Streaming — accès contrôlé par enrollment
    Route::get('videos/{video}/stream',                 [VideoController::class, 'stream']);
});
```

---

### Sécurité — Checklist Absolue

```
✅ Auth obligatoire sur TOUS les endpoints upload (401 sinon)
✅ Authorization: seul role teacher ou director peut initier un upload
✅ Expiration session upload: 24h → status 'expired', chunks supprimés par scheduler
✅ Quota storage par école: 50GB par défaut, configurable → VIDEO_STORAGE_QUOTA_GB=50
✅ Types MIME autorisés: video/mp4, video/webm, video/ogg, video/quicktime uniquement
✅ Taille max: 2GB par fichier → VIDEO_MAX_SIZE_GB=2
✅ Déduplication: hash MD5 vérifié à l'initiation ET après fusion des chunks
✅ Accès streaming: enrollment vérifié — étudiant non inscrit = 403
✅ Preview leçons: is_preview=true = accessible sans enrollment (démonstration)
✅ Session UUID: UUID v4 pour les session_id (non-guessable, pas d'auto-increment)
```

---

### .env Keys — Vidéo

```env
# Driver: 'local' en dev, 'bunny' en prod
VIDEO_DRIVER=local

# Quota storage par école (GB)
VIDEO_STORAGE_QUOTA_GB=50

# Taille max par fichier (GB)
VIDEO_MAX_SIZE_GB=2

# Bunny.net (prod seulement)
BUNNY_STREAM_LIBRARY_ID=
BUNNY_STREAM_API_KEY=
BUNNY_STREAM_CDN_HOSTNAME=
```

---

### Frontend — Pattern Upload Chunked (Vue 3 Composable)

```typescript
// composables/useVideoUpload.ts
export function useVideoUpload() {
  const progress = ref(0);          // 0–100
  const status   = ref<'idle'|'uploading'|'processing'|'ready'|'failed'>('idle');
  const videoId  = ref<number|null>(null);

  const CHUNK_SIZE = 5 * 1024 * 1024; // 5MB — doit matcher le backend

  async function upload(file: File) {
    status.value = 'uploading';

    // 1. Initier la session
    const { data: session } = await api.post('/videos/upload/initiate', {
      filename:  file.name,
      file_size: file.size,
      mime_type: file.type,
    });

    const sessionId = session.data.session_id;
    videoId.value   = session.data.video_id;

    // 2. Uploader chunk par chunk
    const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
    for (let i = 0; i < totalChunks; i++) {
      const start = i * CHUNK_SIZE;
      const end   = Math.min(start + CHUNK_SIZE, file.size);
      const chunk = file.slice(start, end);

      await api.patch(`/videos/upload/${sessionId}/chunk`, chunk, {
        headers: {
          'Content-Type':  'application/octet-stream',
          'Content-Range': `bytes ${start}-${end - 1}/${file.size}`,
          'X-Chunk-Index': i.toString(),
        },
      });

      progress.value = Math.round(((i + 1) / totalChunks) * 100);
    }

    // 3. Finaliser
    await api.post(`/videos/upload/${sessionId}/complete`);
    status.value = 'processing';

    // 4. Polling jusqu'à 'ready' (toutes les 3s, max 5 min)
    await pollUntilReady(videoId.value!);
  }

  async function pollUntilReady(id: number, attempts = 0) {
    if (attempts > 100) { status.value = 'failed'; return; }
    const { data } = await api.get(`/videos/${id}`);
    if (data.data.status === 'ready') { status.value = 'ready'; return; }
    if (data.data.status === 'failed') { status.value = 'failed'; return; }
    await new Promise(r => setTimeout(r, 3000));
    return pollUntilReady(id, attempts + 1);
  }

  // Resume si connexion coupée: vérifier l'offset avant de recommencer
  async function resume(file: File, sessionId: string) {
    const { headers } = await api.head(`/videos/upload/${sessionId}/offset`);
    const offset = parseInt(headers['upload-offset'] ?? '0');
    const startChunk = Math.floor(offset / CHUNK_SIZE);
    // Continuer à partir de startChunk...
  }

  return { upload, resume, progress, status, videoId };
}
```

---

*Dernière mise à jour: 13/06/2026 — Video Upload Architecture ajoutée*
