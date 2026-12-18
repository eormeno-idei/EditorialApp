<?php

declare(strict_types=1);

/**
 * USIM Customizable CRUD Stub: Domain Service implementing USIM Master-Detail, CardGrid & Table Contracts
 */

namespace App\Services\Editorial;

use App\Repositories\Editorial\JsonArticleRepository;
use App\DTOs\Editorial\ArticleDTO;
use App\Contracts\Repositories\Editorial\ArticleRepositoryInterface;
use Idei\Usim\Contracts\CardGrid\CardListable;
use Idei\Usim\Contracts\ItemList\Listable;
use Idei\Usim\Contracts\MasterDetail\CreatableDetail;
use Idei\Usim\Contracts\MasterDetail\DeletableDetail;
use Idei\Usim\Contracts\MasterDetail\Detailable;
use Idei\Usim\Contracts\MasterDetail\UpdatableDetail;
use Idei\Usim\Contracts\Table\TableListable;
use Idei\Usim\DTOs\CardItemDTO;
use Idei\Usim\DTOs\CardPageResult;
use Idei\Usim\DTOs\CardQuery;
use Idei\Usim\DTOs\ListItemDTO;
use Idei\Usim\DTOs\TablePageResult;
use Idei\Usim\DTOs\TableQuery;
use Idei\Usim\Enums\Style;
use Illuminate\Support\Collection;

/**
 * @implements Detailable<ArticleDTO>
 * @implements CreatableDetail<ArticleDTO>
 * @implements UpdatableDetail<ArticleDTO>
 */
class ArticleService implements CardListable, CreatableDetail, DeletableDetail, Detailable, Listable, TableListable, UpdatableDetail
{
    protected ArticleRepositoryInterface $repository;

    public function __construct(?ArticleRepositoryInterface $repository = null)
    {
        $this->repository = $repository ?? (
            app()->bound(ArticleRepositoryInterface::class)
                ? app(ArticleRepositoryInterface::class)
                : new JsonArticleRepository
        );
    }

    /**
     * @param  array<string, mixed>  $context
     * @return Collection<int, ListItemDTO>
     */
    public function list(string $search = '', array $context = []): Collection
    {
        $items = collect($this->repository->all())
            ->map(fn (ArticleDTO $dto): ListItemDTO => $this->toListItem($dto));

        $term = mb_strtolower(trim($search));
        if ($term === '') {
            return $items->values();
        }

        return $items->filter(static function (ListItemDTO $item) use ($term): bool {
            $haystack = mb_strtolower($item->label.' '.($item->subtitle ?? '').' '.($item->badge ?? ''));

            return str_contains($haystack, $term);
        })->values();
    }

    public function query(CardQuery $query): CardPageResult
    {
        $items = collect($this->repository->all())
            ->map(fn (ArticleDTO $dto): CardItemDTO => $this->toCardItem($dto));

        $term = mb_strtolower(trim($query->search ?? ''));
        if ($term !== '') {
            $items = $items->filter(static function (CardItemDTO $item) use ($term): bool {
                $haystack = mb_strtolower($item->title.' '.($item->subtitle ?? '').' '.($item->badge ?? ''));

                return str_contains($haystack, $term);
            })->values();
        }

        return CardPageResult::fromCollection($items, $query);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function tableColumns(): array
    {
        return [
            'title' => ['label' => 'Title', 'sort_by' => 'title'],
            'status' => ['label' => 'Status', 'sort_by' => 'status'],
            'published_at' => ['label' => 'Published At', 'sort_by' => 'published_at'],
            'featured' => ['label' => 'Featured', 'sort_by' => 'featured'],
        ];
    }

    public function queryTable(TableQuery $query): TablePageResult
    {
        $rows = array_values(array_map(
            fn (ArticleDTO $dto): array => $this->toTableRow($dto),
            $this->repository->all()
        ));

        return TablePageResult::fromRows($rows, $query);
    }

    public function findDetail(int|string $id): ?ArticleDTO
    {
        return $this->repository->find($id);
    }

    public function createDetail(object $dto): ArticleDTO
    {
        if (! ($dto instanceof ArticleDTO)) {
            throw new \InvalidArgumentException('Expected instance of '.ArticleDTO::class);
        }

        return $this->repository->create($dto);
    }

    public function updateDetail(int|string $id, object $dto): ?ArticleDTO
    {
        if (! ($dto instanceof ArticleDTO)) {
            throw new \InvalidArgumentException('Expected instance of '.ArticleDTO::class);
        }

        return $this->repository->update($id, $dto);
    }

    public function deleteDetail(int|string $id): bool
    {
        return $this->repository->delete($id);
    }

    protected function toListItem(ArticleDTO $dto): ListItemDTO
    {
        return ListItemDTO::make(
            id: $dto->id ?? 0,
            label: ($dto->title !== '' ? $dto->title : ('#'.($dto->id ?? ''))),
            subtitle: (($dto->publishedAt !== null && $dto->publishedAt !== '') ? $dto->publishedAt : null),
            badge: $dto->featured ? 'Active' : 'Inactive',
            badgeStyle: $dto->featured ? Style::SUCCESS : Style::SECONDARY,
        );
    }

    protected function toCardItem(ArticleDTO $dto): CardItemDTO
    {
        return CardItemDTO::make(
            id: $dto->id ?? 0,
            title: ($dto->title !== '' ? $dto->title : ('#'.($dto->id ?? ''))),
            subtitle: (($dto->publishedAt !== null && $dto->publishedAt !== '') ? $dto->publishedAt : null),
            image: $dto->cover,
            imageStorage: 'uploads/images',
            badge: $dto->featured ? 'Active' : 'Inactive',
            badgeStyle: $dto->featured ? Style::SUCCESS : Style::SECONDARY,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function toTableRow(ArticleDTO $dto): array
    {
        return [
            '_model_id' => $dto->id ?? 0,
            'title' => (string) $dto->title,
            'status' => (string) $dto->status,
            'published_at' => ($dto->publishedAt !== null && $dto->publishedAt !== '' ? (string) $dto->publishedAt : '—'),
            'featured' => $dto->featured ? 'Active' : 'Inactive',
        ];
    }
}
