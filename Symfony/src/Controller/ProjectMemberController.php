<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use App\Service\ListHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/project-members', name: 'api_project_members_')]
class ProjectMemberController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private ListHelper $list)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        return $this->list->respond(ProjectMember::class, $request, [
            'id'         => ['exact', 'id'],
            'project_id' => ['exact', 'project'],
            'user_id'    => ['exact', 'user'],
            'team_role'  => ['like', 'teamRole'],
            'joined_at'  => ['date', 'joinedAt'],
        ], $this->serialize(...));
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $member = $this->em->getRepository(ProjectMember::class)->find($id);

        if (!$member) {
            return new JsonResponse(['error' => 'Project member not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['data' => $this->serialize($member)], Response::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        foreach (['project_id', 'user_id'] as $field) {
            if (empty($data[$field])) {
                return new JsonResponse(['error' => "Field '$field' is required"], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $project = $this->em->getRepository(Project::class)->find($data['project_id']);
        $user = $this->em->getRepository(User::class)->find($data['user_id']);

        if (!$project || !$user) {
            return new JsonResponse(['error' => 'Project or user not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $member = (new ProjectMember())
                ->setProject($project)
                ->setUser($user)
                ->setTeamRole($data['team_role'] ?? 'member')
                ->setJoinedAt(isset($data['joined_at']) ? new \DateTimeImmutable($data['joined_at']) : new \DateTimeImmutable());
        } catch (\Exception) {
            return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->persist($member);
        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($member)], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $member = $this->em->getRepository(ProjectMember::class)->find($id);

        if (!$member) {
            return new JsonResponse(['error' => 'Project member not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true) ?? [];

        if (isset($data['project_id'])) {
            $project = $this->em->getRepository(Project::class)->find($data['project_id']);

            if (!$project) {
                return new JsonResponse(['error' => 'Project not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $member->setProject($project);
        }

        if (isset($data['user_id'])) {
            $user = $this->em->getRepository(User::class)->find($data['user_id']);

            if (!$user) {
                return new JsonResponse(['error' => 'User not found'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $member->setUser($user);
        }

        if (isset($data['team_role'])) {
            $member->setTeamRole($data['team_role']);
        }

        if (isset($data['joined_at'])) {
            try {
                $member->setJoinedAt(new \DateTimeImmutable($data['joined_at']));
            } catch (\Exception) {
                return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $this->em->flush();

        return new JsonResponse(['data' => $this->serialize($member)], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $member = $this->em->getRepository(ProjectMember::class)->find($id);

        if (!$member) {
            return new JsonResponse(['error' => 'Project member not found by id ' . $id], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($member);
        $this->em->flush();

        return new JsonResponse(['data' => 'Project member deleted'], Response::HTTP_OK);
    }

    private function serialize(ProjectMember $member): array
    {
        return [
            'id'        => $member->getId(),
            'project'   => [
                'id'   => $member->getProject()->getId(),
                'name' => $member->getProject()->getName(),
            ],
            'user'      => [
                'id'    => $member->getUser()->getId(),
                'name'  => $member->getUser()->getName(),
                'email' => $member->getUser()->getEmail(),
            ],
            'team_role' => $member->getTeamRole(),
            'joined_at' => $member->getJoinedAt()?->format('Y-m-d'),
        ];
    }
}
