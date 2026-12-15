<?php

declare(strict_types=1);

namespace Hgabka\MenuBundle\Tests\Entity;

use Hgabka\MenuBundle\Entity\MenuItem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;

#[CoversClass(MenuItem::class)]
final class MenuItemTest extends TestCase
{
    /**
     * @return iterable<string, array{?string, ?string, bool, bool}>
     */
    public static function cases(): iterable
    {
        yield 'a title is enough' => ['Home', 'https://x.example', true, false];
        yield 'no title, internal page' => [null, '[NT12]', true, false];
        yield 'no title, internal page of a locale' => ['', '[hu:NT12]', true, false];
        yield 'no title, external link' => [null, 'https://x.example', true, true];
        yield 'no title, no link' => [' ', null, true, true];
        yield 'the root has no rules' => [null, null, false, false];
    }

    #[DataProvider('cases')]
    public function testTheTitleOnlyMayBeEmptyForAnInternalPage(?string $title, ?string $url, bool $hasParent, bool $violation): void
    {
        $item = new MenuItem();
        $item->setTitle($title)->setUrl($url);
        if ($hasParent) {
            $item->setParent(new MenuItem());
        }

        $context = $this->createMock(ExecutionContextInterface::class);
        if ($violation) {
            $builder = $this->createMock(ConstraintViolationBuilderInterface::class);
            $builder->method('setTranslationDomain')->willReturnSelf();
            $builder->method('atPath')->willReturnSelf();
            $builder->expects(self::once())->method('addViolation');
            $context->expects(self::once())->method('buildViolation')->willReturn($builder);
        } else {
            $context->expects(self::never())->method('buildViolation');
        }

        $item->validateTitle($context);
    }

    public function testItemsAreOnlineAndInTheSameWindowByDefault(): void
    {
        $item = new MenuItem();

        self::assertTrue($item->isOnline());
        self::assertFalse($item->isNewWindow());
        self::assertTrue($item->isRoot());
    }
}
