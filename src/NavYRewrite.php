<?php

namespace Klxm\Nav;

use Klxm\Nav\ExtensionPoint\NavCategoryCheck;
use Klxm\Nav\ExtensionPoint\NavStart;
use Redaxo\Core\ExtensionPoint\AsExtension;
use Yakamara\YRewrite\Domain;
use Yakamara\YRewrite\YRewrite;

use function array_filter;
use function array_map;
use function array_values;
use function class_exists;
use function in_array;

/**
 * yrewrite (optional): the navigation starts at the mount point of the current domain and leaves out the mount points
 * of the other domains – like `setStart(-1)` of navigation_array in REDAXO 5. Without yrewrite both are no-ops.
 * klxm/routes registers the same for its websites; only one of the two is installed in a project.
 *
 * @internal
 */
final class NavYRewrite
{
    #[AsExtension]
    public static function start(NavStart $ep): int|array
    {
        if (!class_exists(YRewrite::class) || null === ($domain = self::domain($ep->articleId))) {
            return $ep->subject;
        }

        return $domain->getMountId() > 0 ? $domain->getMountId() : $ep->subject;
    }

    #[AsExtension]
    public static function categoryCheck(NavCategoryCheck $ep): bool
    {
        if (!$ep->subject || !class_exists(YRewrite::class) || null === ($domain = self::domain($ep->articleId))) {
            return $ep->subject;
        }
        static $foreign = [];
        $foreign[$domain->getName()] ??= array_values(array_filter(array_map(
            static fn (Domain $d): int => $d->getName() !== $domain->getName() ? $d->getMountId() : 0,
            YRewrite::getDomains(),
        )));

        return !in_array($ep->category->id, $foreign[$domain->getName()], true);
    }

    /** Domain of the page the navigation is built for */
    private static function domain(int $articleId): ?Domain
    {
        return YRewrite::getCurrentDomain() ?? ($articleId > 0 ? YRewrite::getDomainByArticleId($articleId) : null);
    }
}
