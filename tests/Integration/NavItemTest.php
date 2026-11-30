<?php

namespace Klxm\Nav\Tests\Integration;

use Klxm\Nav\NavItem;
use PHPUnit\Framework\TestCase;

use function json_decode;
use function json_encode;

/** Entries without the structure: virtual items, children, arrays */
final class NavItemTest extends TestCase
{
    public function testVirtualItemIsActiveWhenItOrAChildIsCurrent(): void
    {
        $leaf = NavItem::virtual('Kapitel 1.1', '/wissen/1-1', 2, current: true);
        $chapter = NavItem::virtual('Kapitel 1', '/wissen/1', 1, children: [$leaf]);

        self::assertTrue($leaf->isVirtual());
        self::assertTrue($leaf->active);
        self::assertTrue($chapter->active);
        self::assertFalse($chapter->current);
        self::assertSame('Kapitel 1', $chapter->label);
    }

    public function testWithChildrenMovesCurrentBelow(): void
    {
        $overview = new NavItem(null, 5, 0, 'Wissen', '/wissen', 0, [], true, true);
        $entry = NavItem::virtual('Eintrag', '/wissen/eintrag', 1, current: true);

        $with = $overview->withChildren([$entry]);

        self::assertTrue($with->active);
        self::assertFalse($with->current, 'the current page is the entry below the overview');
        self::assertTrue($overview->current, 'the original stays unchanged');

        $quiet = $overview->withChildren([NavItem::virtual('Anderer', '/wissen/anderer', 1)]);
        self::assertTrue($quiet->current);
    }

    public function testToArrayIsRecursiveAndMatchesJson(): void
    {
        $item = NavItem::virtual('A', '/a', 0, children: [NavItem::virtual('B', '/a/b', 1, data: ['x' => 1])]);
        $array = $item->toArray();

        self::assertSame('B', $array['children'][0]['name']);
        self::assertSame(['x' => 1], $array['children'][0]['data']);
        self::assertTrue($array['virtual']);
        self::assertSame($array, json_decode((string) json_encode($item), true));
    }

    public function testWithDataMerges(): void
    {
        $item = NavItem::virtual('A', '/a', data: ['a' => 1])->withData(['b' => 2]);

        self::assertSame(['a' => 1, 'b' => 2], $item->data);
    }
}
