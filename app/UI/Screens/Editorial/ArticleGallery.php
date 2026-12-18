<?php

declare(strict_types=1);

/**
 * USIM Customizable CRUD Stub: Read-Only Master-Detail Explorer Screen
 */

namespace App\UI\Screens\Editorial;

use App\DTOs\Editorial\ArticleDTO;
use App\Enums\ArticleStatus;
use App\Services\Editorial\PublishedArticleService;
use Idei\Usim\Components\Button;
use Idei\Usim\Components\CardGrid;
use Idei\Usim\Components\Checkbox;
use Idei\Usim\Components\Image;
use Idei\Usim\Components\Input;
use Idei\Usim\Components\RichText;
use Idei\Usim\Components\Select;
use Idei\Usim\Components\Timer;
use Idei\Usim\Concerns\InteractsWithMasterDetail;
use Idei\Usim\Contracts\MasterDetail\Detailable;
use Idei\Usim\Enums\Visibility;
use Idei\Usim\Screen;

class ArticleGallery extends Screen
{
    use InteractsWithMasterDetail;

    public static Visibility $visibility = Visibility::PUBLIC;

    public static ?string $layout = 'workbench';

    protected CardGrid $grd_items;

    protected Button $btn_back;

    protected Button $btn_refresh;

    protected Timer $tmr_auto_refresh;

    protected Image $img_cover;

    protected Input $input_title;

    protected Select $sel_status;

    protected Input $input_published_at;

    protected Checkbox $chk_featured;

    protected RichText $rte_content;

    public function __construct(
        protected PublishedArticleService $service,
    ) {
        parent::__construct();
    }

    protected function detailService(): Detailable
    {
        return $this->service;
    }

    protected function hydrateDetailFields(object $dto): void
    {
        if (! ($dto instanceof ArticleDTO)) {
            return;
        }

        $this->img_cover->placeholderId('cover-'.($dto->id ?? 'preview'))->src((string) ($dto->cover ?? ''));
        $this->input_title->value((string) $dto->title);
        $this->sel_status->value((string) $dto->status);
        $this->input_published_at->value($dto->publishedAt !== null ? (string) $dto->publishedAt : '');
        $this->chk_featured->checked((bool) $dto->featured);
        $this->rte_content->value((string) $dto->content);
    }

    protected function initializeDetailRelations(): void
    {
        $this->loadSelectOptionsFromEnum($this->sel_status, ArticleStatus::class);
    }
}
