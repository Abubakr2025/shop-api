<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\Product;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Requests\StoreProductRequest;
use App\Actions\Products\CreateProductAction;
use App\Actions\Products\DeleteProductAction;
use App\Actions\Products\UpdateProductAction;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[OA\Info(
    version: '1.0.0',
    title: 'Shop API',
    description: 'API интернет-магазина на Laravel 13',
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
)]
final class ProductController extends Controller
{
    #[OA\Get(
        path: '/api/v1/products',
        summary: 'Получить список товаров',
        tags: ['Products'],
        responses: [
            new OA\Response(response: 200, description: 'Успешный список товаров'),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $products = Product::query()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return ProductResource::collection($products);
    }

    #[OA\Post(
        path: '/api/v1/products',
        summary: 'Создать новый товар (только админ)',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'slug', 'price_minor'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'iPhone 15'),
                    new OA\Property(property: 'slug', type: 'string', example: 'iphone-15'),
                    new OA\Property(property: 'price_minor', type: 'integer', example: 100000),
                    new OA\Property(property: 'stock', type: 'integer', example: 5),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Товар создан'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
            new OA\Response(response: 403, description: 'Доступ запрещен'),
        ]
    )]
    public function store(StoreProductRequest $request, CreateProductAction $action): JsonResponse
    {
        // Проверяем права (через Policy)
        Gate::authorize('create', Product::class);

        // Вызываем Action и передаем ему валидированные данные
        $product = $action->execute($request->validated());

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    #[OA\Get(
        path: '/api/v1/products/{product}',
        summary: 'Получить один товар',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'product',
                in: 'path',
                required: true,
                description: 'ID товара',
                schema: new OA\Schema(type: 'integer', example: 5)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Товар найден',
                content: new OA\JsonContent(ref: '#/components/schemas/Product')
            ),
            new OA\Response(response: 404, description: 'Товар не найден'),
        ]
    )]
    public function show(Product $product): JsonResponse
    {
        return (new ProductResource($product))
            ->response()
            ->setStatusCode(200);
    }

    #[OA\Put(
        path: '/api/v1/products/{product}',
        summary: 'Обновить товар (только админ)',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'product',
                in: 'path',
                required: true,
                description: 'ID товара',
                schema: new OA\Schema(type: 'integer', example: 5)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            description: 'Все поля опциональны (PATCH-семантика)',
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name',        type: 'string',  maxLength: 150, example: 'iPhone 15 Pro'),
                    new OA\Property(property: 'slug',        type: 'string',  maxLength: 160, example: 'iphone-15-pro'),
                    new OA\Property(property: 'description', type: 'string',  nullable: true, maxLength: 5000),
                    new OA\Property(property: 'price_minor', type: 'integer', minimum: 1, maximum: 100000000, example: 199900),
                    new OA\Property(property: 'stock',       type: 'integer', minimum: 0, maximum: 1000000,   example: 10),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Товар обновлён',
                content: new OA\JsonContent(ref: '#/components/schemas/Product')
            ),
            new OA\Response(response: 401, description: 'Не авторизован'),
            new OA\Response(response: 403, description: 'Доступ запрещён (не админ)'),
            new OA\Response(response: 404, description: 'Товар не найден'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
        ]
    )]
    #[OA\Patch(
        path: '/api/v1/products/{product}',
        summary: 'Частично обновить товар (только админ)',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'product',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 5)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name',        type: 'string',  maxLength: 150),
                    new OA\Property(property: 'slug',        type: 'string',  maxLength: 160),
                    new OA\Property(property: 'description', type: 'string',  nullable: true, maxLength: 5000),
                    new OA\Property(property: 'price_minor', type: 'integer', minimum: 1, maximum: 100000000),
                    new OA\Property(property: 'stock',       type: 'integer', minimum: 0, maximum: 1000000),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Товар обновлён',
                content: new OA\JsonContent(ref: '#/components/schemas/Product')
            ),
            new OA\Response(response: 401, description: 'Не авторизован'),
            new OA\Response(response: 403, description: 'Доступ запрещён'),
            new OA\Response(response: 404, description: 'Товар не найден'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
        ]
    )]
    public function update(UpdateProductRequest $request, Product $product, UpdateProductAction $action): JsonResponse
    {
        Gate::authorize('update', $product);

        $product = $action->execute($product, $request->validated());

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Remove the specified resource from storage.
     */
    #[OA\Delete(
        path: '/api/v1/products/{product}',
        summary: 'Удалить товар (только админ)',
        security: [['bearerAuth' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'product',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 5)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Товар удалён'),
            new OA\Response(response: 401, description: 'Не авторизован'),
            new OA\Response(response: 403, description: 'Доступ запрещён'),
            new OA\Response(response: 404, description: 'Товар не найден'),
        ]
    )]
    public function destroy(Product $product, DeleteProductAction $action): JsonResponse
    {
        Gate::authorize('delete', $product);

        $deleted = $action->execute($product);
        if (!$deleted) {
            return response()->json(['message' => 'Не удалось удалить товар'], 500);
        }

        return response()->json([
            'message' => 'Товар удалён',
        ], 200);
    }
}
