<?php

use App\Models\Book;
use App\Models\Genre;
use App\Services\BookService;
use Illuminate\Support\Facades\DB;

test('the root and health endpoints are available', function () {
    $this->get('/')->assertOk()->assertExactJson(['message' => 'Bookshelf API']);
    $this->get('/up')->assertOk();
});

test('missing and malformed identifiers return JSON for every item operation', function (string $resource, string $id) {
    foreach (['GET', 'PUT', 'PATCH', 'DELETE'] as $method) {
        // No Accept header: API failures must still use JSON.
        $this->call($method, "/api/{$resource}/{$id}")
            ->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }
})->with(['genres', 'books'])->with(['999', 'abc', '-1', '1.5', '999999999999999999999999']);

test('validation errors use JSON even without an Accept header', function () {
    $this->post('/api/genres', [])->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/json')->assertJsonValidationErrors('name');
});

test('seeding is repeatable and preserves the documented sample library', function () {
    $this->seed();
    $this->seed();

    $this->assertDatabaseCount('genres', 4);
    $this->assertDatabaseCount('books', 12);
    $this->assertDatabaseCount('users', 0);
    expect(Book::where('status', 'reading')->count())->toBe(3);
    expect(Genre::where('name', 'Fantasy')->first()->books()->count())->toBe(3);

    $this->getJson('/api/books')->assertOk()->assertJsonCount(12, 'data')
        ->assertJsonPath('data.0.title', 'The Hobbit')
        ->assertJsonPath('data.0.genre.name', 'Fantasy')
        ->assertJsonPath('data.3.genre.name', 'Science Fiction');
});

test('listing books loads their genres in two queries', function () {
    $this->seed();
    DB::enableQueryLog();
    DB::flushQueryLog();

    try {
        $books = app(BookService::class)->listAll();
        foreach ($books as $book) {
            expect($book->genre->name)->toBeString();
        }
        expect(DB::getQueryLog())->toHaveCount(2);
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }
});
