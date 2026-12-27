<?php

use Hgabka\MenuBundle\Admin\Menu\AdminMenuListener;
use Hgabka\MenuBundle\Admin\MenuAdmin;
use Hgabka\MenuBundle\Admin\MenuItemAdmin;
use Hgabka\MenuBundle\Api\MenuApiDescription;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
    ;

    // the endpoints in the OpenAPI description of the node bundle (8.23)
    if (interface_exists('Hgabka\\NodeBundle\\Api\\OpenApi\\OpenApiProviderInterface')) {
        $services->set(MenuApiDescription::class)->tag('hgabka_node.openapi_provider');
    }

    $services->load('Hgabka\\MenuBundle\\', '../src/')
        ->exclude('../src/{Admin,Api,DependencyInjection,Entity,HgabkaMenuBundle.php}')
    ;

    // the service ids give the Sonata roles: ROLE_HG_MENU_ADMIN_MENU_*, ROLE_HG_MENU_ADMIN_MENU_ITEM_*
    $services->set('hg_menu.admin.menu', MenuAdmin::class);
    $services->set('hg_menu.admin.menu_item', MenuItemAdmin::class);

    $services->set(AdminMenuListener::class)
        ->arg('$menuAdmin', service('hg_menu.admin.menu'))
        ->arg('$itemAdmin', service('hg_menu.admin.menu_item'))
        ->tag('kernel.event_listener', ['event' => 'sonata.admin.event.configure.menu.sidebar', 'method' => 'addMenuItems'])
    ;
};
