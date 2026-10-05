<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Book extends Model
{
    protected $attributes = ['status' => 'to_read'];

    protected $fillable = [
        'genre_id',
        'title',
        'author',
        'pages',
        'status',
        'rating',
    ];

    protected function casts(): array
    {
        return [
            'genre_id' => 'integer',
            'pages' => 'integer',
            'rating' => 'integer',
        ];
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }
}
