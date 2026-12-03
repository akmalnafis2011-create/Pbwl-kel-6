<?php

namespace App\Models;

use Database\Factories\VisitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasFactory;

    public const STATUS_WAITING = 'Menunggu';
    public const STATUS_VISITING = 'Sedang Berkunjung';
    public const STATUS_COMPLETED = 'Selesai';

    public const STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_VISITING,
        self::STATUS_COMPLETED,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'visit_number',
        'guest_id',
        'purpose',
        'person_to_meet',
        'visit_date',
        'check_in_time',
        'signature',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
        ];
    }

    /**
     * Get the guest associated with this visit.
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /**
     * Generate a unique sequential visit number in format BT-YYYY-00001.
     */
    public static function generateVisitNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = "BT-{$year}-";

        return DB::transaction(function () use ($prefix) {
            $latestNumber = static::query()
                ->where('visit_number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('visit_number')
                ->value('visit_number');

            $nextSequence = 1;
            if ($latestNumber) {
                $parts = explode('-', $latestNumber);
                $lastSequence = (int) end($parts);
                $nextSequence = $lastSequence + 1;
            }

            return $prefix . str_pad((string) $nextSequence, 5, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Get the public URL for the stored signature image.
     */
    public function getSignatureUrlAttribute(): ?string
    {
        if (! $this->signature) {
            return null;
        }

        return Storage::disk('public')->url($this->signature);
    }

    /**
     * Get Tailwind CSS badge classes for the visit status.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_VISITING => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20',
            self::STATUS_COMPLETED => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            default => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
        };
    }

    /**
     * Get formatted check-in time (HH:MM).
     */
    public function getFormattedCheckInTimeAttribute(): string
    {
        return substr((string) $this->check_in_time, 0, 5);
    }
}
