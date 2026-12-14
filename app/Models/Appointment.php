<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use SoftDeletes;

    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'client_id',
        'service_id',
        'service_combo_id',
        'master_id',
        'appointment_date',
        'status',
        'discount_percent',
        'promo_code_id',
        'promo_discount_percent',
        'promo_code_text',
        'cancellation_reason',
    ];

    protected $casts = [
        'appointment_date' => 'datetime',
        'discount_percent' => 'integer',
        'promo_discount_percent' => 'integer',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function serviceCombo()
    {
        return $this->belongsTo(ServiceCombo::class);
    }

    public function hasDiscount(): bool
    {
        return ($this->discount_percent !== null && $this->discount_percent > 0) || ($this->promo_discount_percent !== null && $this->promo_discount_percent > 0);
    }

    public function getFinalPriceAttribute(): float
    {
        $price = (float) $this->service->price;

        $discount = max((int) $this->discount_percent, (int) $this->promo_discount_percent);
        $servicePrice = $discount > 0 ? round($price * (1 - $discount / 100), 2) : $price;
        return $servicePrice + (float) $this->extras()->sum('appointment_extra_pivot.price');
    }

    public function getPromotionLabelAttribute(): ?string
    {
        if ($this->service_combo_id) {
            return 'Комбо';
        }

        if ($this->promo_code_text) {
            return 'Промокод ' . $this->promo_code_text;
        }

        if ($this->hasDiscount()) {
            return 'Услуга дня';
        }

        return null;
    }

    public function promoCode()
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function extras()
    {
        return $this->belongsToMany(AppointmentExtra::class, 'appointment_extra_pivot')->withPivot('price')->withTimestamps();
    }

    public function master()
    {
        return $this->belongsTo(User::class, 'master_id');
    }
}