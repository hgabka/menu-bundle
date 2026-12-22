<?php

declare(strict_types=1);

namespace Hgabka\MenuBundle\Tests\DependencyInjection;

use Hgabka\MenuBundle\HgabkaMenuBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[CoversClass(HgabkaMenuBundle::class)]
final class ConfigurationTest extends TestCase
{
    public function testTheNamesOfTheMenusKeepTheirDashes(): void
    {
        $container = new ContainerBuilder();
        // the names are used as they are (in the database, in hgabka_menu('footer-menu')): a dash must not turn into an underscore
        new HgabkaMenuBundle()->getContainerExtension()?->load([['menus' => ['main' => 'app.menu.main', 'footer-menu' => 'app.menu.footer']]], $container);

        self::assertSame(['main' => 'app.menu.main', 'footer-menu' => 'app.menu.footer'], $container->getParameter('hgabka_menu.menus'));
    }

    public function testAPlainListOfNamesIsStillAccepted(): void
    {
        $container = new ContainerBuilder();
        new HgabkaMenuBundle()->getContainerExtension()?->load([['menus' => ['main', 'side-bar']]], $container);

        self::assertSame(['main' => 'main', 'side-bar' => 'side-bar'], $container->getParameter('hgabka_menu.menus'));
    }

    public function testAMenuHasAnOptionalIcon(): void
    {
        $container = new ContainerBuilder();
        new HgabkaMenuBundle()->getContainerExtension()?->load([['menus' => ['main' => 'app.menu.main', 'footer' => ['label' => 'app.menu.footer', 'icon' => 'fa fa-link'], 'side' => []]]], $container);

        self::assertSame(['main' => 'app.menu.main', 'footer' => 'app.menu.footer', 'side' => 'side'], $container->getParameter('hgabka_menu.menus'));
        self::assertSame(['main' => 'fa fa-sitemap', 'footer' => 'fa fa-link', 'side' => 'fa fa-sitemap'], $container->getParameter('hgabka_menu.icons'));
    }
}
