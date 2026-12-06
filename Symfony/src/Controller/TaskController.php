<?php

namespace App\Controller;

use App\Entity\Task;
use App\Entity\Project;
use App\Entity\User;
use App\Entity\TaskStatus;
use App\Service\ListHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/tasks', name: 'api_tasks_')]
class TaskController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private ListHelper $list)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return $this->list->respond(Task::class, $request, [
            'id'          => ['exact', 'id'],
            'project_id'  => ['exact', 'project'],
            'assignee_id' => ['exact', 'assignee'],
            'status_id'   => ['exact', 'status'],
            'title'       => ['like', 'title'],
            'description' => ['like', 'description'],
            'priority'    => ['exact', 'priority'],
            'due_date'    => ['date', 'dueDate'],
            'created_at'  => ['date', 'createdAt'],
        ], $this->serialize(...));
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $task = $this->em->getRepository(Task::class)->find($id);

        if (!$task) {
            return new JsonResponse(['error' => 'Task not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['data' => $this->serialize($task)], Response::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        foreach (['title', 'project_id', 'status_id'] as $field) {
            if (empty($data[$field])) {
                return new JsonResponse(['error' => "Field '$field' is required"], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $project = $this->em->getRepository(Project::class)->find($data['project_id']);
        $status = $this->em->getRepository(TaskStatus::class)->find($data['status_id']);

        if (!$project || !$status) {
            return new JsonResponse(['error' => 'Project or status not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $assignee = null;

        if (!empty($data['assignee_id'])) {
            $assignee = $this->em->getRepository(User::class)->find($data['assignee_id']);

            if (!$assignee) {
                return new JsonResponse(['error' => 'Assignee not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        try {
            $task = (new Task())
                ->setTitle($data['title'])
                ->setDescription($data['description'] ?? null)
                ->setPriority((int) ($data['priority'] ?? 1))
                ->setDueDate(isset($data['due_date']) ? new \DateTimeImmutable($data['due_date']) : null)
                ->setProject($project)
                ->setStatus($status)
                ->setAssignee($assignee);
        } catch (\Exception) {
            return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->persist($task);
        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($task)], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $task = $this->em->getRepository(Task::class)->find($id);

        if (!$task) {
            return new JsonResponse(['error' => 'Task not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true) ?? [];

        if (isset($data['title'])) {
            $task->setTitle($data['title']);
        }

        if (array_key_exists('description', $data)) {
            $task->setDescription($data['description']);
        }

        if (isset($data['priority'])) {
            $task->setPriority((int) $data['priority']);
        }

        try {
            if (array_key_exists('due_date', $data)) {
                $task->setDueDate($data['due_date'] ? new \DateTimeImmutable($data['due_date']) : null);
            }
        } catch (\Exception) {
            return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (isset($data['project_id'])) {
            $project = $this->em->getRepository(Project::class)->find($data['project_id']);

            if (!$project) {
                return new JsonResponse(['error' => 'Project not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $task->setProject($project);
        }

        if (isset($data['status_id'])) {
            $status = $this->em->getRepository(TaskStatus::class)->find($data['status_id']);

            if (!$status) {
                return new JsonResponse(['error' => 'Status not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $task->setStatus($status);
        }

        if (array_key_exists('assignee_id', $data)) {
            $assignee = $data['assignee_id']
                ? $this->em->getRepository(User::class)->find($data['assignee_id'])
                : null;

            if ($data['assignee_id'] && !$assignee) {
                return new JsonResponse(['error' => 'Assignee not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $task->setAssignee($assignee);
        }

        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($task)], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $task = $this->em->getRepository(Task::class)->find($id);

        if (!$task) {
            return new JsonResponse(['error' => 'Task not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($task);
        $this->em->flush();

        return new JsonResponse(['data' => 'Task deleted'], Response::HTTP_OK);
    }

    private function serialize(Task $task): array
    {
        return [
            'id'          => $task->getId(),
            'title'       => $task->getTitle(),
            'description' => $task->getDescription(),
            'priority'    => $task->getPriority(),
            'due_date'    => $task->getDueDate()?->format('Y-m-d'),
            'project'     => [
                'id'   => $task->getProject()->getId(),
                'name' => $task->getProject()->getName(),
            ],
            'assignee'    => $task->getAssignee() ? [
                'id'   => $task->getAssignee()->getId(),
                'name' => $task->getAssignee()->getName(),
            ] : null,
            'status'      => [
                'id'   => $task->getStatus()->getId(),
                'name' => $task->getStatus()->getName(),
            ],
            'created_at'  => $task->getCreatedAt()->format('c'),
        ];
    }
}
