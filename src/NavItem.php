<?php

namespace Klxm\Nav;

use JsonSerializable;
use Override;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\Category;

use function array_map;

/**
 * An entry of the navigation: a category, an article of a category (with `Nav::$articles`) or a virtual entry
 * (e.g. a record with a detail page, {@see self::virtual()}).
 *
 * Objects with fixed properties instead of associative arrays: about half the memory for large trees, typed access.
 * {@see self::toArray()} returns plain arrays, `json_encode()` works directly.
 */
final readonly class NavItem implements JsonSerializable
{
    /**
     * @param Category|Article|null $element the structure element, `null` for virtual entries
     * @param list<int> $path ids of the parent categories
     * @param list<self> $children items of the next level
     * @param list<self> $articles articles of the category, without its start article
     * @param array<string, mixed> $data own data (`Nav::$data`, extension point {@see ExtensionPoint\NavItemGenerated})
     */
    public function __construct(
        public Category|Article|null $element,
        public int $id,
        public int $parentId,
        /** Name of the page */
        public string $name,
        public string $url,
        public int $level,
        public array $path,
        /** In the path of the current page (or the current page itself) */
        public bool $active,
        public bool $current,
        public array $children = [],
        public array $articles = [],
        public array $data = [],
        /** Text for the navigation: „Titel in der Navigation“ ({@see NavMeta}), otherwise the name */
        public string $label = '',
        /** `_blank` for „Link in neuem Fenster öffnen“, otherwise '' */
        public string $target = '',
        /** The url leads to another website (meta field „Externe Adresse“) */
        public bool $external = false,
    ) {}

    /**
     * Entry without a structure element, e.g. a record below its overview page. With `current` or an active child it
     * marks the way: {@see self::withChildren()} makes its parent active.
     *
     * @param list<self> $children
     * @param array<string, mixed> $data
     */
    public static function virtual(string $name, string $url, int $level = 0, bool $current = false, array $children = [], array $data = [], int $id = 0, int $parentId = 0, array $path = []): self
    {
        $active = $current;
        foreach ($children as $child) {
            $active = $active || $child->active;
        }

        return new self(null, $id, $parentId, $name, $url, $level, $path, $active, $current, $children, data: $data, label: $name);
    }

    public function hasChildren(): bool
    {
        return [] !== $this->children;
    }

    public function isArticle(): bool
    {
        return $this->element instanceof Article;
    }

    public function isVirtual(): bool
    {
        return null === $this->element;
    }

    /** @param array<string, mixed> $data merged into the existing data */
    public function withData(array $data): self
    {
        return clone ($this, ['data' => [...$this->data, ...$data]]);
    }

    /**
     * Copy with other children – e.g. virtual entries added in {@see ExtensionPoint\NavItemGenerated}. An active child
     * means the current page is below the item: it becomes active and is no longer current (e.g. the overview page of
     * a record shown on its detail page).
     *
     * @param list<self> $children
     */
    public function withChildren(array $children): self
    {
        $below = false;
        foreach ($children as $child) {
            $below = $below || $child->active;
        }

        return clone ($this, ['children' => $children, 'active' => $this->active || $below, 'current' => $this->current && !$below]);
    }

    /**
     * The item as a plain array, with its children and articles (recursively).
     *
     * @return array{id: int, parentId: int, name: string, label: string, url: string, target: string, external: bool, level: int, path: list<int>, active: bool, current: bool, article: bool, virtual: bool, children: list<array<string, mixed>>, articles: list<array<string, mixed>>, data: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'parentId' => $this->parentId,
            'name' => $this->name,
            'label' => $this->label,
            'url' => $this->url,
            'target' => $this->target,
            'external' => $this->external,
            'level' => $this->level,
            'path' => $this->path,
            'active' => $this->active,
            'current' => $this->current,
            'article' => $this->isArticle(),
            'virtual' => $this->isVirtual(),
            'children' => array_map(static fn (self $i): array => $i->toArray(), $this->children),
            'articles' => array_map(static fn (self $i): array => $i->toArray(), $this->articles),
            'data' => $this->data,
        ];
    }

    /** @return array<string, mixed> */
    #[Override]
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
