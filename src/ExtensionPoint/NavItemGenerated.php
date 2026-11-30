<?php

namespace Klxm\Nav\ExtensionPoint;

use Klxm\Nav\NavItem;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * An item of a category was built: extensions return it with own data or additional (virtual) children.
 *
 *     Extension::register(NavItemGenerated::class, static fn (NavItemGenerated $ep): NavItem
 *         => $ep->subject->withData(['icon' => (string) $ep->subject->element?->getValue('cat_icon')]));
 *
 *     // records with a detail page as entries below their overview page
 *     Extension::register(NavItemGenerated::class, static fn (NavItemGenerated $ep): NavItem
 *         => $ep->subject->withChildren([...$ep->subject->children, ...MyRecords::navItems($ep->subject)]));
 *
 * @extends ExtensionPoint<NavItem>
 */
final class NavItemGenerated extends ExtensionPoint
{
    public function __construct(NavItem $item)
    {
        parent::__construct(self::class, $item);
    }
}
