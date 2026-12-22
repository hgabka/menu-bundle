<?php

namespace Hgabka\MenuBundle;

use Hgabka\MenuBundle\Menu\MenuNames;
use RuntimeException;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function is_array;

class HgabkaMenuBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hgabka_menu';

    /**
     * @throws RuntimeException
     */
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('menus')
                    // the names of the menus are used as they are ("footer-menu"): a dash in a key stays a dash
                    ->normalizeKeys(false)
                    ->info('The menus every locale has: name => label (a translation key of the messages domain) or name => {label, icon}; a plain list of names is accepted too')
                    ->beforeNormalization()
                        ->ifTrue(static fn (mixed $v): bool => is_array($v) && array_is_list($v))
                        ->then(static function (array $names): array {
                            $menus = [];
                            foreach ($names as $name) {
                                $menus[(string) $name] = (string) $name;
                            }

                            return $menus;
                        })
                    ->end()
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->beforeNormalization()
                            ->ifString()
                            ->then(static fn (string $label): array => ['label' => $label])
                        ->end()
                        ->children()
                            ->scalarNode('label')
                                ->info('A translation key of the messages domain; the name of the menu without one')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('icon')
                                ->info('The CSS classes of the icon in the admin')
                                ->defaultValue(MenuNames::DEFAULT_ICON)
                                ->cannotBeEmpty()
                            ->end()
                        ->end()
                    ->end()
                    ->defaultValue(['main' => ['label' => 'hg_menu.menu.main', 'icon' => MenuNames::DEFAULT_ICON]])
                ->end()
                ->arrayNode('locales')
                    ->info('The locales of the menus; empty: the locales of the site ("requiredlocales")')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()
                ->scalarNode('template')
                    ->info('The template of the hgabka_menu() Twig function')
                    ->defaultValue('@HgabkaMenu/Menu/menu.html.twig')
                    ->cannotBeEmpty()
                ->end()
            ->end()
        ;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $labels = [];
        $icons = [];
        foreach ($config['menus'] as $name => $menu) {
            $labels[$name] = $menu['label'] ?? (string) $name;
            $icons[$name] = $menu['icon'];
        }

        $container->parameters()
            ->set('hgabka_menu.menus', $labels)
            ->set('hgabka_menu.icons', $icons)
            ->set('hgabka_menu.locales', $config['locales'])
            ->set('hgabka_menu.template', $config['template'])
        ;

        $container->import('../config/services.php');
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->extension('doctrine', [
            'orm' => [
                'mappings' => [
                    'HgabkaMenuBundle' => [
                        'type' => 'attribute',
                        'is_bundle' => false,
                        'dir' => __DIR__ . '/Entity',
                        'prefix' => 'Hgabka\MenuBundle\Entity',
                    ],
                ],
            ],
        ]);
    }
}
