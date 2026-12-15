<?php

namespace Hgabka\MenuBundle\Command;

use Hgabka\MenuBundle\Menu\MenuSynchronizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'hgabka:menu:sync', description: 'Creates the configured menus where they are missing for a locale')]
class SyncCommand
{
    public function __construct(private readonly MenuSynchronizer $synchronizer)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $created = $this->synchronizer->sync();
        $io->success(sprintf('%d menu created.', $created));

        return 0;
    }
}
