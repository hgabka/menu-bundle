<?php

declare(strict_types=1);

namespace Hgabka\MenuBundle\Tests\Twig;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * The default markup of the menu: the class of the root list.
 */
final class MenuTemplateTest extends TestCase
{
    public function testWithoutAClassTheListGetsTheNameOfTheMenu(): void
    {
        self::assertStringContainsString('<ul class="menu menu-main">', $this->render(['name' => 'main', 'items' => [], 'class' => null]));
    }

    public function testAGivenClassIsUsedAsItIs(): void
    {
        $html = $this->render(['name' => 'main', 'items' => [], 'class' => 'nav nav--top']);

        self::assertStringContainsString('<ul class="nav nav--top">', $html);
        self::assertStringNotContainsString('main', $html, 'the name of the menu is only part of the default class');
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(array $context): string
    {
        $loader = new FilesystemLoader();
        $loader->addPath(__DIR__ . '/../../templates', 'HgabkaMenu');

        return (new Environment($loader, ['strict_variables' => true]))->render('@HgabkaMenu/Menu/menu.html.twig', $context);
    }
}
