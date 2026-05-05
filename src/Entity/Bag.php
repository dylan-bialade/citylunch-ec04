<?php

namespace App\Entity;

use App\Repository\BagRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BagRepository::class)]
#[ORM\Table(name: 'bags')]
class Bag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'bag')]
    #[ORM\JoinColumn(nullable: false)]
    private Courier $courier;

    #[ORM\OneToMany(mappedBy: 'bag', targetEntity: BagItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->items     = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getCourier(): Courier { return $this->courier; }
    public function setCourier(Courier $courier): static { $this->courier = $courier; return $this; }

    /** @return Collection<int, BagItem> */
    public function getItems(): Collection { return $this->items; }

    public function addItem(BagItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setBag($this);
        }
        return $this;
    }

    public function removeItem(BagItem $item): static
    {
        $this->items->removeElement($item);
        return $this;
    }

    public function getTotal(): float
    {
        return array_reduce(
            $this->items->toArray(),
            fn(float $carry, BagItem $item) => $carry + $item->getSubtotal(),
            0.0
        );
    }

    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'courierId' => $this->courier->getId(),
            'items'     => array_map(fn(BagItem $i) => $i->toArray(), $this->items->toArray()),
            'total'     => round($this->getTotal(), 2),
            'createdAt' => $this->createdAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
