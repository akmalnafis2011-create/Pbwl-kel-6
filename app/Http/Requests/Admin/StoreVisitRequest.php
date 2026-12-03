<?php

namespace App\Http\Requests\Admin;

use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'guest_id' => ['required', 'exists:guests,id'],
            'purpose' => ['required', 'string', 'max:255'],
            'person_to_meet' => ['required', 'string', 'max:255'],
            'visit_date' => ['required', 'date'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'status' => ['required', Rule::in(Visit::STATUSES)],
            'signature' => ['nullable', 'string', 'regex:/^data:image\/(png|jpeg|webp);base64,.+/s'],
        ];
    }

    public function messages(): array
    {
        return [
            'guest_id.required' => 'Silakan pilih tamu terlebih dahulu.',
            'guest_id.exists' => 'Data tamu yang dipilih tidak ditemukan.',
            'purpose.required' => 'Tujuan kunjungan wajib diisi.',
            'person_to_meet.required' => 'Pihak yang ditemui wajib diisi.',
            'visit_date.required' => 'Tanggal kunjungan wajib diisi.',
            'visit_date.date' => 'Format tanggal kunjungan tidak valid.',
            'check_in_time.required' => 'Jam masuk wajib diisi.',
            'check_in_time.date_format' => 'Format jam masuk harus HH:MM.',
            'status.required' => 'Status kunjungan wajib dipilih.',
            'status.in' => 'Status kunjungan tidak valid.',
            'signature.regex' => 'Format tanda tangan digital tidak valid.',
        ];
    }
}
