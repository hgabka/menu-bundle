<?php

namespace Hgabka\MenuBundle\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Hgabka\MenuBundle\Repository\MenuItemRepository;
use Hgabka\UtilsBundle\Entity\AbstractNestedTreeEntity;
use Hgabka\UtilsBundle\Traits\NestedTreeFieldsTrait;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * An item of a menu tree. Every menu has a hidden root item the visible items hang on.
 */
#[ORM\Entity(repositoryClass: MenuItemRepository::class)]
#[ORM\Table(name: 'hg_menu_menu_item')]
#[Gedmo\Tree(type: 'nested')]
class MenuItem extends AbstractNestedTreeEntity
{
    use NestedTreeFieldsTrait;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    /** the value of the URL chooser: an internal page ([NT12]), an external address or an e-mail address */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $url = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $newWindow = false;

    #[ORM\Column(options: ['default' => true])]
    private bool $online = true;

    public function __toString(): string
    {
        return $this->title ?? '';
    }

    /**
     * The title does not depend on the locale: the menus are separated by locale.
     */
    public function getTitle(?string $locale = null): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function isNewWindow(): bool
    {
        return $this->newWindow;
    }

    public function setNewWindow(bool $newWindow): static
    {
        $this->newWindow = $newWindow;

        return $this;
    }

    public function isOnline(): bool
    {
        return $this->online;
    }

    public function setOnline(bool $online): static
    {
        $this->online = $online;

        return $this;
    }

    /**
     * The title may only be left empty when the link is an internal page: the menu shows the title of the page then.
     */
    #[Assert\Callback]
    public function validateTitle(ExecutionContextInterface $context): void
    {
        if (null === $this->getParent() || '' !== trim((string) $this->title)) {
            return;
        }

        if (null === $this->url || 1 !== preg_match('/^\[(?:[a-z_A-Z]+:)?NT\d+\]$/', trim($this->url))) {
            $context->buildViolation('hg_menu.validation.title_required')
                ->setTranslationDomain('messages')
                ->atPath('title')
                ->addViolation()
            ;
        }
    }
}
