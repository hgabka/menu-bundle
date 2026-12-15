<?php

declare(strict_types=1);

namespace Hgabka\MenuBundle\Tests\Menu;

use Hgabka\MenuBundle\Menu\MenuNode;
use Hgabka\MenuBundle\Menu\MenuTreeBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MenuTreeBuilder::class)]
final class MenuTreeBuilderTest extends TestCase
{
    /**
     * @return array{id: int, parentId: ?int, title: ?string, url: ?string, newWindow: bool, online: bool}
     */
    private static function row(int $id, ?int $parent, ?string $title, ?string $url = null, bool $online = true, bool $newWindow = false): array
    {
        return ['id' => $id, 'parentId' => $parent, 'title' => $title, 'url' => $url, 'newWindow' => $newWindow, 'online' => $online];
    }

    private static function resolve(string $url): string
    {
        return 1 === preg_match('/\[NT(\d+)\]/', $url, $m) ? '/page-' . $m[1] : $url;
    }

    /**
     * @param list<array{id: int, parentId: ?int, title: ?string, url: ?string, newWindow: bool, online: bool}> $rows
     * @param array<int, array{title: string, online: bool, deleted: bool}>                                      $pages
     *
     * @return list<MenuNode>
     */
    private static function build(array $rows, array $pages = [], ?string $path = null): array
    {
        return MenuTreeBuilder::build($rows, 1, $pages, self::resolve(...), $path);
    }

    public function testTheTreeFollowsTheParentsAndTheLevels(): void
    {
        $nodes = self::build([
            self::row(2, 1, 'A', 'https://a.example'),
            self::row(3, 2, 'A1', 'https://a1.example'),
            self::row(4, 1, 'B'),
        ]);

        self::assertCount(2, $nodes);
        self::assertSame('A', $nodes[0]->title);
        self::assertSame(1, $nodes[0]->level);
        self::assertSame('A1', $nodes[0]->children[0]->title);
        self::assertSame(2, $nodes[0]->children[0]->level);
        self::assertTrue($nodes[0]->hasChildren());
        self::assertNull($nodes[1]->url);
        self::assertFalse($nodes[1]->hasChildren());
    }

    public function testOfflineItemsDropWithTheirSubtree(): void
    {
        $nodes = self::build([
            self::row(2, 1, 'Hidden', null, false),
            self::row(3, 2, 'Child of the hidden'),
            self::row(4, 1, 'Shown'),
        ]);

        self::assertSame(['Shown'], array_map(static fn (MenuNode $n): string => $n->title, $nodes));
    }

    public function testItemsOfOfflineDeletedOrMissingPagesDropWithTheirSubtree(): void
    {
        $pages = [
            10 => ['title' => 'Online page', 'online' => true, 'deleted' => false],
            11 => ['title' => 'Offline page', 'online' => false, 'deleted' => false],
            12 => ['title' => 'Deleted page', 'online' => true, 'deleted' => true],
        ];
        $nodes = self::build([
            self::row(2, 1, 'Online', '[NT10]'),
            self::row(3, 1, 'Offline', '[NT11]'),
            self::row(4, 3, 'Under offline', 'https://x.example'),
            self::row(5, 1, 'Deleted', '[NT12]'),
            self::row(6, 1, 'Missing', '[NT99]'),
        ], $pages);

        self::assertSame(['Online'], array_map(static fn (MenuNode $n): string => $n->title, $nodes));
        self::assertSame('/page-10', $nodes[0]->url);
    }

    public function testAnEmptyTitleIsTheTitleOfThePageOrTheItemDrops(): void
    {
        $pages = [10 => ['title' => 'Page title', 'online' => true, 'deleted' => false]];
        $nodes = self::build([
            self::row(2, 1, '', '[hu:NT10]'),
            self::row(3, 1, '  ', 'https://x.example'),
            self::row(4, 1, null),
        ], $pages);

        self::assertCount(1, $nodes);
        self::assertSame('Page title', $nodes[0]->title);
    }

    public function testTheActiveItemAndItsParentsAreMarked(): void
    {
        $nodes = self::build([
            self::row(2, 1, 'A', '/a'),
            self::row(3, 2, 'A1', '/a/one'),
            self::row(4, 1, 'B', '/b'),
        ], [], '/a/one/');

        self::assertFalse($nodes[0]->active);
        self::assertTrue($nodes[0]->hasActiveChild);
        self::assertTrue($nodes[0]->children[0]->active);
        self::assertFalse($nodes[0]->children[0]->hasActiveChild);
        self::assertFalse($nodes[1]->active);
        self::assertFalse($nodes[1]->hasActiveChild);
    }

    public function testTheQueryAndTheHostDoNotMatterForTheActiveMark(): void
    {
        $nodes = self::build([self::row(2, 1, 'A', 'https://example.org/a?x=1')], [], '/a');

        self::assertTrue($nodes[0]->active);
    }

    public function testTheNewWindowFlagIsKept(): void
    {
        $nodes = self::build([self::row(2, 1, 'A', 'https://a.example', true, true)]);

        self::assertTrue($nodes[0]->newWindow);
    }
}
