<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['staff', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'daily_rate' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'deposit' => ['required', 'integer', 'min:0', 'max:10000000'],
            'replacement_cost' => ['required', 'integer', 'min:0', 'max:50000000'],
            'total_stock' => ['required', 'integer', 'min:0', 'max:1000'],
            'out_of_service' => ['required', 'integer', 'min:0', 'lte:total_stock'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'kategori',
            'name' => 'nama alat',
            'daily_rate' => 'tarif harian',
            'replacement_cost' => 'biaya ganti',
            'total_stock' => 'stok total',
            'out_of_service' => 'unit rusak/hilang',
        ];
    }

    public function messages(): array
    {
        return ['out_of_service.lte' => 'Unit rusak/hilang tidak boleh melebihi stok total.'];
    }
}
