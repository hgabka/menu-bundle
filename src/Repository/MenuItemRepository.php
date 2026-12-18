<?php

namespace Hgabka\MenuBundle\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\MenuBundle\Entity\MenuItem;
use Hgabka\UtilsBundle\Repository\NestedTreeRepository;
use SortDirection;

/**
 * @extends NestedTreeRepository<MenuItem>
 */
class MenuItemRepository extends NestedTreeRepository
{
    public function __construct(EntityManagerInterface $manager)
    {
        parent::__construct($manager, $manager->getClassMetadata(MenuItem::class));
    }

    /**
     * The items under the root of a menu in tree order, as plain rows (no entity hydration).
     *
     * @return list<array{id: int, parentId: ?int, title: ?string, url: ?string, newWindow: bool, online: bool}>
     */
    public function fetchRows(MenuItem $root): array
    {
        /** @var list<array{id: int, parentId: ?int, title: ?string, url: ?string, newWindow: bool, online: bool}> $rows */
        $rows = $this->createQueryBuilder('i')
            ->select('i.id AS id', 'IDENTITY(i.parent) AS parentId', 'i.title AS title', 'i.url AS url', 'i.newWindow AS newWindow', 'i.online AS online')
            ->where('i.root = :root')
            ->andWhere('i.id <> :rootId')
            ->setParameter('root', $root)
            ->setParameter('rootId', $root->getId())
            ->orderBy('i.lft', SortDirection::Ascending)
            ->getQuery()
            ->getArrayResult()
        ;

        return $rows;
    }
}
