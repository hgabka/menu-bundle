<?php

declare(strict_types=1);

namespace Hgabka\MenuBundle\Tests\Admin;

use Hgabka\MenuBundle\Admin\Menu\AdminMenuListener;
use Hgabka\MenuBundle\Admin\MenuAdmin;
use Hgabka\MenuBundle\Admin\MenuItemAdmin;
use Hgabka\MenuBundle\Controller\MenuItemController;
use Hgabka\MenuBundle\Entity\Menu;
use Hgabka\MenuBundle\Entity\MenuItem;
use Hgabka\MenuBundle\Menu\MenuLinks;
use Hgabka\MenuBundle\Menu\MenuNames;
use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use Hgabka\MenuBundle\Repository\MenuRepository;
use Knp\Menu\ItemInterface;
use Knp\Menu\MenuFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sonata\AdminBundle\Event\ConfigureMenuEvent;
use Sonata\AdminBundle\Security\Handler\SecurityHandlerInterface;
use Symfony\Component\Translation\IdentityTranslator;

#[CoversClass(AdminMenuListener::class)]
#[CoversClass(MenuLinks::class)]
#[CoversClass(MenuNames::class)]
final class AdminMenuListenerTest extends TestCase
{
    public function testWithOneLanguageEveryMenuHasOneLinkWithItsName(): void
    {
        $children = $this->build(['hu']);

        self::assertSame(['app.footer'], array_map(static fn (ItemInterface $i): string => $i->getLabel(), $children));
        self::assertSame('<i class="fa fa-link"></i>', $children[0]->getExtra('icon'));
    }

    public function testWithMoreLanguagesTheNameIsFollowedByTheLanguage(): void
    {
        $children = $this->build(['hu', 'en']);

        self::assertSame(['app.footer - Hungarian', 'app.footer - English'], array_map(static fn (ItemInterface $i): string => $i->getLabel(), $children));
    }

    /**
     * @param list<string> $locales
     *
     * @return list<ItemInterface>
     */
    private function build(array $locales): array
    {
        $synchronizer = $this->createStub(MenuSynchronizer::class);
        $synchronizer->method('getMenus')->willReturn(['footer' => 'app.footer']);
        $synchronizer->method('getLocales')->willReturn($locales);

        $root = new MenuItem();
        $root->setId(4);
        $repository = $this->createStub(MenuRepository::class);
        $repository->method('findAll')->willReturn([new Menu()->setName('footer')->setLocale('hu')->setRoot($root)]);

        // hasAccess() is final: real admins which are allowed everything
        $security = $this->createStub(SecurityHandlerInterface::class);
        $security->method('isGranted')->willReturn(true);
        $menuAdmin = new MenuAdmin();
        $menuAdmin->setSecurityHandler($security);
        $itemAdmin = new MenuItemAdmin();
        $itemAdmin->setSecurityHandler($security);
        $itemAdmin->setModelClass(MenuItem::class);
        $itemAdmin->setBaseControllerName(MenuItemController::class);
        $itemAdmin->setCode('hg_menu.admin.menu_item');

        $factory = new MenuFactory();
        $menu = $factory->createItem('root');
        $menu->addChild('hg_menu.group')->addChild('list');
        $names = new MenuNames($synchronizer, new IdentityTranslator(), ['footer' => 'fa fa-link']);

        new AdminMenuListener($menuAdmin, $itemAdmin, new MenuLinks($repository, $synchronizer, $names), $names)->addMenuItems(new ConfigureMenuEvent($factory, $menu));

        return array_values($menu->getChild('hg_menu.group')?->getChildren() ?? []);
    }
}
