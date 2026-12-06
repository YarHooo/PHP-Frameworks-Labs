<?php

namespace App\Controller;

use App\Entity\Task;
use App\Entity\TaskStatus;
use App\Service\ListHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/task-statuses', name: 'api_task_statuses_')]
class TaskStatusController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private ListHelper $list)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return $this->list->respond(TaskStatus::class, $request, [
            'id'         => ['exact', 'id'],
            'name'       => ['like', 'name'],
            'sort_order' => ['exact', 'sortOrder'],
        ], $this->serialize(...), ['sortOrder' => 'ASC', 'id' => 'ASC']);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $status = $this->em->getRepository(TaskStatus::class)->find($id);

        if (!$status) {
            return new JsonResponse(['error' => 'Task status not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['data' => $this->serialize($status)], Response::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        if (empty($data['name'])) {
            return new JsonResponse(['error' => "Field 'name' is required"], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($this->em->getRepository(TaskStatus::class)->findOneBy(['name' => $data['name']])) {
            return new JsonResponse(['error' => 'Status name already exists'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $status = (new TaskStatus())
            ->setName($data['name'])
            ->setSortOrder((int) ($data['sort_order'] ?? 0));

        $this->em->persist($status);
        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($status)], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $status = $this->em->getRepository(TaskStatus::class)->find($id);

        if (!$status) {
            return new JsonResponse(['error' => 'Task status not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true) ?? [];

        if (isset($data['name'])) {
            $existing = $this->em->getRepository(TaskStatus::class)->findOneBy(['name' => $data['name']]);

            if ($existing && $existing->getId() !== $status->getId()) {
                return new JsonResponse(['error' => 'Status name already exists'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $status->setName($data['name']);
        }

        if (isset($data['sort_order'])) {
            $status->setSortOrder((int) $data['sort_order']);
        }

        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($status)], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $status = $this->em->getRepository(TaskStatus::class)->find($id);

        if (!$status) {
            return new JsonResponse(['error' => 'Task status not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        if ($this->em->getRepository(Task::class)->findOneBy(['status' => $status])) {
            return new JsonResponse(['error' => 'Cannot delete status that is used by tasks'], Response::HTTP_CONFLICT);
        }

        $this->em->remove($status);
        $this->em->flush();

        return new JsonResponse(['data' => 'Task status deleted'], Response::HTTP_OK);
    }

    private function serialize(TaskStatus $status): array
    {
        return [
            'id'         => $status->getId(),
            'name'       => $status->getName(),
            'sort_order' => $status->getSortOrder(),
        ];
    }
}