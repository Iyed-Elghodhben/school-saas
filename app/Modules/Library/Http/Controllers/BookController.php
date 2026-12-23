<?php

namespace App\Modules\Library\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Library\Http\Requests\StoreBookRequest;
use App\Modules\Library\Http\Requests\UpdateBookRequest;
use App\Modules\Library\Models\Book;
use App\Modules\Library\Services\LibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private readonly LibraryService $service) {}

    public function index(Request $request): JsonResponse
    {
        $books = $this->service->listBooks(
            $request->only('search', 'category', 'available'),
            (int) $request->input('per_page', 15)
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $books,
        ]);
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->service->createBook($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => __('Library::library.book_created')],
            'data'   => $book,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $book = $this->service->findBook($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $book,
        ]);
    }

    public function update(UpdateBookRequest $request, int $id): JsonResponse
    {
        $book    = $this->service->findBook($id);
        $updated = $this->service->updateBook($book, $request->validated());

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Library::library.book_updated')],
            'data'   => $updated,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $book = $this->service->findBook($id);
        $this->service->deleteBook($book);

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Library::library.book_deleted')],
            'data'   => null,
        ]);
    }

    public function stats(): JsonResponse
    {
        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $this->service->stats(),
        ]);
    }
}
