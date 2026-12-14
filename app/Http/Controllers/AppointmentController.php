<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DailyServicePromotion;
use App\Models\Service;
use App\Models\ServiceCombo;
use App\Models\User;
use App\Models\PromoCode;
use App\Models\AppointmentExtra;
use App\Services\AppointmentStatusService;
use App\Services\AppointmentScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AppointmentController extends Controller
{
    public function __construct(private readonly AppointmentScheduleService $schedule, private readonly AppointmentStatusService $statusService) {}

    public function index()
    {
        $user = Auth::user();
        $query = Appointment::query()->with(['service', 'master']);

        if ($user->isAdmin() || $user->isManager()) {
            $query->with('client')->orderByDesc('appointment_date');
        } elseif ($user->isMaster()) {
            $query->where('master_id', $user->id)->orderBy('appointment_date');
        } else {
            $query->where('client_id', $user->id)->orderByDesc('appointment_date');
        }

        $appointments = $query->paginate(25)->withQueryString();
        $currentAppointments = $appointments->getCollection();
        $masterDailySummary = $user->isMaster()
            ? $currentAppointments
                ->filter(fn ($item) => $item->status !== Appointment::STATUS_CANCELLED)
                ->groupBy(fn ($item) => Carbon::parse($item->appointment_date)->toDateString())
            : collect();

        $masterDailyTimeline = [];
        foreach ($masterDailySummary as $day => $items) {
            $date = Carbon::parse($day);
            [$from, $to] = $this->schedule->workingHours($date);

            for ($minute = $from * 60; $minute < $to * 60; $minute += 30) {
                $slotStart = $date->copy()->startOfDay()->addMinutes($minute);
                $busy = $items->contains(function ($item) use ($slotStart) {
                    $start = Carbon::parse($item->appointment_date);
                    return $this->schedule->overlaps($slotStart, 30, $start, $item->service->duration);
                });
                $masterDailyTimeline[$day][] = ['time' => $slotStart->format('H:i'), 'busy' => $busy];
            }
        }

        return view('appointments.index', compact('appointments', 'masterDailySummary', 'masterDailyTimeline'));
    }

    public function create()
    {
        $services = Service::all();
        $extras = AppointmentExtra::all();
        $masters = User::where('role', User::ROLE_MASTER)->get();
        $clients = User::where('role', User::ROLE_CLIENT)->get();
        $requestedServiceId = request()->query('service_id');
        $selectedService = $requestedServiceId ? Service::find($requestedServiceId) : null;
        $selectedServiceId = $selectedService?->id;

        $user = Auth::user();
        $isAdminOrManager = $user->isAdmin() || $user->isManager();
        $serviceOfTheDay = DailyServicePromotion::forToday();
        $backUrl = $this->resolveBackUrl(request());

        $dailyPromotion = null;
        if ($serviceOfTheDay && $selectedServiceId === $serviceOfTheDay->service_id) {
            $dailyPromotion = $serviceOfTheDay;
        } elseif (request()->boolean('daily_promotion') && $serviceOfTheDay) {
            $dailyPromotion = $serviceOfTheDay;
        }

        $serviceOfTheDayData = $serviceOfTheDay ? [
            'id' => $serviceOfTheDay->id,
            'service_id' => $serviceOfTheDay->service_id,
            'discount_percent' => $serviceOfTheDay->discount_percent,
            'date' => $serviceOfTheDay->date->format('Y-m-d'),
        ] : null;

        return view('appointments.create', compact(
            'services',
            'extras',
            'masters',
            'clients',
            'isAdminOrManager',
            'selectedServiceId',
            'serviceOfTheDay',
            'serviceOfTheDayData',
            'dailyPromotion',
            'backUrl'
        ));
    }

    public function createCombo(ServiceCombo $combo)
    {
        $combo->load(['service1', 'service2']);
        $masters = User::where('role', User::ROLE_MASTER)->get();
        $clients = User::where('role', User::ROLE_CLIENT)->get();

        $user = Auth::user();
        $isAdminOrManager = $user->isAdmin() || $user->isManager();
        $backUrl = $this->resolveBackUrl(request());

        return view('appointments.create-combo', compact('combo', 'masters', 'clients', 'isAdminOrManager', 'backUrl'));
    }

    public function getAvailableSlots(Request $request)
    {
        $request->validate([
            'master_id' => 'required|integer',
            'date' => 'required|date_format:Y-m-d',
            'service_id' => 'required|integer',
        ]);
        $masterId = (int) $request->master_id;
        $date = $request->date;
        $serviceId = (int) $request->service_id;

        if (!$masterId || !$date || !$serviceId) {
            return response()->json([]);
        }

        $master = User::where('role', User::ROLE_MASTER)->find($masterId);
        $service = Service::find($serviceId);

        if (!$master || !$service || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return response()->json([]);
        }

        return response()->json($this->schedule->slots($masterId, $date, $service));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'master_id' => 'required|exists:users,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'extras' => 'nullable|array',
            'extras.*' => 'integer|exists:appointment_extras,id',
        ]);

        if ($user->isAdmin() || $user->isManager()) {
            $request->validate([
                'client_id' => 'required|exists:users,id',
            ]);
            abort_unless(User::whereKey($request->client_id)->where('role', User::ROLE_CLIENT)->exists(), 422, 'Выбранная учётная запись не является клиентом');
            $clientId = $request->client_id;
        } else {
            $clientId = $user->id;
        }

        abort_unless(User::whereKey($validated['master_id'])->where('role', User::ROLE_MASTER)->exists(), 422, 'Выбранный пользователь не является мастером');

        $service = Service::findOrFail($validated['service_id']);
        $appointmentDateTime = Carbon::parse($validated['appointment_date'] . ' ' . $validated['appointment_time']);

        if ($appointmentDateTime->lt(Carbon::now())) {
            return back()->withErrors(['appointment_date' => 'Нельзя записаться на прошедшее время'])->withInput();
        }

        if (! $this->isWithinWorkingHours($appointmentDateTime, $service->duration)) {
            [$workStart, $workEnd] = $this->schedule->workingHours($appointmentDateTime);
            return back()->withErrors(['appointment_time' => "Запись возможна только с {$workStart}:00 до {$workEnd}:00 (с учётом длительности услуги)"])->withInput();
        }

        if ($this->masterHasScheduleConflict($validated['master_id'], $appointmentDateTime, $service->duration)) {
            return back()->withErrors(['appointment_time' => 'Это время уже занято'])->withInput();
        }

        $discountPercent = $this->resolveDailyDiscount(
            (int) $validated['service_id'],
            $appointmentDateTime,
            $request->integer('daily_promotion_id') ?: null
        );
        $promoCode = null;
        if ($request->filled('promo_code')) {
            $promoCode = PromoCode::whereRaw('UPPER(code) = ?', [mb_strtoupper(trim($request->promo_code))])->first();
            if (!$promoCode || !$promoCode->isUsable()) {
                return back()->withErrors(['promo_code' => 'Промокод не найден, отключён или срок его действия истёк'])->withInput();
            }
        }

        $appointment = Appointment::create([
            'client_id' => $clientId,
            'service_id' => $validated['service_id'],
            'master_id' => $validated['master_id'],
            'appointment_date' => $appointmentDateTime,
            'status' => Appointment::STATUS_PENDING,
            'discount_percent' => $discountPercent,
            'promo_code_id' => $promoCode?->id,
            'promo_discount_percent' => $promoCode?->discount_percent,
            'promo_code_text' => $promoCode?->code,
        ]);
        $extras = AppointmentExtra::whereIn('id', $request->input('extras', []))->get();
        $appointment->extras()->attach($extras->mapWithKeys(fn ($extra) => [$extra->id => ['price' => $extra->price]]));

        $message = 'Запись успешно создана';
        if ($discountPercent || $promoCode) {
            $message .= ' (скидка ' . max((int) $discountPercent, (int) ($promoCode?->discount_percent ?? 0)) . '%)';
        }

        return redirect()->route('appointments.index')
            ->with('success', $message);
    }

    public function storeCombo(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'combo_id' => 'required|exists:service_combos,id',
            'master_id_1' => 'required|exists:users,id',
            'appointment_date_1' => 'required|date|after_or_equal:today',
            'appointment_time_1' => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'master_id_2' => 'required|exists:users,id',
            'appointment_date_2' => 'required|date|after_or_equal:today',
            'appointment_time_2' => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
        ]);

        $combo = ServiceCombo::with(['service1', 'service2'])->findOrFail($validated['combo_id']);

        if ($user->isAdmin() || $user->isManager()) {
            $request->validate([
                'client_id' => 'required|exists:users,id',
            ]);
            $clientId = $request->client_id;
        } else {
            $clientId = $user->id;
        }

        $appointmentsData = [
            [
                'service' => $combo->service1,
                'master_id' => $validated['master_id_1'],
                'datetime' => Carbon::parse($validated['appointment_date_1'] . ' ' . $validated['appointment_time_1']),
                'time_field' => 'appointment_time_1',
                'date_field' => 'appointment_date_1',
            ],
            [
                'service' => $combo->service2,
                'master_id' => $validated['master_id_2'],
                'datetime' => Carbon::parse($validated['appointment_date_2'] . ' ' . $validated['appointment_time_2']),
                'time_field' => 'appointment_time_2',
                'date_field' => 'appointment_date_2',
            ],
        ];

        $pendingSlots = [];

        foreach ($appointmentsData as $data) {
            if ($data['datetime']->lt(Carbon::now())) {
                return back()->withErrors([$data['date_field'] => 'Нельзя записаться на прошедшее время'])->withInput();
            }

            if (! $this->isWithinWorkingHours($data['datetime'], $data['service']->duration)) {
                [$workStart, $workEnd] = $this->schedule->workingHours($data['datetime']);
                return back()->withErrors([
                    $data['time_field'] => "Запись возможна только с {$workStart}:00 до {$workEnd}:00",
                ])->withInput();
            }

            if ($this->masterHasScheduleConflict(
                $data['master_id'],
                $data['datetime'],
                $data['service']->duration,
                $pendingSlots
            )) {
                return back()->withErrors([
                    $data['time_field'] => 'Выбранное время пересекается с другой записью или второй услугой комбо',
                ])->withInput();
            }

            $pendingSlots[] = [
                'master_id' => $data['master_id'],
                'datetime' => $data['datetime'],
                'duration' => $data['service']->duration,
            ];
        }

        foreach ($appointmentsData as $data) {
            Appointment::create([
                'client_id' => $clientId,
                'service_id' => $data['service']->id,
                'service_combo_id' => $combo->id,
                'master_id' => $data['master_id'],
                'appointment_date' => $data['datetime'],
                'status' => Appointment::STATUS_PENDING,
                'discount_percent' => $combo->discount_percent,
            ]);
        }

        return redirect()->route('appointments.index')
            ->with('success', "Комбо «{$combo->name}» успешно забронировано (скидка {$combo->discount_percent}%)");
    }

    private function resolveDailyDiscount(int $serviceId, Carbon $appointmentDateTime, ?int $dailyPromotionId = null): ?int
    {
        if ($dailyPromotionId) {
            $promotion = DailyServicePromotion::find($dailyPromotionId);

            if ($promotion && (int) $promotion->service_id === $serviceId) {
                return $promotion->discount_percent;
            }
        }

        $promotion = DailyServicePromotion::where('service_id', $serviceId)
            ->whereDate('date', $appointmentDateTime->toDateString())
            ->first();

        return $promotion?->discount_percent;
    }

    private function isWithinWorkingHours(Carbon $start, int $duration): bool
    {
        return $this->schedule->withinWorkingHours($start, $duration);
    }

    private function masterHasScheduleConflict(int $masterId, Carbon $start, int $duration, array $pendingSlots = [], ?int $excludeAppointmentId = null): bool
    {
        return $this->schedule->hasConflict($masterId, $start, $duration, $pendingSlots, $excludeAppointmentId);
    }

    public function edit(Appointment $appointment)
    {
        $services = Service::all();
        $masters = User::where('role', User::ROLE_MASTER)->get();

        return view('appointments.edit', compact('appointment', 'services', 'masters'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        if (in_array($appointment->status, [Appointment::STATUS_COMPLETED, Appointment::STATUS_CANCELLED], true)) {
            return redirect()->route('appointments.index')
                ->with('error', 'Нельзя редактировать завершённую или отменённую запись');
        }

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'master_id' => 'required|exists:users,id',
            'appointment_date' => 'required|date|after:now',
        ]);

        $newDateTime = Carbon::parse($validated['appointment_date']);
        $service = Service::findOrFail($validated['service_id']);

        if (! $this->isWithinWorkingHours($newDateTime, $service->duration)) {
            [$workStart, $workEnd] = $this->schedule->workingHours($newDateTime);
            return back()->withErrors([
                'appointment_date' => "Запись возможна только с {$workStart}:00 до {$workEnd}:00 (с учётом длительности услуги)",
            ])->withInput();
        }

        if ($this->masterHasScheduleConflict(
            (int) $validated['master_id'],
            $newDateTime,
            $service->duration,
            [],
            $appointment->id
        )) {
            return back()->withErrors([
                'appointment_date' => 'У выбранного мастера это время уже занято',
            ])->withInput();
        }

        $appointment->update([
            'service_id' => $validated['service_id'],
            'master_id' => $validated['master_id'],
            'appointment_date' => $newDateTime,
        ]);

        return redirect()->route('appointments.index')
            ->with('success', 'Запись успешно обновлена');
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->isAdmin() || $user->isManager() || ($user->isMaster() && (int) $appointment->master_id === (int) $user->id)),
            403,
            'У вас нет прав на изменение этой записи.'
        );

        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'cancellation_reason' => 'nullable|string|max:1000',
        ]);

        $this->statusService->change(
            $appointment,
            $validated['status'],
            $validated['status'] === Appointment::STATUS_CANCELLED ? ($validated['cancellation_reason'] ?? null) : null
        );
        $appointment->refresh();

        $labels = [
            Appointment::STATUS_PENDING => 'Ожидает',
            Appointment::STATUS_CONFIRMED => 'Подтверждена',
            Appointment::STATUS_COMPLETED => 'Выполнена',
            Appointment::STATUS_CANCELLED => 'Отменена',
        ];

        return response()->json([
            'success' => true,
            'status' => $appointment->status,
            'status_text' => $labels[$appointment->status],
            'status_class' => 'status-' . $appointment->status,
            'message' => 'Статус обновлён',
            'cancellation_reason' => $appointment->cancellation_reason,
        ]);
    }

    public function destroy(Appointment $appointment)
    {
        try {
            $appointment->delete();

            return response()->json([
                'success' => true,
                'message' => 'Запись удалена'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function getStatusText($status)
    {
        switch ($status) {
            case 'pending': return 'Ожидает';
            case 'confirmed': return 'Подтверждена';
            case 'completed': return 'Выполнена';
            case 'cancelled': return 'Отменена';
            default: return $status;
        }
    }

    private function getStatusClass($status)
    {
        switch ($status) {
            case 'pending': return 'status-pending';
            case 'confirmed': return 'status-confirmed';
            case 'completed': return 'status-completed';
            case 'cancelled': return 'status-cancelled';
            default: return '';
        }
    }

    private function resolveBackUrl(Request $request): string
    {
        return match ($request->query('return')) {
            'dashboard' => route('dashboard'),
            'services' => route('services.index'),
            'appointments' => route('appointments.index'),
            default => route('appointments.index'),
        };
    }
}