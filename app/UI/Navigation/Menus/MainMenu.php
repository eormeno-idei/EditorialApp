<?php

// @usim: feature="core", type="navigation"

namespace App\UI\Navigation\Menus;

use Idei\Usim\Navigation\Contracts\MenuProviderInterface;
use Idei\Usim\Navigation\MenuBuilder;

class MainMenu implements MenuProviderInterface
{
    public function build(MenuBuilder $menu): void
    {
        $menu->autoDiscover();

        $menu->separator();
        $menu->action(t('screens.menu.items.about'), 'show_about_info', [], 'info');
    }
}
