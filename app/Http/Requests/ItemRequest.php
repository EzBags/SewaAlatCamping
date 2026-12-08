<?php

namespace App\Http\Requests;

use App\Models\Item;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=200,min_height=200'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    /** Stok tidak boleh diturunkan di bawah pesanan aktif agar booking yang sudah dibayar tidak jebol. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $item = $this->route('item');
                if (! $item instanceof Item || $validator->errors()->hasAny(['total_stock', 'out_of_service'])) {
                    return;
                }

                $today = CarbonImmutable::today();
                $peak = app(StockService::class)->peakReserved($today, $today->addMonths(6))[$item->id] ?? 0;
                $rentable = (int) $this->input('total_stock') - (int) $this->input('out_of_service');

                if ($rentable < $peak) {
                    $validator->errors()->add('total_stock', "Masih ada pesanan aktif hingga {$peak} unit di hari yang sama dalam 6 bulan ke depan. Stok total dikurangi unit rusak/hilang minimal {$peak}.");
                }
            },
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
            'photo' => 'foto alat',
        ];
    }

    public function messages(): array
    {
        return [
            'out_of_service.lte' => 'Unit rusak/hilang tidak boleh melebihi stok total.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.dimensions' => 'Foto minimal 200 x 200 piksel.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
        ];
    }
}
