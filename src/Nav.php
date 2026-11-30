<?php

namespace Klxm\Nav;

use Closure;
use Klxm\Nav\ExtensionPoint\NavCategoryCheck;
use Klxm\Nav\ExtensionPoint\NavItemGenerated;
use Klxm\Nav\ExtensionPoint\NavStart;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\Category;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Language\Language;

use function array_filter;
use function array_key_last;
use function array_keys;
use function array_map;
use function array_search;
use function array_values;
use function in_array;
use function is_array;
use function json_encode;
use function ltrim;
use function preg_match;
use function preg_replace;
use function serialize;
use function trim;

use const JSON_HEX_TAG;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * The navigation as a tree of {@see NavItem} – plus tools to resolve it (walk, find, flatten, siblings, branch,
 * breadcrumb). The output is your code.
 *
 *     $nav = new Nav(depth: 1, exclude: [12]);
 *     foreach ($nav->items() as $item) {
 *         // $item->label, $item->url, $item->active, $item->current, $item->children …
 *     }
 *
 * Left out: offline categories (unless `ignoreOffline: false`), categories without permission (`Category::isPermitted()`
 * of the core, e.g. a login addon), categories that don't belong to this navigation ({@see NavCategoryCheck}, e.g. other
 * websites of klxm/routes) and categories marked „Nicht in der Navigation zeigen“ ({@see NavMeta}, unless `hidden: true`).
 *
 * The tree is built once per request for the same options (without own closures) – header, mobile menu, footer and
 * breadcrumb don't build it again.
 */
