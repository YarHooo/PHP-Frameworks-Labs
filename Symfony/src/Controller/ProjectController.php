<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\User;
use App\Service\ListHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/projects', name: 'api_projects_')]
class ProjectController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private ListHelper $list)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return $this->list->respond(Project::class, $request, [
            'id'          => ['exact', 'id'],
            'name'        => ['like', 'name'],
            'description' => ['like', 'description'],
            'start_date'  => ['date', 'startDate'],
            'end_date'    => ['date', 'endDate'],
            'owner_id'    => ['exact', 'owner'],
            'created_at'  => ['date', 'createdAt'],
        ], $this->serialize(...));
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $project = $this->em->getRepository(Project::class)->find($id);

        if (!$project) {
            return new JsonResponse(['error' => 'Project not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['data' => $this->serialize($project)], Response::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        if (empty($data['name'])) {
            return new JsonResponse(['error' => "Field 'name' is required"], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (empty($data['owner_id'])) {
            return new JsonResponse(['error' => "Field 'owner_id' is required"], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $owner = $this->em->getRepository(User::class)->find($data['owner_id']);

        if (!$owner) {
            return new JsonResponse(['error' => 'Owner not found by id ' . $data['owner_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $project = (new Project())
                ->setName($data['name'])
                ->setDescription($data['description'] ?? null)
                ->setStartDate(isset($data['start_date']) ? new \DateTimeImmutable($data['start_date']) : null)
                ->setEndDate(isset($data['end_date']) ? new \DateTimeImmutable($data['end_date']) : null)
                ->setOwner($owner);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->persist($project);
        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($project)], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $project = $this->em->getRepository(Project::class)->find($id);

        if (!$project) {
            return new JsonResponse(['error' => 'Project not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true) ?? [];

        if (isset($data['name'])) {
            $project->setName($data['name']);
        }

        if (array_key_exists('description', $data)) {
            $project->setDescription($data['description']);
        }

        try {
            if (array_key_exists('start_date', $data)) {
                $project->setStartDate($data['start_date'] ? new \DateTimeImmutable($data['start_date']) : null);
            }

            if (array_key_exists('end_date', $data)) {
                $project->setEndDate($data['end_date'] ? new \DateTimeImmutable($data['end_date']) : null);
            }
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (isset($data['owner_id'])) {
            $owner = $this->em->getRepository(User::class)->find($data['owner_id']);

            if (!$owner) {
                return new JsonResponse(['error' => 'Owner not found by id ' . $data['owner_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $project->setOwner($owner);
        }

        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($project)], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $project = $this->em->getRepository(Project::class)->find($id);

        if (!$project) {
            return new JsonResponse(['error' => 'Project not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($project);
        $this->em->flush();

        return new JsonResponse(['data' => 'Project deleted'], Response::HTTP_OK);
    }

    private function serialize(Project $project): array
    {
        $owner = $project->getOwner();

        return [
            'id'          => $project->getId(),
            'name'        => $project->getName(),
            'description' => $project->getDescription(),
            'start_date'  => $project->getStartDate()?->format('Y-m-d'),
            'end_date'    => $project->getEndDate()?->format('Y-m-d'),
            'owner'       => $owner ? [
                'id'    => $owner->getId(),
                'name'  => $owner->getName(),
                'email' => $owner->getEmail(),
            ] : null,
            'created_at'  => $project->getCreatedAt()->format('c'),
        ];
    }
}