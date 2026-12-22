<?php

namespace Hgabka\MenuBundle\Menu;

use function is_string;

use const PHP_URL_PATH;

/**
 * Builds the visible tree of a menu from the rows of its items.
 *
 * @phpstan-type Row array{id: int, parentId: ?int, title: ?string, url: ?string, newWindow: bool, online: bool}
 * @phpstan-type Page array{title: string, online: bool, deleted: bool}
 */
final readonly class MenuTreeBuilder
{
    /** the internal page link of the URL chooser: [NT12] or [hu:NT12] */
    public const string PAGE_LINK = '/\[(?:[a-z_A-Z]+:)?NT(\d+)\]/';

    /**
     * @param list<Row>                       $rows        the items under the root, in tree order
     * @param array<int, Page>                $pages       node translation id => the page the internal links point to
     * @param callable(string): (null|string) $resolveUrl  turns the stored link into the URL
     * @param null|string                     $currentPath the path of the current request, for the active marks
     *
     * @return list<MenuNode>
     */
    public static function build(array $rows, int $rootId, array $pages, callable $resolveUrl, ?string $currentPath): array
    {
        $byParent = [];
        foreach ($rows as $row) {
            $byParent[$row['parentId'] ?? 0][] = $row;
        }

        return self::level($byParent, $rootId, $pages, $resolveUrl, null === $currentPath ? null : self::normalize($currentPath), 1);
    }

    /**
     * @param array<int, list<Row>>           $byParent
     * @param array<int, Page>                $pages
     * @param callable(string): (null|string) $resolveUrl
     *
     * @return list<MenuNode>
     */
    private static function level(array $byParent, int $parentId, array $pages, callable $resolveUrl, ?string $currentPath, int $level): array
    {
        $nodes = [];

        foreach ($byParent[$parentId] ?? [] as $row) {
            if (!$row['online']) {
                continue;
            }

            $title = trim((string) $row['title']);
            $url = $row['url'];

            if (null !== $url && 1 === preg_match(self::PAGE_LINK, $url, $match)) {
                $page = $pages[(int) $match[1]] ?? null;
                if (null === $page || !$page['online'] || $page['deleted']) {
                    continue;
                }
                if ('' === $title) {
                    $title = $page['title'];
                }
            }

            if ('' === $title) {
                continue;
            }

            $resolved = null !== $url && '' !== trim($url) ? $resolveUrl($url) : null;
            $children = self::level($byParent, $row['id'], $pages, $resolveUrl, $currentPath, $level + 1);

            $nodes[] = new MenuNode(
                $row['id'],
                $title,
                $resolved,
                $row['newWindow'],
                null !== $currentPath && null !== $resolved && self::samePath($resolved, $currentPath),
                array_any($children, static fn (MenuNode $child): bool => $child->active || $child->hasActiveChild),
                $children,
                $level,
            );
        }

        return $nodes;
    }

    private static function samePath(string $url, string $currentPath): bool
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && self::normalize($path) === $currentPath;
    }

    private static function normalize(string $path): string
    {
        return '/' . trim($path, '/');
    }
}
