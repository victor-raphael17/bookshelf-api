<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Services\BookService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookController extends Controller
{
    public function __construct(
        private readonly BookService $bookService
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return BookResource::collection($this->bookService->listAll());
    }

    public function store(StoreBookRequest $request): BookResource
    {
        $book = $this->bookService->create($request->validated());

        return new BookResource($book);
    }

    public function show(int $id): BookResource
    {
        return new BookResource($this->bookService->findById($id));
    }

    public function update(UpdateBookRequest $request, int $id): BookResource
    {
        $book = $this->bookService->update($id, $request->validated());

        return new BookResource($book);
    }

    public function destroy(int $id): Response
    {
        $this->bookService->delete($id);

        return response()->noContent();
    }
}
