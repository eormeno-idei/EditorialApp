<?php

declare(strict_types=1);

/**
 * USIM Customizable CRUD Stub: Editable Master-Detail Screen
 */

namespace App\UI\Screens\Editorial;

use App\DTOs\Editorial\ArticleDTO;
use App\Enums\ArticleStatus;
use App\Services\Editorial\ArticleService;
use App\UI\Requests\Editorial\SaveArticleManagerRequest;
use Idei\Usim\Components\Button;
use Idei\Usim\Components\Checkbox;
use Idei\Usim\Components\Container;
use Idei\Usim\Components\Input;
use Idei\Usim\Components\ItemList;
use Idei\Usim\Components\RichText;
use Idei\Usim\Components\Select;
use Idei\Usim\Components\Timer;
use Idei\Usim\Components\Uploader;
use Idei\Usim\Concerns\InteractsWithMasterDetail;
use Idei\Usim\Contracts\MasterDetail\Detailable;
use Idei\Usim\Enums\Visibility;
use Idei\Usim\Screen;

class ArticleManager extends Screen
{
    use InteractsWithMasterDetail;

    public static Visibility $visibility = Visibility::AUTHENTICATED;

    public static ?string $layout = 'workbench';

    protected ItemList $lst_items;

    protected Container $cnt_empty_state;

    protected Button $btn_refresh;

    protected Timer $tmr_auto_refresh;

    protected Button $btn_new;

    protected Button $btn_empty_create;

    protected Button $btn_delete;

    protected Button $btn_save;

    protected Button $btn_cancel;

    protected Uploader $upl_cover;

    protected Input $input_title;

    protected Select $sel_status;

    protected Input $input_published_at;

    protected Checkbox $chk_featured;

    protected RichText $rte_content;

    public function __construct(
        protected ArticleService $service,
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

        $this->upl_cover->clear()->existingFile($dto->cover);
        $this->input_title->value((string) $dto->title);
        $this->sel_status->value((string) $dto->status);
        $this->input_published_at->value($dto->publishedAt !== null ? (string) $dto->publishedAt : '');
        $this->chk_featured->checked((bool) $dto->featured);
        $this->rte_content->value((string) $dto->content);
    }

    protected function resetDetailFields(): void
    {
        $this->upl_cover->clear();
        $this->input_title->value('');
        $this->sel_status->value('');
        $this->input_published_at->value('');
        $this->chk_featured->checked(true);
        $this->rte_content->value('');
    }

    protected function clearDetailValidationErrors(): void
    {
        $this->input_title->error(null);
        $this->sel_status->errorMessage(null);
        $this->input_published_at->error(null);
        $this->chk_featured->errorMessage(null);
        $this->rte_content->error(null);
    }

    protected function initializeDetailRelations(): void
    {
        $this->loadSelectOptionsFromEnum($this->sel_status, ArticleStatus::class);
    }

    public function onSaveDetail(SaveArticleManagerRequest $request): void
    {
        $current = $this->state_selected_id !== null
            ? $this->service->findDetail($this->state_selected_id)
            : null;
        $resolved_cover = $this->resolveUploadedImage($this->upl_cover, $request->all(), $current?->cover);

        $this->persistDetailDto($request->toDetailDto($this->state_selected_id, ['cover' => $resolved_cover,]));
    }
}
