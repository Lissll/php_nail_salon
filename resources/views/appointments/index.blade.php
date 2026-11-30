@extends('layouts.app')

@section('title', 'Записи')

@section('content')
<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-heading">Записи</h2>
        <p class="page-subtitle">Расписание и управление записями клиентов</p>
    </div>
    @if(Auth::user()->isClient() || Auth::user()->isAdmin() || Auth::user()->isManager())
        <a href="{{ route('appointments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Новая запись</a>
    @endif
</div>

@if(Auth::user()->isMaster())
<div class="card mb-4" style="border:1px solid var(--rn-border-soft);border-radius:1.25rem;box-shadow:var(--rn-shadow-sm)">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><div><h5 class="mb-1">Моё расписание</h5><p class="text-muted small mb-0">Загруженность по дням и занятые интервалы</p></div><span class="rn-chip">{{ $appointments->whereNotIn('status', ['cancelled'])->count() }} активных записей</span></div>
        <div class="row g-3">
            @forelse($masterDailySummary->sortKeys() as $day => $items)
            <div class="col-md-6 col-xl-4"><div class="p-3 h-100 rounded-4" style="background:var(--rn-50);border:1px solid var(--rn-border-soft)"><div class="d-flex justify-content-between align-items-center mb-2"><strong>{{ \Carbon\Carbon::parse($day)->translatedFormat('d F, l') }}</strong><span class="rn-chip">{{ $items->count() }} {{ trans_choice('запись|записи|записей', $items->count()) }}</span></div><div class="d-flex flex-wrap gap-2">@foreach($items->sortBy('appointment_date') as $item)<span class="badge rounded-pill" style="background:#f4dce5;color:#9d315b;padding:.5rem .65rem">{{ \Carbon\Carbon::parse($item->appointment_date)->format('H:i') }}–{{ \Carbon\Carbon::parse($item->appointment_date)->addMinutes($item->service->duration)->format('H:i') }}</span>@endforeach</div><div class="master-timeline mt-3">@foreach(($masterDailyTimeline[$day] ?? []) as $slot)<span class="timeline-slot {{ $slot['busy'] ? 'is-busy' : 'is-free' }}" title="{{ $slot['busy'] ? 'Занято' : 'Свободно' }}">{{ $slot['time'] }}</span>@endforeach</div><small class="text-muted d-block mt-2">Розовым отмечено занятое время, зелёным — свободное</small></div></div>
            @empty <div class="col-12 text-muted">Пока нет запланированных записей.</div> @endforelse
        </div>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header bg-primary">
        Журнал записей
        <span class="rn-chip ms-auto">{{ $appointments->count() }} {{ trans_choice('запись|записи|записей', $appointments->count()) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Услуга</th>
                    @if(Auth::user()->isAdmin() || Auth::user()->isManager())
                        <th>Клиент</th>
                    @endif
                    <th>Мастер</th>
                    <th>Дата и время</th>
                    <th>Цена</th>
                    <th>Статус</th>
                    @if(Auth::user()->isMaster() || Auth::user()->isAdmin() || Auth::user()->isManager())
                        <th class="text-end">Действия</th>
                    @endif
                </tr>
            </thead>
            <tbody id="appointments-table-body">
                @forelse($appointments as $appointment)
                    <tr id="appointment-row-{{ $appointment->id }}" data-id="{{ $appointment->id }}">
                        <td>
                            <div style="font-weight: 800;">{{ $appointment->service->name }}</div>
                            <small class="text-muted d-flex align-items-center gap-2 mt-1">
                                <span class="rn-chip" style="padding: .15rem .6rem; font-size: .72rem;">{{ $appointment->service->duration }} мин.</span>
                                @if($appointment->promotion_label)
                                    <span class="rn-discount" style="padding: .15rem .6rem; font-size: .72rem;">{{ $appointment->promotion_label }}</span>
                                @endif
                            </small>
                        </td>
                        @if(Auth::user()->isAdmin() || Auth::user()->isManager())
                            <td>{{ $appointment->client->name }}</td>
                        @endif
                        <td>{{ $appointment->master->name }}@if(Auth::user()->isAdmin() || Auth::user()->isManager() || Auth::user()->isClient())<a class="d-block small" href="{{ route('masters.show', $appointment->master) }}">Профиль мастера</a>@endif</td>
                        <td style="white-space: nowrap;">
                            {{ \Carbon\Carbon::parse($appointment->appointment_date)->format('d.m.Y H:i') }}
                        </td>
                        <td style="white-space: nowrap;">
                            @if($appointment->hasDiscount())
                                <span class="old-price d-block">{{ number_format($appointment->service->price, 0, ',', ' ') }} ₽</span>
                                <span class="rn-price">{{ number_format($appointment->final_price, 0, ',', ' ') }} ₽</span>
                                <small class="rn-discount" style="padding: .1rem .55rem; font-size: .7rem;">−{{ max((int) $appointment->discount_percent, (int) $appointment->promo_discount_percent) }}%</small>
                            @else
                                <span class="rn-price">{{ number_format($appointment->service->price, 0, ',', ' ') }} ₽</span>
                            @endif
                        </td>
                        <td id="status-cell-{{ $appointment->id }}">
                            <span class="status-badge status-{{ $appointment->status }}" id="status-badge-{{ $appointment->id }}">
                                @switch($appointment->status)
                                    @case('pending') Ожидает @break
                                    @case('confirmed') Подтверждена @break
                                    @case('completed') Выполнена @break
                                    @case('cancelled') Отменена @break
                                @endswitch
                            </span>
                        </td>

                        @if(Auth::user()->isMaster())
                            <td class="text-end">
                                @if(!in_array($appointment->status, ['completed', 'cancelled']))
                                    <select class="form-select form-select-sm status-select d-inline-block"
                                            data-id="{{ $appointment->id }}"
                                            data-url="{{ route('appointments.update-status', $appointment->id) }}"
                                            style="min-width: 150px; width: auto; border-radius: 3rem; font-weight: 700;">
                                        <option value="pending" {{ $appointment->status === 'pending' ? 'selected' : '' }}>Ожидает</option>
                                        <option value="confirmed" {{ $appointment->status === 'confirmed' ? 'selected' : '' }}>Подтвердить</option>
                                        <option value="completed" {{ $appointment->status === 'completed' ? 'selected' : '' }}>Выполнить</option>
                                        <option value="cancelled" {{ $appointment->status === 'cancelled' ? 'selected' : '' }}>Отменить</option>
                                    </select>
                                @endif
                            </td>
                        @endif

                        @if(Auth::user()->isAdmin() || Auth::user()->isManager())
                            <td class="text-end text-nowrap">
                                <a href="{{ route('appointments.edit', $appointment->id) }}" class="btn btn-sm btn-warning" title="Редактировать">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-danger delete-appointment" title="Удалить" data-id="{{ $appointment->id }}" data-url="{{ route('appointments.destroy', $appointment->id) }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <div class="text-muted mb-1" style="font-weight: 700;">Записей пока нет</div>
                            <small class="text-muted">Создайте первую запись по кнопке выше</small>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="deleteAppointmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Удаление записи</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body py-4">
                Вы уверены, что хотите удалить эту запись? Это действие нельзя отменить.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-danger" id="confirm-delete-appointment-btn">Удалить</button>
            </div>
        </div>
    </div>
</div>
@endsection