<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ListHelper
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @param array<string, array{0: string, 1: string}> $filterable  param => [type, property]
     */
    public function respond(
        string $entityClass,
        Request $request,
        array $filterable,
        callable $serialize,
        array $orderBy = ['id' => 'ASC'],
    ): JsonResponse {
        $qb = $this->em->createQueryBuilder()->select('e')->from($entityClass, 'e');
        $i = 0;

        foreach ($filterable as $param => $config) {
            [$type, $property] = $config;
            $value = $request->query->get($param);

            if ($type === 'like' && $value !== null && $value !== '') {
                $qb->andWhere("e.$property LIKE :p$i")->setParameter("p$i", '%' . $value . '%');
                $i++;
            }

            if ($type === 'exact' && $value !== null && $value !== '') {
                $qb->andWhere("e.$property = :p$i")
                    ->setParameter("p$i", ctype_digit((string) $value) ? (int) $value : $value);
                $i++;
            }

            if ($type === 'date') {
                $exact = $this->parseDate($value);
                $from = $this->parseDate($request->query->get($param . '_from'));
                $to = $this->parseDate($request->query->get($param . '_to'));

                if ($exact) {
                    $qb->andWhere("e.$property >= :p$i AND e.$property < :p" . ($i + 1))
                        ->setParameter("p$i", $exact)
                        ->setParameter('p' . ($i + 1), $exact->modify('+1 day'));
                    $i += 2;
                }

                if ($from) {
                    $qb->andWhere("e.$property >= :p$i")->setParameter("p$i", $from);
                    $i++;
                }

                if ($to) {
                    $qb->andWhere("e.$property < :p$i")->setParameter("p$i", $to->modify('+1 day'));
                    $i++;
                }
            }
        }

        foreach ($orderBy as $field => $direction) {
            $qb->addOrderBy("e.$field", $direction);
        }

        $perPage = max(1, min((int) $request->query->get('itemsPerPage', 10), 100));
        $page = max(1, (int) $request->query->get('page', 1));

        $qb->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage);

        $paginator = new Paginator($qb);
        $total = count($paginator);
        $items = array_map($serialize, iterator_to_array($paginator, false));

        return new JsonResponse([
            'data' => $items,
            'meta' => [
                'current_page' => $page,
                'itemsPerPage' => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int) ceil($total / $perPage)),
            ],
        ], Response::HTTP_OK);
    }

    private function parseDate(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return (new \DateTimeImmutable((string) $value))->setTime(0, 0);
        } catch (\Exception) {
            return null;
        }
    }
}