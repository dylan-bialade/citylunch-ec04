<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Repository\BagItemRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/v1/products')]
#[OA\Tag(name: 'Products')]
class ProductController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductRepository      $productRepository,
        private readonly BagItemRepository      $bagItemRepository,
        private readonly ValidatorInterface     $validator,
    ) {}

    #[Route('', methods: ['GET'])]
    #[OA\Get(summary: 'Liste tous les produits')]
    #[OA\Response(response: 200, description: 'Liste des produits')]
    public function index(): JsonResponse
    {
        $products = $this->productRepository->findAll();
        return $this->json(array_map(fn(Product $p) => $p->toArray(), $products));
    }

    #[Route('/{id}', methods: ['GET'])]
    #[OA\Get(summary: 'Détail d\'un produit')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Produit trouvé')]
    #[OA\Response(response: 404, description: 'Produit introuvable')]
    public function show(int $id): JsonResponse
    {
        $product = $this->productRepository->find($id);
        if (!$product) {
            return $this->json(['error' => 'Produit introuvable.'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($product->toArray());
    }

    #[Route('', methods: ['POST'])]
    #[OA\Post(summary: 'Créer un produit')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'name',        type: 'string'),
            new OA\Property(property: 'type',        type: 'string', enum: ['starter', 'main', 'dessert']),
            new OA\Property(property: 'description', type: 'string'),
            new OA\Property(property: 'price',       type: 'number'),
            new OA\Property(property: 'date',        type: 'string', format: 'date'),
            new OA\Property(property: 'available',   type: 'boolean'),
        ])
    )]
    #[OA\Response(response: 201, description: 'Produit créé')]
    #[OA\Response(response: 422, description: 'Données invalides')]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Corps JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $product = new Product();
        $this->hydrate($product, $data);

        $errors = $this->validator->validate($product);
        if (count($errors) > 0) {
            return $this->json($this->formatErrors($errors), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->persist($product);
        $this->em->flush();

        return $this->json($product->toArray(), Response::HTTP_CREATED);
    }

    #[Route('/{id}', methods: ['PUT'])]
    #[OA\Put(summary: 'Modifier un produit')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Produit modifié')]
    #[OA\Response(response: 404, description: 'Produit introuvable')]
    #[OA\Response(response: 422, description: 'Données invalides')]
    public function update(int $id, Request $request): JsonResponse
    {
        $product = $this->productRepository->find($id);
        if (!$product) {
            return $this->json(['error' => 'Produit introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true) ?? [];
        $this->hydrate($product, $data);

        $errors = $this->validator->validate($product);
        if (count($errors) > 0) {
            return $this->json($this->formatErrors($errors), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->flush();
        return $this->json($product->toArray());
    }

    #[Route('/{id}', methods: ['DELETE'])]
    #[OA\Delete(summary: 'Supprimer un produit')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Produit supprimé')]
    #[OA\Response(response: 404, description: 'Produit introuvable')]
    #[OA\Response(response: 409, description: 'Produit présent dans un sac — suppression impossible')]
    public function delete(int $id): JsonResponse
    {
        $product = $this->productRepository->find($id);
        if (!$product) {
            return $this->json(['error' => 'Produit introuvable.'], Response::HTTP_NOT_FOUND);
        }

        // Contrainte métier : un produit référencé dans un sac ne peut pas être supprimé
        $inUse = $this->bagItemRepository->count(['product' => $product]);
        if ($inUse > 0) {
            return $this->json(
                ['error' => 'Ce produit est présent dans ' . $inUse . ' sac(s) et ne peut pas être supprimé.'],
                Response::HTTP_CONFLICT
            );
        }

        $this->em->remove($product);
        $this->em->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function hydrate(Product $product, array $data): void
    {
        if (isset($data['name']))        $product->setName($data['name']);
        if (isset($data['type']))        $product->setType($data['type']);
        if (array_key_exists('description', $data)) $product->setDescription($data['description']);
        if (isset($data['price']))       $product->setPrice((float) $data['price']);
        if (isset($data['date']))        $product->setDate(new \DateTime($data['date']));
        if (isset($data['available']))   $product->setAvailable((bool) $data['available']);
    }

    private function formatErrors(iterable $errors): array
    {
        $result = [];
        foreach ($errors as $error) {
            $result[] = ['field' => $error->getPropertyPath(), 'message' => $error->getMessage()];
        }
        return ['errors' => $result];
    }
}
