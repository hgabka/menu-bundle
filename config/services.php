<?php

use Hgabka\MenuBundle\Admin\MenuAdmin;
use Hgabka\MenuBundle\Admin\MenuItemAdmin;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
    ;

    $services->load('Hgabka\\MenuBundle\\', '../src/')
        ->exclude('../src/{Admin,DependencyInjection,Entity,HgabkaMenuBundle.php}')
    ;

    // the service ids give the Sonata roles: ROLE_HG_MENU_ADMIN_MENU_*, ROLE_HG_MENU_ADMIN_MENU_ITEM_*
    $services->set('hg_menu.admin.menu', MenuAdmin::class);
    $services->set('hg_menu.admin.menu_item', MenuItemAdmin::class);
};
