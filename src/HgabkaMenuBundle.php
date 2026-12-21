<?php

namespace Hgabka\MenuBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function is_array;

class HgabkaMenuBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hgabka_menu';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('menus')
                    // the names of the menus are used as they are ("footer-menu"): a dash in a key stays a dash
                    ->normalizeKeys(false)
                    ->info('The menus every locale has: name => label (a translation key of the messages domain); a plain list of names is accepted too')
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
                    ->scalarPrototype()->end()
                    ->defaultValue(['main' => 'hg_menu.menu.main'])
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
        $container->parameters()
            ->set('hgabka_menu.menus', $config['menus'])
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
