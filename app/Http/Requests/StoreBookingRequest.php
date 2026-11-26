<?php

namespace App\Http\Requests;

use App\Services\BookingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // tamu boleh reservasi; booking ditautkan ke akun bila login
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addMonths(6)->toDateString()],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'packages' => ['nullable', 'array'],
            'packages.*' => ['nullable', 'integer', 'min:0', 'max:20'],
            'contact_name' => ['required', 'string', 'min:3', 'max:120'],
            'contact_email' => ['required', 'email:rfc', 'max:160'],
            'contact_phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'agree' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['start_date', 'end_date'])) {
                    return;
                }
                $days = Carbon::parse($this->start_date)->diffInDays(Carbon::parse($this->end_date)) + 1;
                if ($days > BookingService::MAX_DAYS) {
                    $validator->errors()->add('end_date', 'Lama sewa maksimal '.BookingService::MAX_DAYS.' hari per reservasi.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Tanggal mulai paling cepat hari ini.',
            'start_date.before_or_equal' => 'Reservasi hanya bisa dibuat maksimal 6 bulan ke depan.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'contact_phone.regex' => 'Gunakan nomor HP Indonesia, mis. 081234567890.',
            'agree.accepted' => 'Centang persetujuan syarat sewa untuk melanjutkan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal selesai',
            'contact_name' => 'nama',
            'contact_email' => 'email',
            'contact_phone' => 'nomor HP',
            'notes' => 'catatan',
        ];
    }
}
