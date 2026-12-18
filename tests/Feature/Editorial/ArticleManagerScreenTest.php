<?php

/**
 * USIM Customizable CRUD Stub: Pest Feature Test
 */

use App\Enums\ArticleStatus;
use App\Models\Article;
use Idei\Usim\Enums\Visibility;
use Idei\Usim\Testing\ScreenTestHarness;
use App\UI\Screens\Editorial\ArticleManager;

it('renders ArticleManager in initial empty master-detail state', function (): void {
    expect(ArticleManager::$visibility)->toBe(Visibility::AUTHENTICATED);

    $harness = ScreenTestHarness::for(ArticleManager::class)->render();

    $harness->assertComponentVisible('cnt_empty_state');
    $harness->assertComponentHidden('cnt_detail_form');
    $harness->assertHasComponent('lst_items');
});

it('hydrates detail panel when selecting an item in ArticleManager', function (): void {
    $harness = ScreenTestHarness::for(ArticleManager::class)->render();
    $list = $harness->getComponent('lst_items');
    $items = method_exists($list, 'get') ? $list->get('items') : [];

    if (is_array($items) && isset($items[0]['id'])) {
        $firstId = $items[0]['id'];
        $harness->call('item_selected', ['selected' => [$firstId]]);

        $harness->assertComponentHidden('cnt_empty_state');
        $harness->assertComponentVisible('cnt_detail_form');
    } else {
        expect($items)->toBeArray();
    }
});

it('switches ArticleManager to creation mode when clicking new button', function (): void {
    $harness = ScreenTestHarness::for(ArticleManager::class)->render();

    $harness->click('btn_new');

    $harness->assertComponentHidden('cnt_empty_state');
    $harness->assertComponentVisible('cnt_detail_form');
});

it('preserves article status without re-emitting select options when selecting an item to edit', function (): void {
    $article = Article::query()->create([
        'title' => 'El Principito',
        'status' => ArticleStatus::PUBLISHED->value,
        'featured' => true,
        'content' => '<p>Contenido</p>',
    ]);

    $harness = ScreenTestHarness::for(ArticleManager::class)->render();
    $select = $harness->getComponent('sel_status');
    expect($select)->not->toBeNull();
    expect($select->get('options'))->toHaveCount(count(ArticleStatus::cases()));

    $selectId = $select->getId();
    $harness->getChanges()->reset();
    $harness->call('item_selected', ['selected' => [$article->id]]);

    expect($harness->getComponent('sel_status')->get('value'))->toBe(ArticleStatus::PUBLISHED->value);
    $diff = $harness->getChanges()->all()[$selectId] ?? [];
    expect($diff['value'] ?? null)->toBe(ArticleStatus::PUBLISHED->value);
    expect($diff)->not->toHaveKey('options');
});
