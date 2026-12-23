<?php

namespace Tests\Feature\Library;

use App\Models\User;
use App\Modules\Enrollment\Models\Student;
use App\Modules\Library\Models\Book;
use App\Modules\Library\Models\BookLoan;
use App\Modules\Library\Models\BookReservation;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    private function makeContext(): array
    {
        $school    = School::factory()->create();
        $director  = User::factory()->director()->create(['school_id' => $school->id]);
        $secretary = User::factory()->secretary()->create(['school_id' => $school->id]);
        $teacher   = User::factory()->teacher()->create(['school_id' => $school->id]);

        return compact('school', 'director', 'secretary', 'teacher');
    }

    private function makeBook(array $ctx, array $overrides = []): Book
    {
        return Book::factory()->available()->create(array_merge([
            'school_id' => $ctx['school']->id,
        ], $overrides));
    }

    // ── Books ─────────────────────────────────────────────────────────────────

    public function test_director_can_list_books(): void
    {
        $ctx = $this->makeContext();
        $this->makeBook($ctx);
        $this->makeBook($ctx);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/library/books')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }

    public function test_director_can_create_book(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/library/books', [
                'title'        => 'Mathématiques Terminale',
                'author'       => 'Ahmed Ben Ali',
                'isbn'         => '978-9973-00-001-1',
                'category'     => 'Sciences',
                'total_copies' => 3,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Mathématiques Terminale')
            ->assertJsonPath('data.available_copies', 3);

        $this->assertDatabaseHas('books', [
            'school_id'        => $ctx['school']->id,
            'title'            => 'Mathématiques Terminale',
            'available_copies' => 3,
        ]);
    }

    public function test_book_requires_title_and_total_copies(): void
    {
        $ctx = $this->makeContext();

        $this->actingAs($ctx['director'], 'api')
            ->postJson('/v1/library/books', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'total_copies']);
    }

    public function test_director_can_update_book(): void
    {
        $ctx  = $this->makeContext();
        $book = $this->makeBook($ctx, ['total_copies' => 5, 'available_copies' => 5]);

        $this->actingAs($ctx['director'], 'api')
            ->putJson("/v1/library/books/{$book->id}", ['total_copies' => 8])
            ->assertOk()
            ->assertJsonPath('data.total_copies', 8)
            ->assertJsonPath('data.available_copies', 8);
    }

    public function test_cannot_delete_book_with_active_loan(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx, ['total_copies' => 1, 'available_copies' => 0]);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        BookLoan::factory()->create([
            'school_id'   => $ctx['school']->id,
            'book_id'     => $book->id,
            'borrower_id' => $borrower->id,
            'status'      => 'active',
        ]);

        $this->actingAs($ctx['director'], 'api')
            ->deleteJson("/v1/library/books/{$book->id}")
            ->assertStatus(422);
    }

    public function test_director_can_delete_book(): void
    {
        $ctx  = $this->makeContext();
        $book = $this->makeBook($ctx);

        $this->actingAs($ctx['director'], 'api')
            ->deleteJson("/v1/library/books/{$book->id}")
            ->assertOk();

        $this->assertSoftDeleted('books', ['id' => $book->id]);
    }

    public function test_search_books_by_title(): void
    {
        $ctx = $this->makeContext();
        $this->makeBook($ctx, ['title' => 'Physique Terminale']);
        $this->makeBook($ctx, ['title' => 'Histoire Médiévale', 'isbn' => null]);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/library/books?search=Physique')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.title', 'Physique Terminale');
    }

    public function test_stats_endpoint(): void
    {
        $ctx = $this->makeContext();
        $this->makeBook($ctx, ['total_copies' => 3, 'available_copies' => 3]);
        $this->makeBook($ctx, ['title' => 'Histoire', 'isbn' => null, 'total_copies' => 2, 'available_copies' => 1]);

        $response = $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/library/stats')
            ->assertOk();

        $this->assertEquals(2, $response->json('data.total_books'));
        $this->assertEquals(5, $response->json('data.total_copies'));
        $this->assertEquals(4, $response->json('data.available_copies'));
    }

    // ── Loans ─────────────────────────────────────────────────────────────────

    public function test_secretary_can_create_loan(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx, ['total_copies' => 2, 'available_copies' => 2]);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['secretary'], 'api')
            ->postJson('/v1/library/loans', [
                'book_id'     => $book->id,
                'borrower_id' => $borrower->id,
                'loaned_at'   => '2026-09-01',
                'due_date'    => '2026-09-15',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('books', [
            'id'               => $book->id,
            'available_copies' => 1,
        ]);
    }

    public function test_loan_rejected_when_no_copies_available(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx, ['total_copies' => 1, 'available_copies' => 0]);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['secretary'], 'api')
            ->postJson('/v1/library/loans', [
                'book_id'     => $book->id,
                'borrower_id' => $borrower->id,
                'loaned_at'   => '2026-09-01',
                'due_date'    => '2026-09-15',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('book_id');
    }

    public function test_secretary_can_return_loan(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx, ['total_copies' => 1, 'available_copies' => 0]);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        $loan = BookLoan::factory()->create([
            'school_id'   => $ctx['school']->id,
            'book_id'     => $book->id,
            'borrower_id' => $borrower->id,
            'status'      => 'active',
        ]);

        $this->actingAs($ctx['secretary'], 'api')
            ->patchJson("/v1/library/loans/{$loan->id}/return")
            ->assertOk()
            ->assertJsonPath('data.status', 'returned');

        $this->assertDatabaseHas('books', [
            'id'               => $book->id,
            'available_copies' => 1,
        ]);
    }

    public function test_cannot_return_already_returned_loan(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        $loan = BookLoan::factory()->returned()->create([
            'school_id'   => $ctx['school']->id,
            'book_id'     => $book->id,
            'borrower_id' => $borrower->id,
        ]);

        $this->actingAs($ctx['secretary'], 'api')
            ->patchJson("/v1/library/loans/{$loan->id}/return")
            ->assertStatus(422);
    }

    public function test_loan_fulfils_pending_reservation(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx, ['total_copies' => 2, 'available_copies' => 2]);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        BookReservation::create([
            'school_id'   => $ctx['school']->id,
            'book_id'     => $book->id,
            'borrower_id' => $borrower->id,
            'status'      => 'pending',
        ]);

        $this->actingAs($ctx['secretary'], 'api')
            ->postJson('/v1/library/loans', [
                'book_id'     => $book->id,
                'borrower_id' => $borrower->id,
                'loaned_at'   => '2026-09-01',
                'due_date'    => '2026-09-15',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('book_reservations', [
            'book_id'     => $book->id,
            'borrower_id' => $borrower->id,
            'status'      => 'fulfilled',
        ]);
    }

    // ── Reservations ──────────────────────────────────────────────────────────

    public function test_can_create_reservation(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx, ['total_copies' => 1, 'available_copies' => 0]);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        $this->actingAs($ctx['secretary'], 'api')
            ->postJson('/v1/library/reservations', [
                'book_id'     => $book->id,
                'borrower_id' => $borrower->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_duplicate_reservation_rejected(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx, ['available_copies' => 0]);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        BookReservation::create([
            'school_id'   => $ctx['school']->id,
            'book_id'     => $book->id,
            'borrower_id' => $borrower->id,
            'status'      => 'pending',
        ]);

        $this->actingAs($ctx['secretary'], 'api')
            ->postJson('/v1/library/reservations', [
                'book_id'     => $book->id,
                'borrower_id' => $borrower->id,
            ])
            ->assertStatus(422);
    }

    public function test_can_cancel_reservation(): void
    {
        $ctx      = $this->makeContext();
        $book     = $this->makeBook($ctx);
        $borrower = User::factory()->teacher()->create(['school_id' => $ctx['school']->id]);

        $reservation = BookReservation::create([
            'school_id'   => $ctx['school']->id,
            'book_id'     => $book->id,
            'borrower_id' => $borrower->id,
            'status'      => 'pending',
        ]);

        $this->actingAs($ctx['secretary'], 'api')
            ->patchJson("/v1/library/reservations/{$reservation->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    // ── Tenancy ───────────────────────────────────────────────────────────────

    public function test_library_tenant_isolation(): void
    {
        $ctx         = $this->makeContext();
        $otherSchool = School::factory()->create();

        Book::factory()->available()->create(['school_id' => $otherSchool->id]);
        Book::factory()->available()->create(['school_id' => $otherSchool->id]);
        $this->makeBook($ctx);

        $this->actingAs($ctx['director'], 'api')
            ->getJson('/v1/library/books')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }
}
