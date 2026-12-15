<?php

namespace Hgabka\MenuBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Hgabka\MenuBundle\Repository\MenuRepository;

/**
 * A menu of one locale: the configured menu name (e.g. "main") with the root of its item tree.
 */
#[ORM\Entity(repositoryClass: MenuRepository::class)]
#[ORM\Table(name: 'hg_menu_menu')]
#[ORM\UniqueConstraint(name: 'uniq_hg_menu_name_locale', columns: ['name', 'locale'])]
class Menu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $name = '';

    #[ORM\Column(length: 10)]
    private string $locale = '';

    #[ORM\OneToOne(targetEntity: MenuItem::class)]
    #[ORM\JoinColumn(name: 'root_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?MenuItem $root = null;

    public function __toString(): string
    {
        return $this->name . ' (' . $this->locale . ')';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getRoot(): ?MenuItem
    {
        return $this->root;
    }

    public function setRoot(?MenuItem $root): static
    {
        $this->root = $root;

        return $this;
    }
}
