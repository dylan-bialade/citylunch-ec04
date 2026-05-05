<?php

namespace App\Controller\Api;

use App\Entity\Bag;
use App\Entity\Courier;
use App\Repository\CourierRepository;
use App\Service\CourierNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/v1/couriers')]
#[OA\Tag(name: 'Couriers')]
class CourierController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface       $em,
        private readonly CourierRepository            $courierRepository,
        private readonly ValidatorInterface           $validator,
        private readonly UserPasswordHasherInterface  $hasher,
        private readonly CourierNotificationService   $notifier,
    ) {}

    #[Route('', methods: ['GET'])]
    #[OA\Get(summary: 'Liste tous les livreurs')]
    #[OA\Response(response: 200, description: 'Liste des livreurs')]
    public function index(): JsonResponse
    {
        $couriers = $this->courierRepository->findAll();
        return $this->json(array_map(fn(Courier $c) => $c->toArray(), $couriers));
    }

    #[Route('/{id}', methods: ['GET'])]
    #[OA\Get(summary: 'Détail d\'un livreur')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Livreur trouvé')]
    #[OA\Response(response: 404, description: 'Livreur introuvable')]
    public function show(int $id): JsonResponse
    {
        $courier = $this->courierRepository->find($id);
        if (!$courier) {
            return $this->json(['error' => 'Livreur introuvable.'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($courier->toArray());
    }

    #[Route('', methods: ['POST'])]
    #[OA\Post(summary: 'Créer un livreur (génère un mot de passe et notifie par log)')]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(properties: [
            new OA\Property(property: 'email',     type: 'string', format: 'email'),
            new OA\Property(property: 'firstName', type: 'string'),
            new OA\Property(property: 'lastName',  type: 'string'),
        ])
    )]
    #[OA\Response(response: 201, description: 'Livreur créé, mot de passe généré et notifié')]
    #[OA\Response(response: 422, description: 'Données invalides')]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Corps JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $courier = new Courier();
        $this->hydrate($courier, $data);

        $errors = $this->validator->validate($courier);
        if (count($errors) > 0) {
            return $this->json($this->formatErrors($errors), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Génération du mot de passe aléatoire
        $plainPassword = $this->generatePassword();
        $courier->setPassword($this->hasher->hashPassword($courier, $plainPassword));

        // Création automatique du sac
        $bag = new Bag();
        $bag->setCourier($courier);
        $courier->setBag($bag);

        $this->em->persist($courier);
        $this->em->persist($bag);
        $this->em->flush();

        // Notification (log)
        $this->notifier->notifyCreation($courier, $plainPassword);

        return $this->json(
            array_merge($courier->toArray(), ['message' => 'Livreur créé. Mot de passe envoyé par notification.']),
            Response::HTTP_CREATED
        );
    }

    #[Route('/{id}', methods: ['PUT'])]
    #[OA\Put(summary: 'Modifier un livreur')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Livreur modifié')]
    #[OA\Response(response: 404, description: 'Livreur introuvable')]
    #[OA\Response(response: 422, description: 'Données invalides')]
    public function update(int $id, Request $request): JsonResponse
    {
        $courier = $this->courierRepository->find($id);
        if (!$courier) {
            return $this->json(['error' => 'Livreur introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true) ?? [];
        $this->hydrate($courier, $data);

        $errors = $this->validator->validate($courier);
        if (count($errors) > 0) {
            return $this->json($this->formatErrors($errors), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->flush();
        return $this->json($courier->toArray());
    }

    #[Route('/{id}', methods: ['DELETE'])]
    #[OA\Delete(summary: 'Supprimer un livreur')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Livreur supprimé')]
    #[OA\Response(response: 404, description: 'Livreur introuvable')]
    public function delete(int $id): JsonResponse
    {
        $courier = $this->courierRepository->find($id);
        if (!$courier) {
            return $this->json(['error' => 'Livreur introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($courier);
        $this->em->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function hydrate(Courier $courier, array $data): void
    {
        if (isset($data['email']))     $courier->setEmail($data['email']);
        if (isset($data['firstName'])) $courier->setFirstName($data['firstName']);
        if (isset($data['lastName']))  $courier->setLastName($data['lastName']);
    }

    private function generatePassword(int $length = 12): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%';
        return substr(str_shuffle(str_repeat($chars, 3)), 0, $length);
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
