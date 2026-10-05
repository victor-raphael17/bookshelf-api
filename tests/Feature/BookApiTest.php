<?php

use App\Models\Book;
use App\Models\Genre;

beforeEach(function () {
    $this->genre = Genre::create(['name' => 'Fantasy']);
    $this->bookData = [
        'genre_id' => $this->genre->id,
        'title' => 'The Hobbit',
        'author' => 'J.R.R. Tolkien',
    ];
});

test('books support the complete CRUD lifecycle with a consistent resource', function () {
    $created = $this->postJson('/api/books', $this->bookData)
        ->assertCreated()
        ->assertJsonPath('data.status', 'to_read')
        ->assertJsonPath('data.pages', null)
        ->assertJsonPath('data.rating', null)
        ->assertJsonPath('data.genre.id', $this->genre->id)
        ->assertJsonMissingPath('data.genre_id')
        ->assertJsonStructure(['data' => [
            'id', 'title', 'author', 'pages', 'status', 'rating',
            'genre' => ['id', 'name', 'description', 'created_at', 'updated_at'],
            'created_at', 'updated_at',
        ]]);

    $id = $created->json('data.id');
    $this->getJson('/api/books')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/books/{$id}")->assertOk()->assertExactJson($created->json());

    $this->putJson("/api/books/{$id}", ['status' => 'finished', 'rating' => 5])
        ->assertOk()
        ->assertJsonPath('data.title', 'The Hobbit')
        ->assertJsonPath('data.status', 'finished')
        ->assertJsonPath('data.rating', 5)
        ->assertJsonPath('data.genre.id', $this->genre->id);

    $this->deleteJson("/api/books/{$id}")->assertNoContent();
    $this->getJson("/api/books/{$id}")->assertNotFound();
    $this->assertDatabaseMissing('books', ['id' => $id]);
});

test('a partial update reloads a changed genre and can clear optional fields', function () {
    $book = Book::create($this->bookData + ['pages' => 310, 'rating' => 5]);
    $genre = Genre::create(['name' => 'Adventure']);

    $this->patchJson("/api/books/{$book->id}", [
        'genre_id' => $genre->id,
        'pages' => null,
        'rating' => null,
    ])->assertOk()
        ->assertJsonPath('data.genre.id', $genre->id)
        ->assertJsonPath('data.genre.name', 'Adventure')
        ->assertJsonPath('data.pages', null)
        ->assertJsonPath('data.rating', null)
        ->assertJsonPath('data.title', 'The Hobbit');

    $this->assertDatabaseHas('books', [
        'id' => $book->id, 'genre_id' => $genre->id, 'pages' => null, 'rating' => null,
    ]);
});

test('numeric input is consistently serialized as integers', function () {
    $this->postJson('/api/books', array_replace($this->bookData, [
        'genre_id' => (string) $this->genre->id,
        'pages' => '310',
        'rating' => '5',
    ]))->assertCreated()
        ->assertJsonPath('data.genre.id', $this->genre->id)
        ->assertJsonPath('data.pages', 310)
        ->assertJsonPath('data.rating', 5);
});

test('unvalidated fields cannot choose a book id or its timestamps', function () {
    $this->postJson('/api/books', $this->bookData + [
        'id' => 999,
        'created_at' => '2000-01-01T00:00:00Z',
        'unexpected' => 'ignored',
    ])->assertCreated()->assertJsonMissingPath('data.unexpected');

    $this->assertDatabaseMissing('books', ['id' => 999]);
    expect(Book::first()->created_at->year)->not->toBe(2000);
});

test('invalid book fields fail on both create and update without changing data', function (string $field, mixed $value) {
    $book = Book::create($this->bookData);

    $this->postJson('/api/books', array_replace($this->bookData, [$field => $value]))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->patchJson("/api/books/{$book->id}", [$field => $value])
        ->assertUnprocessable()->assertJsonValidationErrors($field);

    $this->assertDatabaseCount('books', 1);
    $this->assertDatabaseHas('books', $this->bookData + ['status' => 'to_read']);
})->with([
    'missing genre' => ['genre_id', 999],
    'null genre' => ['genre_id', null],
    'fractional genre' => ['genre_id', 1.5],
    'null title' => ['title', null],
    'blank title' => ['title', '   '],
    'long title' => ['title', str_repeat('a', 256)],
    'null author' => ['author', null],
    'array author' => ['author', []],
    'zero pages' => ['pages', 0],
    'negative pages' => ['pages', -1],
    'fractional pages' => ['pages', 1.5],
    'overflowing pages' => ['pages', 2147483648],
    'invalid status' => ['status', 'abandoned'],
    'null status' => ['status', null],
    'array status' => ['status', ['reading']],
    'zero rating' => ['rating', 0],
    'high rating' => ['rating', 6],
    'fractional rating' => ['rating', 3.5],
]);

test('an empty book creation reports every required field', function () {
    $this->postJson('/api/books', [])->assertUnprocessable()
        ->assertJsonValidationErrors(['genre_id', 'title', 'author']);
    $this->assertDatabaseCount('books', 0);
});

test('an update preserves omitted optional fields', function () {
    $book = Book::create($this->bookData + ['pages' => 310, 'rating' => 4]);

    $this->patchJson("/api/books/{$book->id}", ['status' => 'reading'])
        ->assertOk()->assertJsonPath('data.pages', 310)->assertJsonPath('data.rating', 4);
});
