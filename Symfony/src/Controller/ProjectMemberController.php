<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/project-members', name: 'api_project_members_')]
class ProjectMemberController extends AbstractController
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

        if ($request->query->get('user_id')) {
            $criteria['user'] = (int) $request->query->get('user_id');
        }

        $members = $this->em->getRepository(ProjectMember::class)->findBy($criteria);

        return new JsonResponse(['data' => array_map([$this, 'serialize'], $members)], Response::HTTP_OK);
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
        if (!$project) {
            return new JsonResponse(['error' => 'Project not found by id ' . $data['project_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = $this->em->getRepository(User::class)->find($data['user_id']);
        if (!$user) {
            return new JsonResponse(['error' => 'User not found by id ' . $data['user_id']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $alreadyMember = $this->em->getRepository(ProjectMember::class)->findOneBy([
            'project' => $project,
            'user'    => $user,
        ]);

        if ($alreadyMember) {
            return new JsonResponse(['error' => 'User is already a member of this project'], Response::HTTP_CONFLICT);
        }

        try {
            $joinedAt = !empty($data['joined_at']) ? new \DateTimeImmutable($data['joined_at']) : new \DateTimeImmutable();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $member = (new ProjectMember())
            ->setProject($project)
            ->setUser($user)
            ->setTeamRole($data['team_role'] ?? 'member')
            ->setJoinedAt($joinedAt);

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

        if (isset($data['team_role'])) {
            $member->setTeamRole($data['team_role']);
        }

        if (array_key_exists('joined_at', $data)) {
            try {
                $member->setJoinedAt($data['joined_at'] ? new \DateTimeImmutable($data['joined_at']) : null);
            } catch (\Exception $e) {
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
        $project = $member->getProject();
        $user = $member->getUser();

        return [
            'id'        => $member->getId(),
            'team_role' => $member->getTeamRole(),
            'joined_at' => $member->getJoinedAt()?->format('c'),
            'project'   => $project ? ['id' => $project->getId(), 'name' => $project->getName()] : null,
            'user'      => $user ? ['id' => $user->getId(), 'name' => $user->getName()] : null,
        ];
    }
}