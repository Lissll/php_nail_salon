<?php

namespace App\Http\Controllers;

use App\Models\DailyServicePromotion;
use App\Models\Service;
use App\Models\ServiceCombo;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use App\Services\PromotionManagementService;

class PromotionController extends Controller
{
    public function __construct(private readonly PromotionManagementService $promotions) {}
    public function manage()
    {
        $services = Service::orderBy('name')->get();
        $dailyPromotions = DailyServicePromotion::with('service')
            ->orderByDesc('date')
            ->get();
        $combos = ServiceCombo::with(['service1', 'service2'])->orderByDesc('created_at')->get();
        $promoCodes = PromoCode::withCount('appointments')->orderByDesc('created_at')->get();

        return view('promotions.manage', compact('services', 'dailyPromotions', 'combos', 'promoCodes'));
    }


    public function storeCode(Request $request)
    {
        $request->merge(['code' => mb_strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[\pL\pN _-]+$/u', 'unique:promo_codes,code'],
            'discount_percent' => 'required|integer|min:1|max:90',
            'expires_at' => 'nullable|date|after_or_equal:today',
        ]);
        $data['created_by'] = $request->user()->id;
        $this->promotions->createCode($data);
        return redirect()->route('promotions.manage')->with('success', 'Промокод создан');
    }

    public function toggleCode(PromoCode $promoCode)
    {
        $this->promotions->toggleCode($promoCode);
        return back()->with('success', 'Статус промокода обновлён');
    }

    public function destroyCode(PromoCode $promoCode)
    {
        $this->promotions->archiveCode($promoCode);
        return back()->with('success', 'Промокод удалён');
    }

    public function storeDaily(Request $request)
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'date' => 'required|date',
            'discount_percent' => 'required|integer|min:1|max:99',
        ]);

        $this->promotions->saveDaily($validated);

        return redirect()->route('promotions.manage')
            ->with('success', 'Услуга дня успешно сохранена');
    }

    public function destroyDaily(DailyServicePromotion $dailyServicePromotion)
    {
        $this->promotions->archiveDaily($dailyServicePromotion);

        return redirect()->route('promotions.manage')
            ->with('success', 'Услуга дня удалена');
    }

    public function storeCombo(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'service_id_1' => 'required|exists:services,id|different:service_id_2',
            'service_id_2' => 'required|exists:services,id|different:service_id_1',
            'discount_percent' => 'required|integer|min:1|max:99',
        ]);

        $this->promotions->createCombo($validated);

        return redirect()->route('promotions.manage')
            ->with('success', 'Комбо-услуга успешно добавлена');
    }

    public function updateCombo(Request $request, ServiceCombo $combo)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'service_id_1' => 'required|exists:services,id|different:service_id_2',
            'service_id_2' => 'required|exists:services,id|different:service_id_1',
            'discount_percent' => 'required|integer|min:1|max:99',
        ]);

        $this->promotions->updateCombo($combo, $validated);

        return redirect()->route('promotions.manage')
            ->with('success', 'Комбо-услуга успешно обновлена');
    }

    public function destroyCombo(ServiceCombo $combo)
    {
        $this->promotions->archiveCombo($combo);

        return redirect()->route('promotions.manage')
            ->with('success', 'Комбо-услуга удалена');
    }
}