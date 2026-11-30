<?php

namespace Klxm\Nav\ExtensionPoint;

use Redaxo\Core\Content\Category;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Whether a category belongs into the navigation of the current page; extensions return `false` to leave it out with
 * its children. Unlike the core's `CategoryPermissionCheck` (permissions, everywhere) it only affects navigations –
 * e.g. klxm/routes leaves out the page trees of other websites, which are reachable but have their own menu.
 *
 *     Extension::register(NavCategoryCheck::class, static fn (NavCategoryCheck $ep): bool
 *         => $ep->subject && !MyDomains::isForeignRoot($ep->category->id));
 *
 * @extends ExtensionPoint<bool>
 */
final class NavCategoryCheck extends ExtensionPoint
{
    public function __construct(
        public readonly Category $category,
        /** Article the navigation is built for (the current one) */
        public readonly int $articleId,
    ) {
        parent::__construct(self::class, true);
    }
}
