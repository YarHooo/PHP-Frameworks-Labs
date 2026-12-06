<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProductController extends Controller
{
    private const PRODUCTS = [
        ['id' => 1, 'name' => 'Laptop', 'description' => 'Gaming laptop', 'price' => 1200],
        ['id' => 2, 'name' => 'Phone', 'description' => 'Smartphone', 'price' => 800],
    ];

    public function index()
    {
        return response()->json(['data' => self::PRODUCTS], 200);
    }

    public function show(int $id)
    {
        foreach (self::PRODUCTS as $product) {
            if ($product['id'] === $id) {
                return response()->json(['data' => $product], 200);
            }
        }

        return response()->json(['error' => 'Product not found'], 404);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'description' => 'required|string',
            'price' => 'required|numeric',
        ]);

        $product = array_merge(['id' => random_int(3, 1000)], $validated);

        return response()->json(['data' => $product], 201);
    }

    public function update(Request $request, int $id)
    {
        foreach (self::PRODUCTS as $product) {
            if ($product['id'] === $id) {
                $updatedProduct = array_merge($product, $request->all());

                return response()->json(['data' => $updatedProduct], 200);
            }
        }

        return response()->json(['error' => 'Product not found'], 404);
    }

    public function destroy(int $id)
    {
        foreach (self::PRODUCTS as $product) {
            if ($product['id'] === $id) {
                return response()->json(['message' => 'Product deleted successfully'], 200);
            }
        }

        return response()->json(['error' => 'Product not found'], 404);
    }
}