final readonly class Nav
{
    /**
     * @param int|list<int>|null $start null = start of the current website (extension point {@see NavStart}, otherwise
     *                                  the root), 0 = root, an id = its children, a list of ids = exactly these categories
     * @param int $depth levels below the first one (0 = only the first level)
     * @param list<int> $exclude categories to leave out, with their children
     * @param (Closure(Category): bool)|null $filter `false` leaves the category (with its children) out
     * @param (Closure(Category): array<string, mixed>)|null $data own data of each item (`$item->data`)
     * @param bool $articles include the articles of each category (`$item->articles`, without the start article)
     * @param int|null $languageId language of the navigation (default: the current one)
     * @param bool $hidden include categories marked „Nicht in der Navigation zeigen“ ({@see NavMeta})
     * @param bool $activeOnly below the first level only the branch of the current page (e.g. a side navigation)
     */
    public function __construct(
        public int|array|null $start = null,
        public int $depth = 4,
        public bool $ignoreOffline = true,
        public array $exclude = [],
        public ?Closure $filter = null,
        public ?Closure $data = null,
        public bool $articles = false,
        public ?int $languageId = null,
        public bool $hidden = false,
        public bool $activeOnly = false,
    ) {}

    /** @return list<NavItem> the items of the first level with their children */
    public function items(): array
    {
        $start = $this->start ?? Extension::dispatch(new NavStart(Article::getCurrentId(), $this->languageId ?? Language::getCurrentId()));
        $key = null === $this->filter && null === $this->data
            ? serialize([$start, $this->depth, $this->ignoreOffline, $this->exclude, $this->articles, $this->languageId ?? Language::getCurrentId(), $this->hidden, $this->activeOnly, Article::getCurrentId()])
            : null;

        return NavCache::remember($this, $key, function () use ($start): array {
            [$path, $currentId] = $this->current();
            $items = [];
            foreach ($this->startCategories($start) as $category) {
                if ($this->allowed($category)) {
                    $items[] = $this->item($category, 0, $path, $currentId);
                }
            }

            return $items;
        });
    }

    /**
     * Output, nested: the callback renders one item and gets a closure that renders its children the same way.
     *
     *     echo '<ul>' . $nav->walk(static fn (NavItem $item, Closure $children): string => '<li>'
     *         . '<a href="' . escape($item->url) . '">' . escape($item->label) . '</a>'
     *         . ($item->hasChildren() ? '<ul>' . $children() . '</ul>' : '')
     *         . '</li>') . '</ul>';
     *
     * Without output (e.g. collecting items) the callback returns `''` – and calls `$children()` to go deeper.
     *
     * @param Closure(NavItem, Closure(): string): string $callback
     */
    public function walk(Closure $callback): string
    {
        return $this->render($this->items(), $callback);
    }

    /** @return list<NavItem> all items of the tree in order (depth-first), without their articles */
    public function flatten(): array
    {
        $out = [];
        $add = static function (array $items) use (&$add, &$out): void {
            foreach ($items as $item) {
                $out[] = $item;
                $add($item->children);
            }
        };
        $add($this->items());

        return $out;
    }

    /** Item of the current or the given category, with its children – also outside of the start */
    public function find(Category|int|null $category = null): ?NavItem
    {
        $category = $this->category($category);
        if (!$category || !$this->allowed($category) || ($this->ignoreOffline && !$category->isOnlineIncludingParents())) {
            return null;
        }
        [$path, $currentId] = $this->current();

        return $this->item($category, 0, $path, $currentId);
    }

    /**
     * The items of a level below the current branch – e.g. a side navigation: `branch(1)` returns the second level
     * below the main section of the current page, `branch(2)` the third level below its subsection.
     *
     * @return list<NavItem>
     */
    public function branch(int $level = 1): array
    {
        [$path, $currentId] = $this->current();
        $ids = 0 !== $currentId ? [...$path, $currentId] : [];
        $parent = $ids[$level - 1] ?? null;

        return null !== $parent && $level > 0 ? ($this->find($parent)->children ?? []) : [];
    }

    /**
     * Items on the same level as the current or the given category (itself included), as in the tree of this navigation.
     *
     * @return list<NavItem>
     */
    public function siblings(Category|int|null $category = null): array
    {
        $id = $this->category($category)->id ?? 0;
        $search = static function (array $items) use (&$search, $id): ?array {
            foreach ($items as $item) {
                if (!$item->isVirtual() && $item->id === $id) {
                    return $items;
                }
                if (null !== $found = $search($item->children)) {
                    return $found;
                }
            }

            return null;
        };

        return 0 !== $id ? ($search($this->items()) ?? []) : [];
    }

    /** Previous item on the same level (e.g. „zurück“ in a series of pages), null at the start */
    public function prev(Category|int|null $category = null): ?NavItem
    {
        return $this->neighbour($category, -1);
    }

    /** Next item on the same level, null at the end */
    public function next(Category|int|null $category = null): ?NavItem
    {
        return $this->neighbour($category, 1);
    }

    /**
     * Path from the root to the current or the given category. For the current page it ends with the current article,
     * if that is not the start article of its category. Own entries are added at the end, e.g. the record of a detail
     * page: `$nav->breadcrumb(null, new NavCrumb($record->get('title'), $url))`.
     *
     * @return list<NavCrumb>
     */
    public function breadcrumb(Category|int|null $category = null, NavCrumb ...$append): array
    {
        $article = null === $category ? Article::getCurrent($this->languageId) : null;
        $category = $this->category($category);
        $items = $category ? array_map(NavCrumb::of(...), [...$category->getParentTree(), $category]) : [];
        if ($article && !$article->isStartArticle()) {
            $items[] = new NavCrumb($article->name, $article->getUrl());
        }
        $items = [...$items, ...array_values($append)];
        $last = array_key_last($items);

        return array_map(static fn (NavCrumb $i, int $k): NavCrumb => $k === $last ? $i->asCurrent() : $i, $items, array_keys($items));
    }

    /**
     * The breadcrumb as schema.org `BreadcrumbList` (`<script type="application/ld+json">`) with absolute urls, as search
     * engines require them (on the console the env var `REX_BASE_URL` is needed for that).
     */
    public function jsonLd(Category|int|null $category = null, NavCrumb ...$append): string
    {
        // scheme and host of the site (REX_BASE_URL, otherwise the request); the urls of the items carry the path
        $origin = (string) preg_replace('~^(https?://[^/]+).*$~', '$1', Url::absoluteBase());
        $list = [];
        foreach ($this->breadcrumb($category, ...$append) as $position => $item) {
            $url = '' === $item->url || preg_match('~^https?://~', $item->url) ? $item->url : $origin . '/' . ltrim($item->url, '/');
            $list[] = ['@type' => 'ListItem', 'position' => $position + 1, 'name' => $item->name, 'item' => $url];
        }

        return '<script type="application/ld+json">'
            . json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            . '</script>';
    }

    /** @return list<array<string, mixed>> the items as plain arrays (recursively), see {@see NavItem::toArray()} */
    public function toArray(): array
    {
        return array_map(static fn (NavItem $i): array => $i->toArray(), $this->items());
    }

    private function neighbour(Category|int|null $category, int $step): ?NavItem
    {
        $id = $this->category($category)->id ?? 0;
        $siblings = $this->siblings($category);
        $ids = array_map(static fn (NavItem $i): int => $i->isVirtual() ? -1 : $i->id, $siblings);
        $i = array_search($id, $ids, true);

        return false === $i ? null : ($siblings[$i + $step] ?? null);
    }

    /**
     * @param list<NavItem> $items
     * @param Closure(NavItem, Closure(): string): string $callback
     */
    private function render(array $items, Closure $callback): string
    {
        $out = '';
        foreach ($items as $item) {
            $out .= $callback($item, fn (): string => $this->render($item->children, $callback));
        }

        return $out;
    }

    /** @return array{list<int>, int} ancestors and id of the current category (0 without one) */
    private function current(): array
    {
        $current = Category::getCurrent($this->languageId);

        return [$current->path ?? [], $current->id ?? 0];
    }

    private function category(Category|int|null $category): ?Category
    {
        return match (true) {
            $category instanceof Category => $category,
            null === $category => Category::getCurrent($this->languageId),
            default => Category::get($category, $this->languageId),
        };
    }

    /**
     * @param int|list<int> $start
     *
     * @return list<Category>
     */
    private function startCategories(int|array $start): array
    {
        return match (true) {
            is_array($start) => array_values(array_filter(array_map(fn (int $id): ?Category => Category::get($id, $this->languageId), $start))),
            0 !== $start && null !== ($category = Category::get($start, $this->languageId)) => $category->getChildren($this->ignoreOffline),
            default => Category::getRootCategories($this->ignoreOffline, $this->languageId),
        };
    }

    private function allowed(Category $category): bool
    {
        return $category->isPermitted()
            && !in_array($category->id, $this->exclude, true)
            && ($this->hidden || !NavMeta::of($category)->navHidden)
            && (null === $this->filter || ($this->filter)($category))
            && Extension::dispatch(new NavCategoryCheck($category, Article::getCurrentId()));
    }

    /** @param list<int> $currentPath */
    private function item(Category $category, int $level, array $currentPath, int $currentId): NavItem
    {
        $active = $currentId === $category->id || in_array($category->id, $currentPath, true);
        $children = [];
        if ($level < $this->depth && (!$this->activeOnly || $active)) {
            foreach ($category->getChildren($this->ignoreOffline) as $child) {
                if ($this->allowed($child)) {
                    $children[] = $this->item($child, $level + 1, $currentPath, $currentId);
                }
            }
        }

        $meta = NavMeta::of($category);
        $url = $category->getUrl();
        $external = false;
        if ('' !== trim($meta->navUrl)) {
            [$url, $external] = [trim($meta->navUrl), true];
        } elseif (null !== $meta->navLink && $meta->navLink->id !== $category->id) {
            $url = $meta->navLink->getUrl();
        }

        $item = new NavItem(
            element: $category,
            id: $category->id,
            parentId: $category->parentId ?? 0,
            name: $category->name,
            url: $url,
            level: $level,
            path: $category->path,
            active: $active,
            current: $currentId === $category->id,
            children: $children,
            articles: $this->articles ? $this->articles($category, $level + 1) : [],
            data: null !== $this->data ? ($this->data)($category) : [],
            label: '' !== trim($meta->navTitle) ? trim($meta->navTitle) : $category->name,
            target: $meta->navBlank ? '_blank' : '',
            external: $external,
        );

        return Extension::dispatch(new NavItemGenerated($item));
    }

    /** @return list<NavItem> */
    private function articles(Category $category, int $level): array
    {
        $currentId = Article::getCurrentId();
        $items = [];
        foreach ($category->getArticles($this->ignoreOffline) as $article) {
            if ($article->isStartArticle() || !$article->isPermitted()) {
                continue;
            }
            $items[] = new NavItem(
                element: $article,
                id: $article->id,
                parentId: $article->categoryId ?? 0,
                name: $article->name,
                url: $article->getUrl(),
                level: $level,
                path: $article->path,
                active: $currentId === $article->id,
                current: $currentId === $article->id,
                label: $article->name,
            );
        }

        return $items;
    }
}
