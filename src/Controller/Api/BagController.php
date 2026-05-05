<?php

namespace App\Controller\Api;

use App\Entity\BagItem;
use App\Entity\Courier;
use App\Repository\BagItemRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1/bag')]
#[OA\Tag(name: 'Bag')]
class BagController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductRepository      $productRepository,
        private readonly BagItemRepository      $bagItemRepository,
    ) {}

    #[Route('', methods: ['GET'])]
    #[OA\Get(summary: 'Consulter le contenu du sac (JWT requis)')]
    #[OA\Response(response: 200, description: 'Contenu du sac')]
    #[OA\Response(response: 401, description: 'Non authentifié')]
    public function index(#[CurrentUser] Courier $courier): JsonResponse
    {
        $bag = $courier->getBag();
        if (!$bag) {
            return $this->json(['items' => [], 'total' => 0.0]);
        }
        return $this->json($bag->toArray());
    }

    #[Route('/items', methods: ['POST'])]
    #[OA\Post(summary: 'Ajouter un produit au sac (JWT requis)')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'productId', type: 'integer'),
            new OA\Property(property: 'quantity',  type: 'integer', default: 1),
        ])
    )]
    #[OA\Response(response: 200, description: 'Produit ajouté ou quantité augmentée')]
    #[OA\Response(response: 404, description: 'Produit introuvable')]
    #[OA\Response(response: 422, description: 'Produit non disponible')]
    public function addItem(#[CurrentUser] Courier $courier, Request $request): JsonResponse
    {
        $data      = json_decode($request->getContent(), true) ?? [];
        $productId = (int) ($data['productId'] ?? 0);
        $quantity  = (int) ($data['quantity'] ?? 1);

        // Contrainte métier : la quantité doit être strictement positive
        if ($quantity <= 0) {
            return $this->json(
                ['error' => 'La quantité doit être supérieure à zéro.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $product = $this->productRepository->find($productId);
        if (!$product) {
            return $this->json(['error' => 'Produit introuvable.'], Response::HTTP_NOT_FOUND);
        }

        if (!$product->isAvailable()) {
            return $this->json(['error' => 'Ce produit n\'est pas disponible.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $bag = $courier->getBag();

        // Contrainte métier : si le produit est déjà dans le sac, on incrémente la quantité
        $existingItem = null;
        foreach ($bag->getItems() as $item) {
            if ($item->getProduct()->getId() === $product->getId()) {
                $existingItem = $item;
                break;
            }
        }

        if ($existingItem) {
            $existingItem->setQuantity($existingItem->getQuantity() + $quantity);
        } else {
            $item = new BagItem();
            $item->setProduct($product)->setQuantity($quantity);
            $bag->addItem($item);
            $this->em->persist($item);
        }

        $this->em->flush();

        return $this->json($bag->toArray());
    }

    #[Route('/items/{productId}', methods: ['PATCH'])]
    #[OA\Patch(summary: 'Mettre à jour la quantité d\'un article du sac (JWT requis)')]
    #[OA\Parameter(name: 'productId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'quantity', type: 'integer', minimum: 1),
        ])
    )]
    #[OA\Response(response: 200, description: 'Quantité mise à jour')]
    #[OA\Response(response: 404, description: 'Produit non présent dans le sac')]
    #[OA\Response(response: 422, description: 'Quantité invalide')]
    public function updateItem(#[CurrentUser] Courier $courier, int $productId, Request $request): JsonResponse
    {
        $data     = json_decode($request->getContent(), true) ?? [];
        $quantity = (int) ($data['quantity'] ?? 0);

        if ($quantity <= 0) {
            return $this->json(
                ['error' => 'La quantité doit être supérieure à zéro.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $bag  = $courier->getBag();
        $item = null;
        foreach ($bag->getItems() as $bagItem) {
            if ($bagItem->getProduct()->getId() === $productId) {
                $item = $bagItem;
                break;
            }
        }

        if (!$item) {
            return $this->json(['error' => 'Ce produit n\'est pas dans le sac.'], Response::HTTP_NOT_FOUND);
        }

        $item->setQuantity($quantity);
        $this->em->flush();

        return $this->json($bag->toArray());
    }

    #[Route('/items/{productId}', methods: ['DELETE'])]
    #[OA\Delete(summary: 'Retirer un produit du sac (JWT requis)')]
    #[OA\Parameter(name: 'productId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Produit retiré')]
    #[OA\Response(response: 404, description: 'Produit non présent dans le sac')]
    public function removeItem(#[CurrentUser] Courier $courier, int $productId): JsonResponse
    {
        $bag = $courier->getBag();

        $itemToRemove = null;
        foreach ($bag->getItems() as $item) {
            if ($item->getProduct()->getId() === $productId) {
                $itemToRemove = $item;
                break;
            }
        }

        if (!$itemToRemove) {
            return $this->json(['error' => 'Ce produit n\'est pas dans le sac.'], Response::HTTP_NOT_FOUND);
        }

        $bag->removeItem($itemToRemove);
        $this->em->remove($itemToRemove);
        $this->em->flush();

        return $this->json($bag->toArray());
    }
}
