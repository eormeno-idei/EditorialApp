<?php

/**
 * USIM Customizable CRUD Stub: Pest Feature Test (Table Drill-Down Mode)
 */

use App\Enums\ArticleStatus;
use App\Models\Article;
use Idei\Usim\Enums\Visibility;
use Idei\Usim\Testing\ScreenTestHarness;
use App\UI\Screens\Editorial\ArticleTable;

it('renders ArticleTable in initial Table listing state', function (): void {
    expect(ArticleTable::$visibility)->toBe(Visibility::AUTHENTICATED);

    $harness = ScreenTestHarness::for(ArticleTable::class)->render();

    $harness->assertComponentVisible('tbl_items');
    $harness->assertComponentHidden('cnt_detail_form');
    $harness->assertComponentHidden('btn_back');
});

it('drills down into detail form when clicking a table row and returns to Table in ArticleTable', function (): void {
    $harness = ScreenTestHarness::for(ArticleTable::class)->render();
    $table = $harness->getComponent('tbl_items');
    $model = $table instanceof \Idei\Usim\Components\Table ? $table->getModel() : null;
    $rows = $model !== null ? $model->getPageData() : [];

    if (isset($rows[0]['_model_id'])) {
        $firstId = $rows[0]['_model_id'];
        $harness->call('item_selected', ['model_id' => $firstId]);

        $harness->assertComponentHidden('tbl_items');
        $harness->assertComponentVisible('cnt_detail_form');
        $harness->assertComponentVisible('btn_back');

        $harness->click('btn_back');

        $harness->assertComponentVisible('tbl_items');
        $harness->assertComponentHidden('cnt_detail_form');
        $harness->assertComponentHidden('btn_back');
    } else {
        expect($rows)->toBeArray();
    }
});

it('switches ArticleTable to creation mode when clicking new button', function (): void {
    $harness = ScreenTestHarness::for(ArticleTable::class)->render();

    $harness->click('btn_new');

    $harness->assertComponentHidden('tbl_items');
    $harness->assertComponentVisible('cnt_detail_form');
    $harness->assertComponentVisible('btn_back');
});

it('preserves article status without re-emitting select options when selecting a row in ArticleTable', function (): void {
    $article = Article::query()->create([
        'title' => 'Don Quijote',
        'status' => ArticleStatus::PUBLISHED->value,
        'featured' => false,
        'content' => '<p>Contenido</p>',
    ]);

    $harness = ScreenTestHarness::for(ArticleTable::class)->render();
    $select = $harness->getComponent('sel_status');
    expect($select)->not->toBeNull();
    expect($select->get('options'))->toHaveCount(count(ArticleStatus::cases()));

    $selectId = $select->getId();
    $harness->getChanges()->reset();
    $harness->call('item_selected', ['model_id' => $article->id]);

    expect($harness->getComponent('sel_status')->get('value'))->toBe(ArticleStatus::PUBLISHED->value);
    $diff = $harness->getChanges()->all()[$selectId] ?? [];
    expect($diff['value'] ?? null)->toBe(ArticleStatus::PUBLISHED->value);
    expect($diff)->not->toHaveKey('options');
});
