<?php

namespace App\Models;

use App\Enums\GenerationStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Generation extends Model
{
    protected $fillable = [
        'user_id',
        'pixelforge_id',
        'idempotency_key',
        'prompt',
        'size',
        'quality',
        'reference_images',
        'status',
        'image_url',
        'image_url_expires_at',
        'estimated_cost',
        'held_amount',
        'actual_cost',
        'provider_cost',
        'usage',
        'rates',
        'error_code',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => GenerationStatus::class,
            'reference_images' => 'array',
            'usage' => 'array',
            'rates' => 'array',
            'image_url_expires_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'estimated_cost' => 'integer',
            'held_amount' => 'integer',
            'actual_cost' => 'integer',
            'provider_cost' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function estimatedCostDisplay(): string
    {
        return Money::formatDisplay($this->estimated_cost);
    }

    public function actualCostDisplay(): ?string
    {
        if ($this->actual_cost === null) {
            return null;
        }

        return Money::formatDisplay($this->actual_cost);
    }

    public function toInertiaArray(): array
    {
        return [
            'id' => $this->id,
            'pixelforge_id' => $this->pixelforge_id,
            'prompt' => $this->prompt,
            'size' => $this->size,
            'quality' => $this->quality,
            'reference_images' => $this->reference_images ?? [],
            'status' => $this->status->value,
            'image_url' => $this->image_url,
            'image_url_expires_at' => $this->image_url_expires_at?->toIso8601String(),
            'estimated_cost' => $this->estimated_cost,
            'estimated_cost_display' => $this->estimatedCostDisplay(),
            'actual_cost' => $this->actual_cost,
            'actual_cost_display' => $this->actualCostDisplay(),
            'provider_cost' => $this->provider_cost,
            'provider_cost_display' => $this->provider_cost !== null
                ? Money::formatDisplay($this->provider_cost)
                : null,
            'error_code' => $this->error_code,
            'error_message' => $this->error_message,
            'created_at' => $this->created_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
        ];
    }
}
