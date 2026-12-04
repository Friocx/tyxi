<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'code',
        'stem_hash',
        'domain',
        'subtopic',
        'instruction',
        'question',
        'image_url',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'option_e',
        'correct_answer',
        'explanation',
        'source_file',
        'attempts',
        'correct_count',
        'last_reviewed',
        'flagged_as_error',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'correct_count' => 'integer',
            'last_reviewed' => 'datetime',
            'flagged_as_error' => 'boolean',
        ];
    }
}
