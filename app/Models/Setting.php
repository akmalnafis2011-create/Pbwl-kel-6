<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'institution_name',
        'logo',
        'address',
        'phone',
        'email',
        'website',
        'description',
    ];

    /**
     * Retrieve the active institution setting or a sensible fallback instance.
     */
    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'institution_name' => config('app.name', 'Instansi Pemerintah'),
            'address' => 'Jl. Merdeka No. 1, Indonesia',
            'phone' => '(021) 555-0100',
            'email' => 'info@instansi.go.id',
            'website' => 'https://instansi.go.id',
            'description' => 'Sistem Buku Tamu Digital untuk pencatatan kunjungan tamu secara cepat, aman, dan tertib.',
        ]);
    }

    /**
     * Get the public URL for the uploaded institution logo.
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        return Storage::disk('public')->url($this->logo);
    }
}
