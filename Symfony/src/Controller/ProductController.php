<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductController
{
    private const PRODUCTS = [
        [
            'id' => 1,
            'name' => 'Laptop',
            'description' => 'Gaming laptop',
            'price' => 1200
        ],
        [
            'id' => 2,
            'name' => 'Phone',
            'description' => 'Smartphone',
            'price' => 800
        ]
    ];

    #[Route('/products', name: 'get_products', methods: ['GET'])]
    public function getProducts(): JsonResponse
    {
        return new JsonResponse(['data' => self::PRODUCTS], Response::HTTP_OK);
    }

    #[Route('/products/{id}', name: 'get_product_item', methods: ['GET'])]
    public function getProductItem(int $id): JsonResponse
    {
        foreach (self::PRODUCTS as $product) {
            if ($product['id'] === $id) {
                return new JsonResponse(['data' => $product], Response::HTTP_OK);
            }
        }

        return new JsonResponse(
            ['data' => ['error' => 'Not found product by id ' . $id]],
            Response::HTTP_NOT_FOUND
        );
    }

    #[Route('/products', name: 'post_products', methods: ['POST'])]
    public function createProduct(Request $request): JsonResponse
    {
        $requestData = json_decode($request->getContent(), true);

        if (!is_array($requestData) ||
            !isset($requestData['name'], $requestData['description'], $requestData['price'])) {
            return new JsonResponse(['error' => 'Invalid product data'], Response::HTTP_BAD_REQUEST);
        }

        $newProduct = [
            'id' => random_int(3, 1000),
            'name' => $requestData['name'],
            'description' => $requestData['description'],
            'price' => $requestData['price']
        ];

        return new JsonResponse(['data' => $newProduct], Response::HTTP_CREATED);
    }

    #[Route('/products/{id}', name: 'put_products', methods: ['PUT'])]
    public function updateProduct(int $id, Request $request): JsonResponse
    {
        $requestData = json_decode($request->getContent(), true);

        foreach (self::PRODUCTS as $product) {
            if ($product['id'] === $id) {
                $updatedProduct = array_merge($product, $requestData ?? []);

                return new JsonResponse(['data' => $updatedProduct], Response::HTTP_OK);
            }
        }

        return new JsonResponse(
            ['data' => ['error' => 'Not found product by id ' . $id]],
            Response::HTTP_NOT_FOUND
        );
    }

    #[Route('/products/{id}', name: 'delete_products', methods: ['DELETE'])]
    public function deleteProduct(int $id): JsonResponse
    {
        foreach (self::PRODUCTS as $product) {
            if ($product['id'] === $id) {
                return new JsonResponse(['message' => 'Product deleted successfully'], Response::HTTP_OK);
            }
        }

        return new JsonResponse(
            ['data' => ['error' => 'Not found product by id ' . $id]],
            Response::HTTP_NOT_FOUND
        );
    }
}
