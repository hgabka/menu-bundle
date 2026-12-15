<?php

namespace Hgabka\MenuBundle\Menu;

/**
 * A visible item of a rendered menu.
 */
final readonly class MenuNode
{
    /**
     * @param list<MenuNode> $children
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?string $url,
        public bool $newWindow,
        public bool $active,
        public bool $hasActiveChild,
        public array $children,
        public int $level,
    ) {
    }

    public function hasChildren(): bool
    {
        return [] !== $this->children;
    }
}
