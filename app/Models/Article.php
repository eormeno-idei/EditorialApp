<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $cover
 * @property string $title
 * @property string $status
 * @property string|null $published_at
 * @property bool $featured
 * @property string $content
 */
class Article extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'cover',
        'title',
        'status',
        'published_at',
        'featured',
        'content',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
        ];
    }
}
