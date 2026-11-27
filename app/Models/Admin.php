<?php

namespace App\Models;

use App\Enums\AdminRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Admin extends Model
{
    protected $fillable = [
        'user_id',
        'role',
    ];

    protected function casts(): array
    {
        return [
            'role' => AdminRole::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOperator(): bool
    {
        return $this->role === AdminRole::Operator;
    }

    public function canMutate(): bool
    {
        return $this->role->canMutate();
    }
}
