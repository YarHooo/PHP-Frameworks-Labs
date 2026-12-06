<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\TaskStatus;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/tasks', name: 'api_tasks_')]
class TaskController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $criteria = [];

        if ($request->query->get('project_id')) {
            $criteria['project'] = (int) $request->query->get('project_id');
        }

        if ($request->query->get('status_id')) {
            $criteria['status'] = (int) $request->query->get('status_id');
        }

        $tasks = $this->em->getRepository(Task::class)->findBy($criteria);

        return new JsonResponse(['data' => array_map([$this, 'serialize'], $tasks)], Response::HTTP_OK);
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

        foreach (['project_id', 'status_id', 'title'] as $field) {
            if (empty($data[$field])) {
                return new JsonResponse(['error' => "Field '$field' is required"], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $project = $this->em->getRepository(Project::class)->find($data['project_id']);
        if (!$project) {
            return new JsonResponse(['error' => 'Project not found by id ' . $data['project_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $status = $this->em->getRepository(TaskStatus::class)->find($data['status_id']);
        if (!$status) {
            return new JsonResponse(['error' => 'Status not found by id ' . $data['status_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $assignee = null;
        if (!empty($data['assignee_id'])) {
            $assignee = $this->em->getRepository(User::class)->find($data['assignee_id']);
            if (!$assignee) {
                return new JsonResponse(['error' => 'Assignee not found by id ' . $data['assignee_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        try {
            $task = (new Task())
                ->setProject($project)
                ->setStatus($status)
                ->setAssignee($assignee)
                ->setTitle($data['title'])
                ->setDescription($data['description'] ?? null)
                ->setPriority((int) ($data['priority'] ?? 1))
                ->setDueDate(!empty($data['due_date']) ? new \DateTimeImmutable($data['due_date']) : null);
        } catch (\Exception $e) {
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

        if (isset($data['project_id'])) {
            $project = $this->em->getRepository(Project::class)->find($data['project_id']);
            if (!$project) {
                return new JsonResponse(['error' => 'Project not found by id ' . $data['project_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $task->setProject($project);
        }

        if (isset($data['status_id'])) {
            $status = $this->em->getRepository(TaskStatus::class)->find($data['status_id']);
            if (!$status) {
                return new JsonResponse(['error' => 'Status not found by id ' . $data['status_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $task->setStatus($status);
        }

        if (array_key_exists('assignee_id', $data)) {
            $assignee = null;
            if (!empty($data['assignee_id'])) {
                $assignee = $this->em->getRepository(User::class)->find($data['assignee_id']);
                if (!$assignee) {
                    return new JsonResponse(['error' => 'Assignee not found by id ' . $data['assignee_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
            $task->setAssignee($assignee);
        }

        if (isset($data['title'])) {
            $task->setTitle($data['title']);
        }

        if (array_key_exists('description', $data)) {
            $task->setDescription($data['description']);
        }

        if (isset($data['priority'])) {
            $task->setPriority((int) $data['priority']);
        }

        if (array_key_exists('due_date', $data)) {
            try {
                $task->setDueDate($data['due_date'] ? new \DateTimeImmutable($data['due_date']) : null);
            } catch (\Exception $e) {
                return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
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
        $assignee = $task->getAssignee();
        $status = $task->getStatus();
        $project = $task->getProject();

        return [
            'id'          => $task->getId(),
            'title'       => $task->getTitle(),
            'description' => $task->getDescription(),
            'priority'    => $task->getPriority(),
            'due_date'    => $task->getDueDate()?->format('Y-m-d'),
            'project'     => $project ? ['id' => $project->getId(), 'name' => $project->getName()] : null,
            'status'      => $status ? ['id' => $status->getId(), 'name' => $status->getName()] : null,
            'assignee'    => $assignee ? ['id' => $assignee->getId(), 'name' => $assignee->getName()] : null,
            'created_at'  => $task->getCreatedAt()->format('c'),
        ];
    }
}