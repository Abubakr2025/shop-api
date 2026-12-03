<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateProductRequest extends FormRequest{
    
    public function authorize():bool
    {
        return true;
    }

    public function rules() : array
    {
        /** @var \App\Models\Product|null $product */
        $product = $this->route('product');
        $productId = $product?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'slug' => ['sometimes', 'required', 'string', 'max:160', 'alpha_dash', Rule::unique('products', 'slug')->ignore($productId)],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'price_minor' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000000'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
        ];
    }    

    public function messages():array
    {
        return [
            'name.max'          => 'Название не должно превышать 150 символов.',
            'slug.alpha_dash'   => 'Slug может содержать только буквы, цифры, дефис и подчёркивание.',
            'slug.unique'       => 'Такой slug уже используется.',
            'description.max'   => 'Описание не должно превышать 5000 символов.',
            'price_minor.min'   => 'Цена должна быть положительной.',
            'price_minor.max'   => 'Цена слишком большая.',
            'stock.min'         => 'Остаток не может быть отрицательным.',
            'stock.max'         => 'Слишком большой остаток.',
        ];
    }
}
