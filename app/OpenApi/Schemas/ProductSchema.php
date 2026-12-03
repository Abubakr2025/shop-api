<?php
declare(strict_types=1);

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Product',
    type: 'object',
    required: ['id', 'name', 'slug', 'price_minor', 'stock'],
    properties: [
        new OA\Property(property: 'id',          type: 'integer', example: 5),
        new OA\Property(property: 'name',        type: 'string',  example: 'iPhone 15'),
        new OA\Property(property: 'slug',        type: 'string',  example: 'iphone-15'),
        new OA\Property(property: 'description', type: 'string',  nullable: true),
        new OA\Property(property: 'price_minor', type: 'integer', example: 100000),
        new OA\Property(property: 'price',       type: 'number',  format: 'float', example: 1000.00),
        new OA\Property(property: 'stock',       type: 'integer', example: 5),
        new OA\Property(property: 'created_at',  type: 'string',  format: 'date-time'),
        new OA\Property(property: 'updated_at',  type: 'string',  format: 'date-time'),
    ]
)]
final class ProductSchema
{
}
