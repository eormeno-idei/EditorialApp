<?php

namespace App\Repositories\Editorial;

use App\Contracts\Repositories\Editorial\ArticleRepositoryInterface;
use App\DTOs\Editorial\ArticleDTO;
use App\Models\Article;

class EloquentArticleRepository implements ArticleRepositoryInterface
{
    /**
     * @return list<ArticleDTO>
     */
    public function all(): array
    {
        $items = [];
        foreach (Article::query()->orderByDesc('id')->get() as $model) {
            $items[] = $this->toDto($model);
        }

        return $items;
    }

    public function find(int|string $id): ?ArticleDTO
    {
        $model = Article::query()->find($id);

        return $model instanceof Article ? $this->toDto($model) : null;
    }

    public function create(ArticleDTO $dto): ArticleDTO
    {
        $model = new Article;
        $model->forceFill($this->toAttributes($dto));
        $model->save();

        return $this->toDto($model);
    }

    public function update(int|string $id, ArticleDTO $dto): ?ArticleDTO
    {
        $model = Article::query()->find($id);
        if (! ($model instanceof Article)) {
            return null;
        }

        $model->forceFill($this->toAttributes($dto));
        $model->save();

        return $this->toDto($model);
    }

    public function delete(int|string $id): bool
    {
        $model = Article::query()->find($id);
        if (! ($model instanceof Article)) {
            return false;
        }

        return (bool) $model->delete();
    }

    protected function toDto(Article $model): ArticleDTO
    {
        return new ArticleDTO(
            id: $model->id,
            cover: $model->cover,
            title: (string) $model->title,
            status: (string) $model->status,
            publishedAt: $model->published_at !== null ? (string) $model->published_at : null,
            featured: (bool) $model->featured,
            content: (string) $model->content,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function toAttributes(ArticleDTO $dto): array
    {
        return [
            'cover' => $dto->cover,
            'title' => $dto->title,
            'status' => $dto->status,
            'published_at' => $dto->publishedAt,
            'featured' => $dto->featured,
            'content' => $dto->content,
        ];
    }
}
