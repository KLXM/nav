<?php

namespace Klxm\Nav\Component;

use Klxm\Nav\Nav;
use Klxm\Nav\NavCrumb;
use Redaxo\Core\Content\Category;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Simple output of the breadcrumb as `<nav><ol>…</ol></nav>`, the last item with `aria-current="page"`, on request with
 * schema.org JSON-LD. For anything else use {@see Nav::breadcrumb()} with your own markup.
 *
 *     echo new NavBreadcrumb(new Nav(), label: 'Sie sind hier', jsonLd: true)->render();
 *
 * The markup is in NavBreadcrumb.view.php – replaceable with `ViewResolver::override()`.
 */
final class NavBreadcrumb implements Renderable
{
    use RendersView;

    /** @var list<NavCrumb> */
    public array $items;

    /** @param list<NavCrumb> $append own items at the end, e.g. the record of a detail page */
    public function __construct(
        public Nav $nav,
        public string $label = '',
        public bool $jsonLd = false,
        public string $class = '',
        public Category|int|null $category = null,
        public array $append = [],
    ) {
        $this->items = $nav->breadcrumb($category, ...$append);
    }
}
