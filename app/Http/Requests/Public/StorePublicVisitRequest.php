<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class StorePublicVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge([
                'phone' => preg_replace('/[\s\-().]+/', '', (string) $this->input('phone')),
            ]);
        }

        if ($this->filled('nik')) {
            $this->merge([
                'nik' => preg_replace('/\s+/', '', (string) $this->input('nik')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits:16'],
            'institution' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)[0-9]{7,14}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'purpose' => ['required', 'string', 'max:255'],
            'person_to_meet' => ['required', 'string', 'max:255'],
            'visit_date' => ['required', 'date'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'signature' => ['required', 'string', 'regex:/^data:image\/(png|jpeg|webp);base64,.+/s'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'institution.required' => 'Instansi atau asal wajib diisi.',
            'institution.max' => 'Instansi/asal maksimal 255 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid. Gunakan format Indonesia (contoh: 081234567890).',
            'address.max' => 'Alamat maksimal 1000 karakter.',
            'purpose.required' => 'Tujuan kunjungan wajib diisi.',
            'purpose.max' => 'Tujuan kunjungan maksimal 255 karakter.',
            'person_to_meet.required' => 'Nama atau pihak yang ditemui wajib diisi.',
            'person_to_meet.max' => 'Pihak yang ditemui maksimal 255 karakter.',
            'visit_date.required' => 'Tanggal kunjungan wajib diisi.',
            'visit_date.date' => 'Format tanggal kunjungan tidak valid.',
            'check_in_time.required' => 'Jam masuk wajib diisi.',
            'check_in_time.date_format' => 'Format jam masuk harus HH:MM (contoh: 09:30).',
            'signature.required' => 'Tanda tangan digital wajib diisi dan disimpan.',
            'signature.regex' => 'Format tanda tangan digital tidak valid. Silakan gambar ulang tanda tangan Anda.',
        ];
    }
}
