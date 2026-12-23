<?php

namespace App\Modules\Library\Services;

use App\Modules\Library\Models\Book;
use App\Modules\Library\Models\BookLoan;
use App\Modules\Library\Models\BookReservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryService
{
    // ── Books ─────────────────────────────────────────────────────────────────

    public function listBooks(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Book::query();

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('author', 'like', "%{$s}%")
                  ->orWhere('isbn', 'like', "%{$s}%");
            });
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['available']) && $filters['available']) {
            $query->where('available_copies', '>', 0);
        }

        return $query->orderBy('title')->paginate($perPage);
    }

    public function createBook(array $data): Book
    {
        return Book::create(array_merge($data, [
            'school_id'        => app('current_school_id'),
            'available_copies' => $data['available_copies'] ?? $data['total_copies'],
        ]));
    }

    public function findBook(int $id): Book
    {
        return Book::findOrFail($id);
    }

    public function updateBook(Book $book, array $data): Book
    {
        if (isset($data['total_copies'])) {
            $loaned = $book->total_copies - $book->available_copies;
            $data['available_copies'] = max(0, $data['total_copies'] - $loaned);
        }

        $book->update($data);
        return $book->fresh();
    }

    public function deleteBook(Book $book): void
    {
        $active = $book->loans()->where('status', 'active')->count();
        if ($active > 0) {
            throw ValidationException::withMessages([
                'book' => __('Library::library.cannot_delete_active_loans'),
            ]);
        }

        $book->delete();
    }

    // ── Loans ─────────────────────────────────────────────────────────────────

    public function listLoans(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = BookLoan::with('book', 'borrower:id,name');

        foreach (['status', 'borrower_id', 'book_id'] as $key) {
            if (!empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }

        return $query->orderByDesc('loaned_at')->paginate($perPage);
    }

    public function createLoan(array $data): BookLoan
    {
        $book = Book::findOrFail($data['book_id']);

        if ($book->available_copies < 1) {
            throw ValidationException::withMessages([
                'book_id' => __('Library::library.no_copies_available'),
            ]);
        }

        return DB::transaction(function () use ($book, $data) {
            $loan = BookLoan::create(array_merge($data, [
                'school_id' => app('current_school_id'),
                'status'    => 'active',
            ]));

            $book->decrement('available_copies');

            // Fulfil pending reservation if one exists
            BookReservation::where('book_id', $book->id)
                ->where('borrower_id', $data['borrower_id'])
                ->where('status', 'pending')
                ->update(['status' => 'fulfilled']);

            return $loan->load('book', 'borrower:id,name');
        });
    }

    public function returnLoan(BookLoan $loan): BookLoan
    {
        if ($loan->status === 'returned') {
            throw ValidationException::withMessages([
                'loan' => __('Library::library.already_returned'),
            ]);
        }

        return DB::transaction(function () use ($loan) {
            $loan->update([
                'status'      => 'returned',
                'returned_at' => now()->toDateString(),
            ]);

            $loan->book()->increment('available_copies');

            return $loan->fresh(['book', 'borrower:id,name']);
        });
    }

    public function findLoan(int $id): BookLoan
    {
        return BookLoan::with('book', 'borrower:id,name')->findOrFail($id);
    }

    // ── Reservations ──────────────────────────────────────────────────────────

    public function listReservations(array $filters = []): Collection
    {
        $query = BookReservation::with('book', 'borrower:id,name');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['book_id'])) {
            $query->where('book_id', $filters['book_id']);
        }

        return $query->orderByDesc('reserved_at')->get();
    }

    public function createReservation(int $bookId, int $borrowerId): BookReservation
    {
        $existing = BookReservation::where('book_id', $bookId)
            ->where('borrower_id', $borrowerId)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'book_id' => __('Library::library.reservation_exists'),
            ]);
        }

        return BookReservation::create([
            'school_id'   => app('current_school_id'),
            'book_id'     => $bookId,
            'borrower_id' => $borrowerId,
            'status'      => 'pending',
            'expires_at'  => now()->addDays(7),
        ])->load('book', 'borrower:id,name');
    }

    public function cancelReservation(BookReservation $reservation): BookReservation
    {
        $reservation->update(['status' => 'cancelled']);
        return $reservation->fresh();
    }

    // ── Overdue ───────────────────────────────────────────────────────────────

    /**
     * Mark all past-due active loans as overdue. Run via scheduler.
     */
    public function markOverdue(): int
    {
        return BookLoan::where('status', 'active')
            ->where('due_date', '<', now()->toDateString())
            ->update(['status' => 'overdue']);
    }

    // ── Stats ─────────────────────────────────────────────────────────────────

    public function stats(): array
    {
        $schoolId = app('current_school_id');

        return [
            'total_books'        => Book::count(),
            'total_copies'       => Book::sum('total_copies'),
            'available_copies'   => Book::sum('available_copies'),
            'active_loans'       => BookLoan::where('status', 'active')->count(),
            'overdue_loans'      => BookLoan::where('status', 'overdue')->count(),
            'pending_reservations' => BookReservation::where('status', 'pending')->count(),
        ];
    }
}
