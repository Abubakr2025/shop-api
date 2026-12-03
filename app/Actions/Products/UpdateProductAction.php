<?php

declare(strict_types=1);

namespace App\Actions\Products;

use App\Models\Product;

final class UpdateProductAction{

    public function execute(Product $product, array $data) : Product
    {
        $product->update($data);
        
        return $product;
    }
}
