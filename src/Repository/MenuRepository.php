<?php

namespace Hgabka\MenuBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\MenuBundle\Entity\Menu;

/**
 * @extends ServiceEntityRepository<Menu>
 */
class MenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Menu::class);
    }

    public function findOneByNameAndLocale(string $name, string $locale): ?Menu
    {
        return $this->findOneBy(['name' => $name, 'locale' => $locale]);
    }
}
