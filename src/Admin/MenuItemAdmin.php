<?php

namespace Hgabka\MenuBundle\Admin;

use Hgabka\MenuBundle\Controller\MenuItemController;
use Hgabka\MenuBundle\Entity\MenuItem;
use Hgabka\MenuBundle\Repository\MenuRepository;
use Hgabka\NodeBundle\Form\Type\URLChooserType;
use Hgabka\UtilsBundle\Admin\NestedTreeAdmin;
use Hgabka\UtilsBundle\Form\Type\StaticControlType;
use Override;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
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

    #[Required]
    public function setMenuRepository(MenuRepository $menuRepository): void
    {
        $this->menuRepository = $menuRepository;
    }

    /**
     * @param array<string, mixed> $node
     */
    #[Override]
    public function toStringInTree($node): string
    {
        $title = trim((string) ($node['title'] ?? ''));

        return '' !== $title ? $title : $this->getTranslator()->trans('hg_menu.item.untitled', [], 'messages');
    }

    #[Override]
    public function toString(object $object): string
    {
        $title = trim((string) $object->getTitle());

        return '' !== $title ? $title : $this->getTranslator()->trans('hg_menu.item.untitled', [], 'messages');
    }

    /**
     * The menu list goes in front of the path of the item in the breadcrumb.
     *
     * @return list<array{label: string, url: ?string}>
     */
    public function getBreadcrumbPrefix(): array
    {
        return [['label' => $this->getTranslator()->trans('hg_menu.breadcrumb.menus', [], 'messages'), 'url' => $this->getBackUrl()]];
    }

    /**
     * The back link of the page leads to the menu list, not to the dashboard.
     */
    public function getBackUrl(): ?string
    {
        $admin = $this->getConfigurationPool()->getAdminByAdminCode('hg_menu.admin.menu');

        return $admin->hasAccess('list') ? $admin->generateUrl('list') : null;
    }

    public function getBackLabel(): string
    {
        return $this->getTranslator()->trans('hg_menu.back', [], 'messages');
    }

    #[Override]
    public function getEntityName(string $locale): string
    {
        return $this->getTranslator()->trans('hg_menu.item.entity', [], 'messages', $locale);
    }

    #[Override]
    public function getSubEntityName(string $locale): string
    {
        return $this->getTranslator()->trans('hg_menu.item.sub_entity', [], 'messages', $locale);
    }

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

    #[Override]
    protected function configureFormFields(FormMapper $form): void
    {
        $item = $this->getSubject();

        if (null === $item->getParent() && null !== $item->getId()) {
            // the root only stands for the menu
            $form->add('title', StaticControlType::class, [
                'label' => 'hg_menu.label.menu',
                'html' => htmlspecialchars((string) $item->getTitle()),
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
