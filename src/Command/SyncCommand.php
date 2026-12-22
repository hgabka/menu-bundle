<?php

namespace Hgabka\MenuBundle\Command;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'hgabka:menu:sync', description: 'Creates the configured menus where they are missing for a locale')]
readonly class SyncCommand
{
    public function __construct(private MenuSynchronizer $synchronizer)
    {
    }

    /**
     * @throws InvalidArgumentException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $created = $this->synchronizer->sync();
        $io->success(sprintf('%d menu created.', $created));

        return 0;
    }
}
