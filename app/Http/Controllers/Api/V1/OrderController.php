<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Actions\Orders\PlaceOrderData;
use App\Actions\Orders\PlaceOrderAction;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderController extends Controller
{
    #[OA\Post(
        path: '/api/v1/orders',
        summary: 'Создать заказ',
        security: [['bearerAuth' => []]],
        tags: ['Orders'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['items'],
                properties: [
                    new OA\Property(
                        property: 'items',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'product_id', type: 'integer', example: 1),
                                new OA\Property(property: 'qty', type: 'integer', example: 2),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Заказ создан'),
            new OA\Response(response: 409, description: 'Недостаточно товара на складе'),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
        ]
    )]
    public function store(Request $request, PlaceOrderAction $action): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $order = $action->execute(new PlaceOrderData(
            userId: $request->user()->id,
            items: $validated['items'],
        ));

        return response()->json([
            'message' => 'Заказ успешно создан',
            'order_id' => $order->id,
            'total' => $order->total_minor / 100,
        ], 201);
    }

    #[OA\Get(
        path: '/api/v1/orders',
        summary: 'Получить список своих заказов',
        security: [['bearerAuth' => []]],
        tags: ['Orders'],
        responses: [
            new OA\Response(response: 200, description: 'Список заказов пользователя'),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()
            ->orders()
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return OrderResource::collection($orders);
    }
}
