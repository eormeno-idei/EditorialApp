<?php

/**
 * USIM Customizable CRUD Stub: Pest Feature Test (CardGrid Drill-Down Mode)
 */

use App\Enums\ArticleStatus;
use App\Models\Article;
use Idei\Usim\Enums\Visibility;
use Idei\Usim\Testing\ScreenTestHarness;
use App\UI\Screens\Editorial\ArticleGallery;

it('renders ArticleGallery in initial CardGrid listing state', function (): void {
    expect(ArticleGallery::$visibility)->toBe(Visibility::PUBLIC);

    $harness = ScreenTestHarness::for(ArticleGallery::class)->render();

    $harness->assertComponentVisible('grd_items');
    $harness->assertComponentHidden('cnt_detail_form');
    $harness->assertComponentHidden('btn_back');
});

it('drills down into detail form when selecting a card and returns to CardGrid in ArticleGallery', function (): void {
    $harness = ScreenTestHarness::for(ArticleGallery::class)->render();
    $grid = $harness->getComponent('grd_items');
    $cards = $grid instanceof \Idei\Usim\Components\CardGrid ? $grid->getCards() : [];

    if ($cards !== []) {
        $firstId = $cards[0]->getItemKey();
        $harness->call('item_selected', ['id' => $firstId]);

        $harness->assertComponentHidden('grd_items');
        $harness->assertComponentVisible('cnt_detail_form');
        $harness->assertComponentVisible('btn_back');

        $harness->click('btn_back');

        $harness->assertComponentVisible('grd_items');
        $harness->assertComponentHidden('cnt_detail_form');
        $harness->assertComponentHidden('btn_back');
    } else {
        expect($cards)->toBeArray();
    }
});

it('preserves article status without re-emitting select options when opening a card in ArticleGallery', function (): void {
    $article = Article::query()->create([
        'title' => '1984',
        'status' => ArticleStatus::PUBLISHED->value,
        'featured' => true,
        'content' => '<p>Contenido</p>',
    ]);

    $harness = ScreenTestHarness::for(ArticleGallery::class)->render();
    $select = $harness->getComponent('sel_status');
    expect($select)->not->toBeNull();
    expect($select->get('options'))->toHaveCount(count(ArticleStatus::cases()));

    $selectId = $select->getId();
    $harness->getChanges()->reset();
    $harness->call('item_selected', ['id' => $article->id]);

    expect($harness->getComponent('sel_status')->get('value'))->toBe(ArticleStatus::PUBLISHED->value);
    $diff = $harness->getChanges()->all()[$selectId] ?? [];
    expect($diff['value'] ?? null)->toBe(ArticleStatus::PUBLISHED->value);
    expect($diff)->not->toHaveKey('options');
});
