<?php

namespace App\Tests\Unit;

use App\Entity\Product;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

#[CoversClass(Product::class)]
/**
 * Tests unitaires des règles métier de l'entité Product.
 *
 * Règles testées :
 *  1. Le prix doit être strictement positif (> 0)
 *  2. Le type doit appartenir à : starter, main, dessert
 *  3. Un produit valide ne génère aucune violation
 */
class ProductTest extends TestCase
{
    private function makeValidator()
    {
        return Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    private function validProduct(): Product
    {
        return (new Product())
            ->setName('Salade César')
            ->setType('starter')
            ->setPrice(7.50)
            ->setDate(new \DateTime('today'));
    }

    // ----------------------------------------------------------------
    // Règle 1 — Prix strictement positif
    // ----------------------------------------------------------------

    public function testPrixNegatifEstInvalide(): void
    {
        $product = $this->validProduct()->setPrice(-3.00);

        $violations = $this->makeValidator()->validate($product);

        $this->assertGreaterThan(0, count($violations), 'Un prix négatif doit générer une violation.');
        $messages = array_map(fn($v) => $v->getMessage(), iterator_to_array($violations));
        $this->assertContains('Le prix doit être strictement positif.', $messages);
    }

    public function testPrixZeroEstInvalide(): void
    {
        $product = $this->validProduct()->setPrice(0.0);

        $violations = $this->makeValidator()->validate($product);

        $this->assertGreaterThan(0, count($violations), 'Un prix à zéro doit générer une violation.');
    }

    public function testPrixPositifEstValide(): void
    {
        $product = $this->validProduct()->setPrice(12.90);

        $violations = $this->makeValidator()->validate($product);

        $priceViolations = array_filter(
            iterator_to_array($violations),
            fn($v) => $v->getPropertyPath() === 'price'
        );
        $this->assertCount(0, $priceViolations, 'Un prix positif ne doit pas générer de violation.');
    }

    // ----------------------------------------------------------------
    // Règle 2 — Type dans la liste autorisée
    // ----------------------------------------------------------------

    public function testTypeInvalideEstRefuse(): void
    {
        $product = $this->validProduct()->setType('boisson');

        $violations = $this->makeValidator()->validate($product);

        $this->assertGreaterThan(0, count($violations), 'Un type invalide doit générer une violation.');
        $messages = array_map(fn($v) => $v->getMessage(), iterator_to_array($violations));
        $this->assertContains('Le type doit être : starter, main ou dessert.', $messages);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('validTypesProvider')]
    public function testTypesAutoriseesSontAcceptes(string $type): void
    {
        $product = $this->validProduct()->setType($type);

        $violations = $this->makeValidator()->validate($product);

        $typeViolations = array_filter(
            iterator_to_array($violations),
            fn($v) => $v->getPropertyPath() === 'type'
        );
        $this->assertCount(0, $typeViolations, "Le type '$type' doit être valide.");
    }

    public static function validTypesProvider(): array
    {
        return [['starter'], ['main'], ['dessert']];
    }

    // ----------------------------------------------------------------
    // Règle 3 — Produit complet sans violation
    // ----------------------------------------------------------------

    public function testProduitCompletEstValide(): void
    {
        $product = $this->validProduct();

        $violations = $this->makeValidator()->validate($product);

        $this->assertCount(0, $violations, 'Un produit valide ne doit générer aucune violation.');
    }
}
