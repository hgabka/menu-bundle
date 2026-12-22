<?php

namespace Hgabka\MenuBundle\Admin;

use Hgabka\MenuBundle\Controller\MenuItemController;
use Hgabka\MenuBundle\Entity\Menu;
use Hgabka\MenuBundle\Entity\MenuItem;
use Hgabka\MenuBundle\Menu\MenuNames;
use Hgabka\MenuBundle\Repository\MenuRepository;
use Hgabka\NodeBundle\Form\Type\URLChooserType;
use Hgabka\UtilsBundle\Admin\NestedTreeAdmin;
use Hgabka\UtilsBundle\Form\Type\StaticControlType;
use InvalidArgumentException;
use Override;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * The tree editor of a menu: the tree on the left, the form of the selected item on the right.
 *
 * @extends NestedTreeAdmin<MenuItem>
 */
#[AutoconfigureTag('sonata.admin', [
    'model_class' => MenuItem::class,
    'controller' => MenuItemController::class,
    'manager_type' => 'orm',
    'group' => 'hg_menu.group',
    'label' => 'hg_menu.admin.menu_item',
    'show_in_dashboard' => false,
    'label_translator_strategy' => 'sonata.admin.label.strategy.underscore',
    'translation_domain' => 'messages',
])]
class MenuItemAdmin extends NestedTreeAdmin
{
    private ?MenuRepository $menuRepository = null;

    private ?MenuNames $menuNames = null;

    #[Required]
    public function setMenuNames(MenuNames $menuNames): void
    {
        $this->menuNames = $menuNames;
    }

    #[Required]
    public function setMenuRepository(MenuRepository $menuRepository): void
    {
        $this->menuRepository = $menuRepository;
    }

    /**
     * The root of the tree stands for the menu: it shows the name of the menu.
     *
     * @param array<string, mixed> $node
     *
     * @throws InvalidArgumentException
     */
    #[Override]
    public function toStringInTree($node): string
    {
        $menu = $this->findMenuOfNode($node);
        if (null !== $menu) {
            return $this->getMenuTitle($menu);
        }

        $title = trim((string) ($node['title'] ?? ''));

        return '' !== $title ? $title : $this->getTranslator()->trans('hg_menu.item.untitled', [], 'messages');
    }

    /**
     * The icon of a node of the tree (used by the tree template of utils-bundle), null for the default one.
     *
     * @param array<string, mixed> $node
     */
    public function getTreeIcon(array $node): ?string
    {
        $menu = $this->findMenuOfNode($node);

        return null === $menu ? null : $this->menuNames?->getIcon($menu->getName());
    }

    /**
     * @throws InvalidArgumentException
     */
    #[Override]
    public function toString(object $object): string
    {
        if (null === $object->getParent() && null !== $object->getId()) {
            $menu = $this->menuRepository?->findOneBy(['root' => $object]);
            if (null !== $menu) {
                return $this->getMenuTitle($menu);
            }
        }

        $title = trim((string) $object->getTitle());

        return '' !== $title ? $title : $this->getTranslator()->trans('hg_menu.item.untitled', [], 'messages');
    }

    /**
     * @throws InvalidArgumentException
     */
    #[Override]
    public function getEntityName(string $locale): string
    {
        return $this->getTranslator()->trans('hg_menu.item.entity', [], 'messages', $locale);
    }

    /**
     * @throws InvalidArgumentException
     */
    #[Override]
    public function getSubEntityName(string $locale): string
    {
        return $this->getTranslator()->trans('hg_menu.item.sub_entity', [], 'messages', $locale);
    }

    /**
     * @throws BadRequestException
     */
    #[Override]
    protected function alterNewInstance(object $object): void
    {
        // the "new subitem" form posts to the subcreate action with the id of the parent in the query
        $parentId = $this->hasRequest() ? $this->getRequest()->query->getInt('parent') : 0;
        if ($parentId > 0) {
            $parent = $this->getModelManager()->find(MenuItem::class, $parentId);
            if ($parent instanceof MenuItem) {
                $object->setParent($parent);
            }
        }
    }

    #[Override]
    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        parent::configureRoutes($collection);

        $collection->remove('show');
        $collection->remove('export');
        $collection->remove('batch');
    }

    /**
     * @throws InvalidArgumentException
     */
    #[Override]
    protected function configureFormFields(FormMapper $form): void
    {
        $item = $this->getSubject();

        if (null === $item->getParent() && null !== $item->getId()) {
            // the root only stands for the menu
            $form->add('title', StaticControlType::class, [
                'label' => 'hg_menu.label.menu',
                'html' => htmlspecialchars($this->toString($item)),
            ]);

            return;
        }

        $form
            ->add('title', TextType::class, [
                'label' => 'hg_menu.label.title',
                'required' => false,
                'help' => 'hg_menu.help.title',
            ])
            ->add('url', URLChooserType::class, [
                'label' => 'hg_menu.label.url',
                'required' => false,
                // the page chooser shows the pages of the language of the menu
                'node_locale' => $this->getMenuLocale($item),
                'link_types' => [
                    URLChooserType::INTERNAL,
                    URLChooserType::EXTERNAL,
                    URLChooserType::EMAIL,
                    URLChooserType::PHONE,
                ],
            ])
            ->add('newWindow', CheckboxType::class, [
                'label' => 'hg_menu.label.new_window',
                'required' => false,
            ])
            ->add('online', CheckboxType::class, [
                'label' => 'hg_menu.label.online',
                'required' => false,
            ])
        ;
    }

    /**
     * @param array<string, mixed> $node
     */
    private function findMenuOfNode(array $node): ?Menu
    {
        // only the root is on level 0
        if (0 !== ($node['lvl'] ?? null)) {
            return null;
        }

        return $this->menuRepository?->findOneBy(['root' => $node['id']]);
    }

    /**
     * @throws InvalidArgumentException
     */
    private function getMenuTitle(Menu $menu): string
    {
        return $this->menuNames?->getTitle($menu->getName(), $menu->getLocale()) ?? $menu->getName();
    }

    /**
     * The locale of the menu the item belongs to.
     */
    private function getMenuLocale(MenuItem $item): ?string
    {
        $root = $item->getRoot() ?? $item->getParent()?->getRoot() ?? $item->getParent();
        if (null === $root) {
            return null;
        }

        return $this->menuRepository?->findOneBy(['root' => $root])?->getLocale();
    }
}
