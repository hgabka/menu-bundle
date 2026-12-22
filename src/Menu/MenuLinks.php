<?php

namespace Hgabka\MenuBundle\Menu;

use Hgabka\MenuBundle\Repository\MenuRepository;
use InvalidArgumentException;

/**
 * The links of the admin to the tree editors: one for every configured menu and language, in the order of the
 * configuration. It only reads, it is used while pages are rendered.
 */
readonly class MenuLinks
{
    public function __construct(
        private MenuRepository $menuRepository,
        private MenuSynchronizer $synchronizer,
        private MenuNames $names,
    ) {
    }

    /**
     * @param string $idParameter the id parameter of the menu item admin
     *
     * @throws InvalidArgumentException
     *
     * @return list<array{name: string, locale: string, title: string, rootId: ?int, parameters: array<string, int|string>}>
     */
    public function all(string $idParameter): array
    {
        $menus = [];
        foreach ($this->menuRepository->findAll() as $menu) {
            $menus[$menu->getName()][$menu->getLocale()] = $menu;
        }

        $links = [];
        foreach (array_keys($this->synchronizer->getMenus()) as $name) {
            $name = (string) $name;
            foreach ($this->synchronizer->getLocales() as $locale) {
                $rootId = ($menus[$name][$locale] ?? null)?->getRoot()?->getId();
                $links[] = [
                    'name' => $name,
                    'locale' => $locale,
                    'title' => $this->names->getTitle($name, $locale),
                    'rootId' => $rootId,
                    // a menu which is not created yet is created by the controller of the editor
                    'parameters' => null === $rootId ? ['menu' => $name, 'locale' => $locale] : [$idParameter => $rootId],
                ];
            }
        }

        return $links;
    }
}
