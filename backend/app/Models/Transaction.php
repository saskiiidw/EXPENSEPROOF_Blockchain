<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_REGISTERED = 'registered';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'transaction_code',
        'reference_transaction_id',
        'name',
        'type',
        'amount',
        'category',
        'transaction_date',
        'description',
        'data_hash',
        'blockchain_tx_hash',
        'block_number',
        'registered_at',
        'registration_status',
        'registration_error',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'registered_at' => 'datetime',
            'block_number' => 'integer',
        ];
    }

    public function referenceTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reference_transaction_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(self::class, 'reference_transaction_id');
    }

    public function isRegistered(): bool
    {
        return $this->registration_status === self::STATUS_REGISTERED;
    }

    public function canRetry(): bool
    {
        return in_array($this->registration_status, [self::STATUS_FAILED, self::STATUS_PENDING], true);
    }

    public function formattedAmount(): string
    {
        return 'Rp ' . number_format((float) $this->amount, 0, ',', '.');
    }
}
