<?php

namespace App\Services;

use App\Models\{DailyServicePromotion, PromoCode, ServiceCombo};

class PromotionManagementService
{
    public function createCode(array $data): PromoCode
    {
        return PromoCode::create($data);
    }

    public function toggleCode(PromoCode $code): void
    {
        $code->update(['is_active' => !$code->is_active]);
    }

    public function archiveCode(PromoCode $code): void
    {
        $code->delete();
    }

    public function saveDaily(array $data): DailyServicePromotion
    {
        return DailyServicePromotion::updateOrCreate(
            ['date' => $data['date']],
            [
                'service_id' => $data['service_id'],
                'discount_percent' => $data['discount_percent'],
            ]
        );
    }

    public function archiveDaily(DailyServicePromotion $promotion): void
    {
        $promotion->delete();
    }

    public function createCombo(array $data): ServiceCombo
    {
        return ServiceCombo::create($data);
    }

    public function updateCombo(ServiceCombo $combo, array $data): ServiceCombo
    {
        $combo->update($data);

        return $combo;
    }

    public function archiveCombo(ServiceCombo $combo): void
    {
        $combo->delete();
    }
}