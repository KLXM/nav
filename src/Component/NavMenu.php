<?php

namespace Klxm\Nav\Component;

use Klxm\Nav\Nav;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Simple output of a menu as a nested list: `<nav><ul>…</ul></nav>`, the current item with `aria-current="page"`.
 * For anything else use {@see Nav::walk()} with your own markup.
 *
 *     echo new NavMenu(new Nav(depth: 1), label: 'Hauptmenü')->render();
 *
 * The markup is in NavMenu.view.php – a project replaces it with
 * `ViewResolver::override(NavMenu::class, __DIR__ . '/views/menu.php')`.
 */
final class NavMenu implements Renderable
{
    use RendersView;

    public function __construct(
        public Nav $nav,
        /** Accessible name of the `<nav>` */
        public string $label = '',
        /** Class of the items in the current path */
        public string $activeClass = 'active',
        public string $class = '',
    ) {}
}
