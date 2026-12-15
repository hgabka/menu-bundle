<?php

namespace Hgabka\MenuBundle\Admin;

use Hgabka\MenuBundle\Controller\MenuAdminController;
use Hgabka\MenuBundle\Entity\Menu;
use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use LogicException;
use Override;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Intl\Exception\MissingResourceException;
use Symfony\Component\Intl\Locales;
use Symfony\Contracts\Service\Attribute\Required;

use function count;

/**
 * The menus (one per configured name and locale) are given by the configuration: the admin only lists them
 * and leads to their items.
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

    private ?MenuSynchronizer $synchronizer = null;

    #[Required]
    public function setItemAdmin(#[Autowire(service: 'hg_menu.admin.menu_item')] MenuItemAdmin $itemAdmin): void
    {
        $this->itemAdmin = $itemAdmin;
    }

    #[Required]
    public function setSynchronizer(MenuSynchronizer $synchronizer): void
    {
        $this->synchronizer = $synchronizer;
    }

    public function getSynchronizer(): MenuSynchronizer
    {
        return $this->synchronizer ?? throw new LogicException('The menu synchronizer is not injected.');
    }

    /**
     * The URL of the tree editor of a menu, null when the editor has no access to it.
     */
    public function getItemsUrl(Menu $menu): ?string
    {
        $root = $menu->getRoot();
        if (null === $this->itemAdmin || null === $root || !$this->itemAdmin->hasAccess('list')) {
            return null;
        }

        return $this->itemAdmin->generateUrl('list', [$this->itemAdmin->getIdParameter() => $root->getId()]);
    }

    public function getMenuLabel(string $name): string
    {
        $label = $this->getSynchronizer()->getMenus()[$name] ?? $name;

        return $this->getTranslator()->trans($label, [], 'messages');
    }

    public function getLocaleName(string $locale): string
    {
        try {
            return ucfirst(Locales::getName($locale, $this->getRequest()->getLocale()));
        } catch (MissingResourceException) {
            return $locale;
        }
    }

    #[Override]
    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(['list']);
    }

    #[Override]
    protected function configureDefaultSortValues(array &$sortValues): void
    {
        $sortValues['_sort_by'] = 'name';
        $sortValues['_sort_order'] = 'ASC';
    }

    #[Override]
    protected function configureListFields(ListMapper $list): void
    {
        $list->add('name', null, [
            'label' => 'hg_menu.label.name',
            'template' => '@HgabkaMenu/Admin/list_name.html.twig',
        ]);

        // With a single language the locale column carries no information.
        if (count($this->getSynchronizer()->getLocales()) > 1) {
            $list->add('locale', null, [
                'label' => 'hg_menu.label.locale',
                'template' => '@HgabkaMenu/Admin/list_locale.html.twig',
            ]);
        }

        $list
            ->add(ListMapper::NAME_ACTIONS, null, [
                'label' => 'hg_menu.label.actions',
                'actions' => [
                    'items' => ['template' => '@HgabkaMenu/Admin/list__action_items.html.twig'],
                ],
            ])
        ;
    }
}
