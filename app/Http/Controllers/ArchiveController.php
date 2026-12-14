<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentExtra;
use App\Models\DailyServicePromotion;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\ServiceCombo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    private const MODELS = [
        'users' => User::class,
        'appointments' => Appointment::class,
        'services' => Service::class,
        'combos' => ServiceCombo::class,
        'promo-codes' => PromoCode::class,
        'daily-promotions' => DailyServicePromotion::class,
        'extras' => AppointmentExtra::class,
    ];

    public function index(): View
    {
        $items = [];

        foreach (self::MODELS as $type => $model) {
            $items[$type] = $model::onlyTrashed()
                ->latest('deleted_at')
                ->limit(100)
                ->get();
        }

        return view('archive.index', compact('items'));
    }

    public function restore(string $type, int $id): RedirectResponse
    {
        abort_unless(isset(self::MODELS[$type]), 404);

        $model = self::MODELS[$type]::onlyTrashed()->findOrFail($id);
        $model->restore();

        return back()->with('success', 'Элемент восстановлен из архива.');
    }
}