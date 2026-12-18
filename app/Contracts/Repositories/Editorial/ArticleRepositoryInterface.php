<?php

declare(strict_types=1);

/**
 * USIM Customizable CRUD Stub: Eloquent-agnostic Repository Contract
 */

namespace App\Contracts\Repositories\Editorial;

use App\DTOs\Editorial\ArticleDTO;

interface ArticleRepositoryInterface
{
    /**
     * @return list<ArticleDTO>
     */
    public function all(): array;

    public function find(int|string $id): ?ArticleDTO;

    public function create(ArticleDTO $dto): ArticleDTO;

    public function update(int|string $id, ArticleDTO $dto): ?ArticleDTO;

    public function delete(int|string $id): bool;
}
