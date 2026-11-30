<?php

namespace Klxm\Nav;

use Closure;
use WeakMap;

/**
 * Trees of this request: the same options give the same tree – header, mobile menu, footer and breadcrumb build it
 * once. Navigations with own closures (`filter`, `data`) are only remembered per instance. Changes of the structure
 * clear it ({@see NavAddon::boot()}), a script that changes the structure itself calls {@see self::clear()}.
 *
 * @internal
 */
final class NavCache
{
    /** @var array<string, list<NavItem>> */
    private static array $byKey = [];

    /** @var WeakMap<Nav, list<NavItem>>|null */
    private static ?WeakMap $byInstance = null;

    /**
     * @param Closure(): list<NavItem> $build
     *
     * @return list<NavItem>
     */
    public static function remember(Nav $nav, ?string $key, Closure $build): array
    {
        if (null !== $key) {
            return self::$byKey[$key] ??= $build();
        }
        self::$byInstance ??= new WeakMap();

        return self::$byInstance[$nav] ??= $build();
    }

    public static function clear(): void
    {
        self::$byKey = [];
        self::$byInstance = null;
    }
}
