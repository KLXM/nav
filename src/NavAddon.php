<?php

namespace Klxm\Nav;

use Redaxo\Core\Addon\Addon;
use Redaxo\Core\ExtensionPoint\AsExtension;

/**
 * nav: the navigation as a tree of items with tools to resolve it ({@see Nav}), plus two simple outputs
 * ({@see Component\NavMenu}, {@see Component\NavBreadcrumb}).
 */
final class NavAddon extends Addon
{
    /** A changed structure invalidates the trees of this request (e.g. an API call that moves a page and renders). */
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\CategoryAdded')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\CategoryUpdated')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\CategoryMoved')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\CategoryDeleted')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\CategoryStatusChanged')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\ArticleAdded')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\ArticleUpdated')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\ArticleMoved')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\ArticleDeleted')]
    #[AsExtension('Redaxo\Core\Content\ExtensionPoint\ArticleStatusChanged')]
    public static function structureChanged(): void
    {
        NavCache::clear();
    }
}
