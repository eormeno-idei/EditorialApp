<?php

declare(strict_types=1);

/**
 * USIM Customizable CRUD Stub: Immutable Domain DTO
 */

namespace App\DTOs\Editorial;

use App\Enums\ArticleStatus;
use Idei\Usim\Attributes\Crud\CrudField;
use Illuminate\Contracts\Support\Arrayable;

/**
 * @implements Arrayable<string, mixed>
 */
final readonly class ArticleDTO implements Arrayable
{
    public function __construct(
        public int|string|null $id = null,
        #[CrudField(type: 'image', aspect: '16:9')]
        public ?string $cover = null,
        public string $title = '',
        #[CrudField(type: 'enum', enum: ArticleStatus::class)]
        public string $status = '',
        #[CrudField(type: 'date')]
        public ?string $publishedAt = null,
        public bool $featured = true,
        #[CrudField(type: 'richtext')]
        public string $content = '',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) && (is_int($data['id']) || is_string($data['id'])) ? $data['id'] : null,
            cover: isset($data['cover']) && is_scalar($data['cover']) && (string) $data['cover'] !== '' ? (string) $data['cover'] : null,
            title: isset($data['title']) && is_scalar($data['title']) ? (string) $data['title'] : '',
            status: isset($data['status']) && is_scalar($data['status']) ? (string) $data['status'] : '',
            publishedAt: isset($data['publishedAt']) && is_scalar($data['publishedAt']) && (string) $data['publishedAt'] !== '' ? (string) $data['publishedAt'] : null,
            featured: (bool) ($data['featured'] ?? true),
            content: isset($data['content']) && is_scalar($data['content']) ? (string) $data['content'] : '',
        );
    }

    public function withId(int|string $id): self
    {
        return new self(
            id: $id,
            cover: $this->cover,
            title: $this->title,
            status: $this->status,
            publishedAt: $this->publishedAt,
            featured: $this->featured,
            content: $this->content,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'cover' => $this->cover,
            'title' => $this->title,
            'status' => $this->status,
            'publishedAt' => $this->publishedAt,
            'featured' => $this->featured,
            'content' => $this->content,
        ];
    }
}
