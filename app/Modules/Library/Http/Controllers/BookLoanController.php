<?php

namespace App\Modules\Library\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Library\Http\Requests\StoreLoanRequest;
use App\Modules\Library\Models\BookLoan;
use App\Modules\Library\Services\LibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookLoanController extends Controller
{
    public function __construct(private readonly LibraryService $service) {}

    public function index(Request $request): JsonResponse
    {
        $loans = $this->service->listLoans(
            $request->only('status', 'borrower_id', 'book_id'),
            (int) $request->input('per_page', 15)
        );

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $loans,
        ]);
    }

    public function store(StoreLoanRequest $request): JsonResponse
    {
        $loan = $this->service->createLoan($request->validated());

        return response()->json([
            'status' => ['code' => 201, 'message' => __('Library::library.loan_created')],
            'data'   => $loan,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $loan = $this->service->findLoan($id);

        return response()->json([
            'status' => ['code' => 200, 'message' => 'OK'],
            'data'   => $loan,
        ]);
    }

    public function return(int $id): JsonResponse
    {
        $loan    = $this->service->findLoan($id);
        $updated = $this->service->returnLoan($loan);

        return response()->json([
            'status' => ['code' => 200, 'message' => __('Library::library.book_returned')],
            'data'   => $updated,
        ]);
    }
}
