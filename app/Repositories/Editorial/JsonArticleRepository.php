<?php

declare(strict_types=1);

/**
 * USIM Customizable CRUD Stub: Flat-File JSON Repository Mock
 */

namespace App\Repositories\Editorial;

use App\DTOs\Editorial\ArticleDTO;
use App\Contracts\Repositories\Editorial\ArticleRepositoryInterface;
use Illuminate\Support\Facades\File;

class JsonArticleRepository implements ArticleRepositoryInterface
{
    protected string $filePath;

    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath ?? storage_path('app/usim/articles.json');
    }

    /**
     * @return list<ArticleDTO>
     */
    public function all(): array
    {
        return array_map(
            static fn (array $row): ArticleDTO => ArticleDTO::fromArray($row),
            $this->readRows()
        );
    }

    public function find(int|string $id): ?ArticleDTO
    {
        $target = (string) $id;

        foreach ($this->readRows() as $row) {
            $rowId = $row['id'] ?? null;
            if ((is_int($rowId) || is_string($rowId)) && (string) $rowId === $target) {
                return ArticleDTO::fromArray($row);
            }
        }

        return null;
    }

    public function create(ArticleDTO $dto): ArticleDTO
    {
        $rows = $this->readRows();
        $assigned = $dto->withId($dto->id ?? $this->nextId($rows));
        $rows[] = $assigned->toArray();
        $this->writeRows($rows);

        return $assigned;
    }

    public function update(int|string $id, ArticleDTO $dto): ?ArticleDTO
    {
        $rows = $this->readRows();
        $target = (string) $id;

        foreach ($rows as $index => $row) {
            $rowId = $row['id'] ?? null;
            if ((is_int($rowId) || is_string($rowId)) && (string) $rowId === $target) {
                $updated = $dto->withId($id);
                $rows[$index] = $updated->toArray();
                $this->writeRows($rows);

                return $updated;
            }
        }

        return null;
    }

    public function delete(int|string $id): bool
    {
        $rows = $this->readRows();
        $target = (string) $id;
        $filtered = array_values(array_filter(
            $rows,
            static function (array $row) use ($target): bool {
                $rowId = $row['id'] ?? null;

                return ! ((is_int($rowId) || is_string($rowId)) && (string) $rowId === $target);
            }
        ));

        if (count($filtered) === count($rows)) {
            return false;
        }

        $this->writeRows($filtered);

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function readRows(): array
    {
        if (! File::exists($this->filePath)) {
            $seed = $this->seedRows();
            $this->writeRows($seed);

            return $seed;
        }

        $decoded = json_decode((string) File::get($this->filePath), true);
        if (! is_array($decoded)) {
            return [];
        }

        /** @var list<array<string, mixed>> $normalized */
        $normalized = array_values(array_filter($decoded, static fn (mixed $item): bool => is_array($item)));

        return $normalized;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function writeRows(array $rows): void
    {
        $directory = dirname($this->filePath);
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        File::put($this->filePath, (string) json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function nextId(array $rows): int
    {
        $max = 0;
        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            if (is_numeric($id) && (int) $id > $max) {
                $max = (int) $id;
            }
        }

        return $max + 1;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function seedRows(): array
    {
        return [
            ['id' => 1, 'cover' => null, 'title' => 'Title 1', 'status' => '', 'publishedAt' => '2026-01-10', 'featured' => true, 'content' => '<p>Content 1</p>'],
            ['id' => 2, 'cover' => null, 'title' => 'Title 2', 'status' => '', 'publishedAt' => '2026-01-11', 'featured' => false, 'content' => '<p>Content 2</p>'],
            ['id' => 3, 'cover' => null, 'title' => 'Title 3', 'status' => '', 'publishedAt' => '2026-01-12', 'featured' => true, 'content' => '<p>Content 3</p>'],
        ];
    }
}
