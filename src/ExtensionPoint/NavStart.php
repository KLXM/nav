<?php

namespace Klxm\Nav\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Start of a navigation without `start` (the default): the start of the current website, e.g. the subtree of a domain.
 * The subject is the start like `Nav::$start` – 0 is the root (without an extension), an empty list means no entries
 * (e.g. a single landing page). klxm/routes registers it for its websites.
 *
 *     Extension::register(NavStart::class, static fn (NavStart $ep): int|array => MyDomains::mountId() ?? $ep->subject);
 *
 * @extends ExtensionPoint<int|list<int>>
 */
final class NavStart extends ExtensionPoint
{
    public function __construct(
        /** Article the navigation is built for (the current one) */
        public readonly int $articleId,
        public readonly int $languageId,
    ) {
        parent::__construct(self::class, 0);
    }
}
