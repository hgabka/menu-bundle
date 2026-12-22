<?php

namespace Hgabka\MenuBundle\Admin;

use Hgabka\MenuBundle\Controller\MenuAdminController;
use Hgabka\MenuBundle\Entity\Menu;
use Hgabka\MenuBundle\Menu\MenuLinks;
use Hgabka\MenuBundle\Menu\MenuNames;
use InvalidArgumentException;
use Override;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * The menus (one per configured name and locale) are given by the configuration: there is no list of them, the
 * sidebar and the dashboard lead to the tree editor of each. The admin gives the group of the menus in both.
 *
 * @extends AbstractAdmin<Menu>
 */
#[AutoconfigureTag('sonata.admin', [
    'model_class' => Menu::class,
    'controller' => MenuAdminController::class,
    'manager_type' => 'orm',
    'group' => 'hg_menu.group',
    'label' => 'hg_menu.admin.menu',
    'icon' => '<i class="fa fa-bars"></i>',
    'label_translator_strategy' => 'sonata.admin.label.strategy.underscore',
    'translation_domain' => 'messages',
])]
class MenuAdmin extends AbstractAdmin
{
    private ?MenuItemAdmin $itemAdmin = null;

    private ?MenuLinks $links = null;

    private ?MenuNames $names = null;

    #[Required]
    public function setItemAdmin(#[Autowire(service: 'hg_menu.admin.menu_item')] MenuItemAdmin $itemAdmin): void
    {
        $this->itemAdmin = $itemAdmin;
    }

    #[Required]
    public function setMenuLinks(MenuLinks $links, MenuNames $names): void
    {
        $this->links = $links;
        $this->names = $names;
    }

    #[Override]
    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        // Sonata shows only an admin with a list route: it redirects to the editor of the first menu
        $collection->clearExcept(['list']);
    }

    /**
     * A button for every menu instead of the list.
     *
     * @throws InvalidArgumentException
     */
    #[Override]
    protected function configureDashboardActions(array $actions): array
    {
        if (null === $this->itemAdmin || null === $this->links || null === $this->names || !$this->itemAdmin->hasAccess('list')) {
            return [];
        }

        $actions = [];
        foreach ($this->links->all($this->itemAdmin->getIdParameter()) as $link) {
            $actions['menu_' . $link['name'] . '_' . $link['locale']] = [
                'label' => $link['title'],
                'translation_domain' => 'messages',
                'url' => $this->itemAdmin->generateUrl('list', $link['parameters']),
                'icon' => $this->names->getIcon($link['name']),
            ];
        }

        return $actions;
    }
}
