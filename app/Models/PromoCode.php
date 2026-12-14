<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'discount_percent', 'is_active', 'expires_at', 'created_by'];

    protected $casts = ['is_active' => 'boolean', 'expires_at' => 'date', 'discount_percent' => 'integer'];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function isUsable(): bool
    {
        return $this->is_active && (!$this->expires_at || $this->expires_at->isToday() || $this->expires_at->isFuture());
    }
}