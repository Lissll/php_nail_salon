<?php

namespace App\Http\Controllers;

use App\Models\DailyServicePromotion;
use App\Models\Service;
use App\Models\ServiceCombo;
use App\Services\DashboardStats\AdminStats;
use App\Services\DashboardStats\ClientStats;
use App\Services\DashboardStats\ManagerStats;
use App\Services\DashboardStats\MasterStats;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AdminStats $adminStats,
        private readonly ManagerStats $managerStats,
        private readonly MasterStats $masterStats,
        private readonly ClientStats $clientStats
    ) {
    }

    public function index()
    {
        $user = Auth::user();
        
        if (!$user) {
            $services = Service::query()->select(['id', 'name', 'description', 'duration', 'price'])->orderBy('name')->get();
            $serviceOfTheDay = DailyServicePromotion::forToday();
            $combos = ServiceCombo::with(['service1:id,name,price', 'service2:id,name,price'])->get();

            return view('dashboard.guest', compact('services', 'serviceOfTheDay', 'combos'));
        }

        $serviceOfTheDay = null;
        $combos = collect();

        if ($user->isClient()) {
            $serviceOfTheDay = DailyServicePromotion::forToday();
            $combos = ServiceCombo::with(['service1:id,name,price', 'service2:id,name,price'])->get();
        }

        $stats = match (true) {
            $user->isAdmin() => $this->adminStats->get(),
            $user->isManager() => $this->managerStats->get(),
            $user->isMaster() => $this->masterStats->get($user),
            default => $this->clientStats->get($user),
        };
        
        return view('dashboard.index', compact('user', 'stats', 'serviceOfTheDay', 'combos'));
    }
}