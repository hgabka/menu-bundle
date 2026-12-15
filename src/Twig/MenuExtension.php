<?php

namespace Hgabka\MenuBundle\Twig;

use Hgabka\MenuBundle\Menu\MenuNode;
use Hgabka\MenuBundle\Menu\MenuProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFunction;
use Twig\Environment;

class MenuExtension
{
    public function __construct(
        private readonly MenuProvider $provider,
        private readonly Environment $twig,
        #[Autowire(param: 'hgabka_menu.template')]
        private readonly string $template,
    ) {
    }

    /**
     * The tree of a menu for a custom markup.
     *
     * @return list<MenuNode>
     */
    #[AsTwigFunction('hgabka_menu_items')]
    public function items(string $name, ?string $locale = null): array
    {
        return $this->provider->getItems($name, $locale);
    }

    /**
     * Renders a menu as a nested list. Options: template, locale, class (css class of the root list).
     *
     * @param array{template?: string, locale?: ?string, class?: ?string} $options
     */
    #[AsTwigFunction('hgabka_menu', isSafe: ['html'])]
    public function render(string $name, array $options = []): string
    {
        $items = $this->provider->getItems($name, $options['locale'] ?? null);

        if ([] === $items) {
            return '';
        }

        return $this->twig->render($options['template'] ?? $this->template, [
            'name' => $name,
            'items' => $items,
            'class' => $options['class'] ?? null,
        ]);
    }
}
