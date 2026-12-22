<?php

namespace Hgabka\MenuBundle\Menu;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\MenuBundle\Entity\MenuItem;
use Hgabka\MenuBundle\Repository\MenuItemRepository;
use Hgabka\MenuBundle\Repository\MenuRepository;
use Hgabka\NodeBundle\Entity\NodeTranslation;
use Hgabka\NodeBundle\Helper\URLHelper;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Builds the tree of a menu to render: the items of the locale, without the offline ones and the ones pointing
 * to an offline or deleted page (together with their subtrees), with the active item marked.
 */
readonly class MenuProvider
{
    public function __construct(
        private MenuRepository $menuRepository,
        private MenuItemRepository $itemRepository,
        private EntityManagerInterface $em,
        private URLHelper $urlHelper,
        private RequestStack $requestStack,
        private HgabkaUtils $utils,
    ) {
    }

    /**
     * @throws ParameterNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return list<MenuNode>
     */
    public function getItems(string $name, ?string $locale = null): array
    {
        $locale ??= $this->utils->getCurrentLocale() ?? $this->utils->getDefaultLocale();

        $root = $this->menuRepository->findOneByNameAndLocale($name, $locale)?->getRoot();
        if (!$root instanceof MenuItem) {
            return [];
        }

        $rows = $this->itemRepository->fetchRows($root);
        $pages = $this->fetchPages($rows);

        return MenuTreeBuilder::build($rows, $root->getId() ?? 0, $pages, $this->urlHelper->replaceUrl(...), $this->currentPath());
    }

    /**
     * The pages the internal links point to, in one query.
     *
     * @param list<array{id: int, parentId: ?int, title: ?string, url: ?string, newWindow: bool, online: bool}> $rows
     *
     * @return array<int, array{title: string, online: bool, deleted: bool}>
     */
    private function fetchPages(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            if (null !== $row['url'] && preg_match_all(MenuTreeBuilder::PAGE_LINK, $row['url'], $matches) > 0) {
                foreach ($matches[1] as $id) {
                    $ids[(int) $id] = (int) $id;
                }
            }
        }

        if ([] === $ids) {
            return [];
        }

        /** @var list<array{id: int, title: ?string, online: bool, deleted: bool}> $found */
        $found = $this->em->createQueryBuilder()
            ->select('nt.id AS id', 'nt.title AS title', 'nt.online AS online', 'n.deleted AS deleted')
            ->from(NodeTranslation::class, 'nt')
            ->join('nt.node', 'n')
            ->where('nt.id IN (:ids)')
            ->setParameter('ids', array_values($ids))
            ->getQuery()
            ->getArrayResult()
        ;

        $pages = [];
        foreach ($found as $page) {
            $pages[$page['id']] = ['title' => (string) $page['title'], 'online' => $page['online'], 'deleted' => $page['deleted']];
        }

        return $pages;
    }

    private function currentPath(): ?string
    {
        $request = $this->requestStack->getMainRequest();

        return null === $request ? null : $request->getBaseUrl() . $request->getPathInfo();
    }
}
