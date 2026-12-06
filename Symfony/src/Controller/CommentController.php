<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Task;
use App\Entity\User;
use App\Service\ListHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/comments', name: 'api_comments_')]
class CommentController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private ListHelper $list
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return $this->list->respond(Comment::class, $request, [
            'id'      => ['exact', 'id'],
            'task_id' => ['exact', 'task'],
            'user_id' => ['exact', 'user'],
            'body'    => ['like', 'body'],
            'created_at' => ['date', 'createdAt'],
        ], $this->serialize(...));
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $comment = $this->em->getRepository(Comment::class)->find($id);

        if (!$comment) {
            return new JsonResponse(['error' => 'Comment not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['data' => $this->serialize($comment)], Response::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        foreach (['task_id', 'user_id', 'body'] as $field) {
            if (empty($data[$field])) {
                return new JsonResponse(['error' => "Field '$field' is required"], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $task = $this->em->getRepository(Task::class)->find($data['task_id']);

        if (!$task) {
            return new JsonResponse(['error' => 'Task not found by id ' . $data['task_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = $this->em->getRepository(User::class)->find($data['user_id']);

        if (!$user) {
            return new JsonResponse(['error' => 'User not found by id ' . $data['user_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $comment = (new Comment())
            ->setTask($task)
            ->setUser($user)
            ->setBody($data['body']);

        $this->em->persist($comment);
        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($comment)], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $comment = $this->em->getRepository(Comment::class)->find($id);

        if (!$comment) {
            return new JsonResponse(['error' => 'Comment not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true) ?? [];

        if (empty($data['body'])) {
            return new JsonResponse(['error' => "Field 'body' is required"], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $comment->setBody($data['body']);

        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($comment)], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $comment = $this->em->getRepository(Comment::class)->find($id);

        if (!$comment) {
            return new JsonResponse(['error' => 'Comment not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($comment);
        $this->em->flush();

        return new JsonResponse(['data' => 'Comment deleted'], Response::HTTP_OK);
    }

    private function serialize(Comment $comment): array
    {
        $task = $comment->getTask();
        $user = $comment->getUser();

        return [
            'id'         => $comment->getId(),
            'body'       => $comment->getBody(),
            'task'       => $task ? ['id' => $task->getId(), 'title' => $task->getTitle()] : null,
            'user'       => $user ? ['id' => $user->getId(), 'name' => $user->getName()] : null,
            'created_at' => $comment->getCreatedAt()->format('c'),
        ];
    }
}
