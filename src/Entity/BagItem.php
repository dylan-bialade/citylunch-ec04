<?php

namespace App\Entity;

use App\Repository\BagItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BagItemRepository::class)]
#[ORM\Table(name: 'bag_items')]
class BagItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private Bag $bag;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    #[ORM\Column]
    #[Assert\Positive(message: 'La quantité doit être supérieure à zéro.')]
    private int $quantity = 1;

    public function getId(): ?int { return $this->id; }

    public function getBag(): Bag { return $this->bag; }
    public function setBag(Bag $bag): static { $this->bag = $bag; return $this; }

    public function getProduct(): Product { return $this->product; }
    public function setProduct(Product $product): static { $this->product = $product; return $this; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): static { $this->quantity = $quantity; return $this; }

    public function getSubtotal(): float
    {
        return round($this->product->getPrice() * $this->quantity, 2);
    }

    public function toArray(): array
    {
        return [
            'id'       => $this->id,
            'product'  => $this->product->toArray(),
            'quantity' => $this->quantity,
            'subtotal' => $this->getSubtotal(),
        ];
    }
}
