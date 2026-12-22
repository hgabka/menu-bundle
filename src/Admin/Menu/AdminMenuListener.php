<?php

namespace Hgabka\MenuBundle\Admin\Menu;

use Hgabka\MenuBundle\Admin\MenuAdmin;
use Hgabka\MenuBundle\Admin\MenuItemAdmin;
use Hgabka\MenuBundle\Menu\MenuLinks;
use Hgabka\MenuBundle\Menu\MenuNames;
use InvalidArgumentException;
use LogicException;
use Sonata\AdminBundle\Event\ConfigureMenuEvent;

/**
 * The sidebar of the admin: under the menus group a link for every menu (and language) to its tree editor.
 *
 * It only reads: it runs while the page is rendered, a flush here could save what a form has left on the entities.
 */
readonly class AdminMenuListener
{
    public function __construct(
        private MenuAdmin $menuAdmin,
        private MenuItemAdmin $itemAdmin,
        private MenuLinks $links,
        private MenuNames $names,
    ) {
    }

    /**
     * @throws InvalidArgumentException
     * @throws LogicException
     */
    public function addMenuItems(ConfigureMenuEvent $event): void
    {
        $group = $event->getMenu()->getChild('hg_menu.group');
        if (null === $group || !$this->menuAdmin->hasAccess('list') || !$this->itemAdmin->hasAccess('list')) {
            return;
        }

        foreach (array_keys($group->getChildren()) as $key) {
            $group->removeChild($key);
        }

        foreach ($this->links->all($this->itemAdmin->getIdParameter()) as $link) {
            $group->addChild('hg_menu.' . $link['name'] . '.' . $link['locale'], [
                'route' => $this->itemAdmin->getBaseRouteName() . '_list',
                'routeParameters' => $link['parameters'],
                'label' => $link['title'],
            ])->setExtra('icon', $this->names->getIconHtml($link['name']));
        }
    }
}
