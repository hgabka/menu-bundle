<?php

namespace Hgabka\MenuBundle\Menu;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\MenuBundle\Entity\Menu;
use Hgabka\MenuBundle\Entity\MenuItem;
use Hgabka\MenuBundle\Repository\MenuRepository;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Creates the configured menus (with their root items) for every locale where they are missing.
 */
readonly class MenuSynchronizer
{
    /**
     * @param array<string, string> $menus   name => label
     * @param list<string>          $locales
     */
    public function __construct(
        private EntityManagerInterface $em,
        private MenuRepository $menuRepository,
        private TranslatorInterface $translator,
        private HgabkaUtils $utils,
        #[Autowire(param: 'hgabka_menu.menus')]
        private array $menus,
        #[Autowire(param: 'hgabka_menu.locales')]
        private array $locales,
    ) {
    }

    /**
     * @return array<string, string> name => label
     */
    public function getMenus(): array
    {
        return $this->menus;
    }

    /**
     * @throws ParameterNotFoundException
     *
     * @return list<string>
     */
    public function getLocales(): array
    {
        if ([] !== $this->locales) {
            return $this->locales;
        }

        /** @var list<string> $locales */
        $locales = array_values(array_filter($this->utils->getAvailableLocales(), static fn (string $l): bool => '' !== $l));

        return $locales;
    }

    /**
     * @throws InvalidArgumentException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     *
     * @return int the number of the created menus
     */
    public function sync(): int
    {
        $existing = [];
        foreach ($this->menuRepository->findAll() as $menu) {
            $existing[$menu->getName() . "\0" . $menu->getLocale()] = true;
        }

        $created = 0;
        foreach ($this->menus as $name => $label) {
            foreach ($this->getLocales() as $locale) {
                if (isset($existing[(string) $name . "\0" . $locale])) {
                    continue;
                }

                $root = new MenuItem();
                $root->setTitle($this->translator->trans($label, [], 'messages', $locale));
                $this->em->persist($root);
                $this->em->flush();

                $menu = new Menu();
                $menu->setName((string) $name)->setLocale($locale)->setRoot($root);
                $this->em->persist($menu);
                $this->em->flush();
                ++$created;
            }
        }

        return $created;
    }
}
