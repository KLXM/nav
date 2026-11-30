<?php

namespace Klxm\Nav\Tests\Integration;

use Klxm\Nav\Nav;
use Klxm\Nav\NavItem;
use Klxm\Nav\NavMeta;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Content\Category;

use function array_map;
use function count;

/** The tree and its tools on the page structure of the installation (read only) */
final class NavTest extends TestCase
{
    protected function setUp(): void
    {
        if ([] === new Nav(start: 0, depth: 0)->items()) {
            self::markTestSkipped('The installation has no online categories.');
        }
    }

    public function testItemsLeaveOutHiddenAndOfflineCategories(): void
    {
        foreach (new Nav(start: 0, depth: 10)->flatten() as $item) {
            if ($item->isVirtual()) {
                continue;
            }
            self::assertInstanceOf(Category::class, $item->element);
            self::assertTrue($item->element->isOnline(), $item->name);
            self::assertFalse(NavMeta::of($item->element)->navHidden, $item->name);
            self::assertNotSame('', $item->label);
        }
    }

    public function testFlattenContainsEveryItemOnce(): void
    {
        $nav = new Nav(start: 0, depth: 10);
        $count = 0;
        $nav->walk(static function (NavItem $item, \Closure $children) use (&$count): string {
            ++$count;

            return $children();
        });

        self::assertCount($count, $nav->flatten());
    }

    public function testSiblingsPrevAndNext(): void
    {
        $nav = new Nav(start: 0, depth: 0);
        $items = $nav->items();
        $first = $items[0];

        self::assertSame(array_map(static fn (NavItem $i): int => $i->id, $items), array_map(static fn (NavItem $i): int => $i->id, $nav->siblings($first->id)));
        self::assertNull($nav->prev($first->id));
        if (count($items) > 1) {
            self::assertSame($items[1]->id, $nav->next($first->id)?->id);
            self::assertSame($first->id, $nav->prev($items[1]->id)?->id);
        }
    }

    public function testFindAndBranchWithoutCurrentPage(): void
    {
        $nav = new Nav(start: 0);
        $first = $nav->items()[0];

        self::assertSame($first->id, $nav->find($first->id)?->id);
        self::assertSame([], $nav->branch(1), 'without a current page there is no branch');
    }

    public function testSameOptionsGiveTheSameTreeInOneRequest(): void
    {
        self::assertSame(new Nav(start: 0, depth: 1)->items(), new Nav(start: 0, depth: 1)->items());
    }

    public function testToArrayMatchesItems(): void
    {
        $nav = new Nav(start: 0, depth: 1);

        self::assertSame(array_map(static fn (NavItem $i): array => $i->toArray(), $nav->items()), $nav->toArray());
    }

    public function testDepthZeroHasNoChildren(): void
    {
        foreach (new Nav(start: 0, depth: 0)->items() as $item) {
            self::assertSame([], $item->children);
        }
    }
}
