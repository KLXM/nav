<?php

use Klxm\Nav\Component\NavMenu;
use Klxm\Nav\NavItem;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

return static function (NavMenu $menu): void {
    $html = $menu->nav->walk(static fn (NavItem $item, Closure $children): string => '<li' . ($item->active ? ' class="' . escape($menu->activeClass) . '"' : '') . '>'
        . '<a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '')
        . ('' !== $item->target ? ' target="' . escape($item->target) . '" rel="noopener"' : '') . '>' . escape($item->label) . '</a>'
        . ($item->hasChildren() ? '<ul>' . $children() . '</ul>' : '')
        . '</li>');
    if ('' === $html) {
        return;
    } ?>
    <nav <?= new HtmlAttributes(['class' => '' !== $menu->class ? [$menu->class] : [], 'aria-label' => '' !== $menu->label ? $menu->label : null]) ?>>
        <ul><?= $html ?></ul>
    </nav>
<?php };
