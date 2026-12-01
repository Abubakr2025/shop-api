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
    public function show(Product $product)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        //
    }
}
