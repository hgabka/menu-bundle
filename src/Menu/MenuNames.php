<?php

namespace Hgabka\MenuBundle\Menu;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Intl\Exception\MissingResourceException;
use Symfony\Component\Intl\Locales;
use Symfony\Contracts\Translation\TranslatorInterface;

use function count;

/**
 * The names and icons of the menus as the admin shows them.
 */
readonly class MenuNames
{
    public const string DEFAULT_ICON = 'fa fa-sitemap';

    /**
     * @param array<string, string> $icons name => CSS classes
     */
    public function __construct(
        private MenuSynchronizer $synchronizer,
        private TranslatorInterface $translator,
        #[Autowire(param: 'hgabka_menu.icons')]
        private array $icons,
    ) {
    }

    /**
     * The name of a menu; with more than one language followed by the language of the menu.
     *
     * @throws InvalidArgumentException
     */
    public function getTitle(string $name, string $locale): string
    {
        $label = $this->translator->trans($this->synchronizer->getMenus()[$name] ?? $name, [], 'messages');

        if (count($this->synchronizer->getLocales()) < 2) {
            return $label;
        }

        try {
            $language = Locales::getName($locale, $this->translator->getLocale());
        } catch (MissingResourceException) {
            $language = $locale;
        }

        return $label . ' - ' . $language;
    }

    public function getIcon(string $name): string
    {
        return $this->icons[$name] ?? self::DEFAULT_ICON;
    }

    /**
     * The icon as the markup the Sonata menu expects.
     */
    public function getIconHtml(string $name): string
    {
        return '<i class="' . htmlspecialchars($this->getIcon($name)) . '"></i>';
    }
}
