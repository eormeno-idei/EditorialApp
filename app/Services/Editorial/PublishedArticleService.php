<?php

namespace App\Services\Editorial;

use App\Contracts\Repositories\Editorial\ArticleRepositoryInterface;
use App\DTOs\Editorial\ArticleDTO;
use App\Enums\ArticleStatus;
use App\Repositories\Editorial\JsonArticleRepository;
use Idei\Usim\Contracts\CardGrid\CardListable;
use Idei\Usim\Contracts\ItemList\Listable;
use Idei\Usim\Contracts\MasterDetail\Detailable;
use Idei\Usim\DTOs\CardItemDTO;
use Idei\Usim\DTOs\CardPageResult;
use Idei\Usim\DTOs\CardQuery;
use Idei\Usim\DTOs\ListItemDTO;
use Idei\Usim\Enums\Style;
use Illuminate\Support\Collection;

/**
 * Servicio público de solo lectura para artículos publicados (ISP).
 *
 * Implementa únicamente Listable, CardListable y Detailable:
 * al omitir los contratos de escritura, `usim:crud` genera automáticamente
 * una galería read-only segura para invitados y usuarios autenticados.
 *
 * @implements Detailable<ArticleDTO>
 */
class PublishedArticleService implements CardListable, Detailable, Listable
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
        $items = collect($this->publishedArticles())
            ->map(fn (ArticleDTO $dto): ListItemDTO => ListItemDTO::make(
                id: $dto->id ?? 0,
                label: $dto->title,
                subtitle: $dto->publishedAt,
                badge: $dto->featured ? 'Destacado' : null,
                badgeStyle: $dto->featured ? Style::WARNING : Style::DEFAULT,
            ));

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
        $items = collect($this->publishedArticles())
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

    public function findDetail(int|string $id): ?ArticleDTO
    {
        $article = $this->repository->find($id);

        if ($article === null || $article->status !== ArticleStatus::PUBLISHED->value) {
            return null;
        }

        return $article;
    }

    /**
     * Filtra solo artículos publicados y ubica los destacados en la parte superior.
     *
     * @return list<ArticleDTO>
     */
    protected function publishedArticles(): array
    {
        $published = array_values(array_filter(
            $this->repository->all(),
            static fn (ArticleDTO $dto): bool => $dto->status === ArticleStatus::PUBLISHED->value,
        ));

        usort($published, static function (ArticleDTO $a, ArticleDTO $b): int {
            if ($a->featured !== $b->featured) {
                return $b->featured <=> $a->featured;
            }

            return strcmp((string) ($b->publishedAt ?? ''), (string) ($a->publishedAt ?? ''));
        });

        return $published;
    }

    protected function toCardItem(ArticleDTO $dto): CardItemDTO
    {
        $plainExcerpt = trim(strip_tags($dto->content));
        $excerpt = mb_strlen($plainExcerpt) > 120
            ? mb_substr($plainExcerpt, 0, 120).'...'
            : $plainExcerpt;

        return CardItemDTO::make(
            id: $dto->id ?? 0,
            title: $dto->title,
            subtitle: $dto->publishedAt !== null && $dto->publishedAt !== ''
                ? 'Publicado: '.$dto->publishedAt
                : 'Publicado',
            description: $excerpt !== '' ? $excerpt : null,
            image: $dto->cover,
            imageStorage: 'uploads/images',
            badge: $dto->featured ? 'Destacado' : 'Publicado',
            badgeStyle: $dto->featured ? Style::WARNING : Style::SUCCESS,
            featured: $dto->featured,
        );
    }
}
