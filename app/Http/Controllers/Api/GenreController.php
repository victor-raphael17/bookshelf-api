<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGenreRequest;
use App\Http\Requests\UpdateGenreRequest;
use App\Http\Resources\GenreResource;
use App\Services\GenreService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class GenreController extends Controller
{
    public function __construct(
        private readonly GenreService $genreService
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return GenreResource::collection($this->genreService->listAll());
    }

    public function store(StoreGenreRequest $request): GenreResource
    {
        $genre = $this->genreService->create($request->validated());

        return new GenreResource($genre);
    }

    public function show(int $id): GenreResource
    {
        return new GenreResource($this->genreService->findById($id));
    }

    public function update(UpdateGenreRequest $request, int $id): GenreResource
    {
        $genre = $this->genreService->update($id, $request->validated());

        return new GenreResource($genre);
    }

    public function destroy(int $id): Response
    {
        $this->genreService->delete($id);

        return response()->noContent();
    }
}
