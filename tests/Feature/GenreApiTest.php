<?php

use App\Models\Book;
use App\Models\Genre;

test('genres support the complete CRUD lifecycle', function () {
    $created = $this->postJson('/api/genres', ['name' => 'Horror'])
        ->assertCreated()->assertJsonPath('data.description', null)
        ->assertJsonStructure(['data' => ['id', 'name', 'description', 'created_at', 'updated_at']]);
    $id = $created->json('data.id');

    $this->getJson('/api/genres')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/genres/{$id}")->assertOk()->assertExactJson($created->json());
    $this->putJson("/api/genres/{$id}", ['description' => 'Gothic stories'])
        ->assertOk()->assertJsonPath('data.name', 'Horror')
        ->assertJsonPath('data.description', 'Gothic stories');
    $this->patchJson("/api/genres/{$id}", ['description' => null])
        ->assertOk()->assertJsonPath('data.description', null);

    $this->deleteJson("/api/genres/{$id}")->assertNoContent();
    $this->getJson("/api/genres/{$id}")->assertNotFound();
    $this->assertDatabaseMissing('genres', ['id' => $id]);
});

test('deleting a genre cascades only to its own books', function () {
    $genre = Genre::create(['name' => 'Horror']);
    $other = Genre::create(['name' => 'Fantasy']);
    $deleted = Book::create(['genre_id' => $genre->id, 'title' => 'Dracula', 'author' => 'Bram Stoker']);
    $retained = Book::create(['genre_id' => $other->id, 'title' => 'The Hobbit', 'author' => 'J.R.R. Tolkien']);

    $this->deleteJson("/api/genres/{$genre->id}")->assertNoContent();

    $this->assertDatabaseMissing('books', ['id' => $deleted->id]);
    $this->assertDatabaseHas('books', ['id' => $retained->id]);
    $this->assertDatabaseHas('genres', ['id' => $other->id]);
});

test('invalid genre fields fail on create and update', function (string $field, mixed $value) {
    $genre = Genre::create(['name' => 'Horror']);

    $this->postJson('/api/genres', array_replace(['name' => 'Fantasy'], [$field => $value]))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->patchJson("/api/genres/{$genre->id}", [$field => $value])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('genres', 1);
    $this->assertDatabaseHas('genres', ['id' => $genre->id, 'name' => 'Horror']);
})->with([
    'null name' => ['name', null],
    'blank name' => ['name', '   '],
    'long name' => ['name', str_repeat('a', 256)],
    'array name' => ['name', []],
    'array description' => ['description', []],
    'long description' => ['description', str_repeat('a', 16001)],
]);

test('an empty genre creation reports a required name', function () {
    $this->postJson('/api/genres', [])->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->assertDatabaseCount('genres', 0);
});
