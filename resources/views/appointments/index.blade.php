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
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><div><h5 class="mb-1">Моё расписание</h5></div><span class="rn-chip">{{ $appointments->getCollection()->whereNotIn('status', ['cancelled'])->count() }} активных записей</span></div>
        <div class="row g-3">
            @forelse($masterDailySummary->sortKeys() as $day => $items)
            <div class="col-md-6 col-xl-4"><div class="p-3 h-100 rounded-4" style="background:var(--rn-50);border:1px solid var(--rn-border-soft)"><div class="d-flex justify-content-between align-items-center mb-2"><strong>{{ \Carbon\Carbon::parse($day)->translatedFormat('d F, l') }}</strong><span class="rn-chip">{{ $items->count() }} {{ trans_choice('запись|записи|записей', $items->count()) }}</span></div><div class="d-flex flex-wrap gap-2">@foreach($items->sortBy('appointment_date') as $item)<span class="badge rounded-pill" style="background:#f4dce5;color:#9d315b;padding:.5rem .65rem">{{ \Carbon\Carbon::parse($item->appointment_date)->format('H:i') }}–{{ \Carbon\Carbon::parse($item->appointment_date)->addMinutes($item->service->duration)->format('H:i') }}</span>@endforeach</div><div class="master-timeline mt-3">@foreach(($masterDailyTimeline[$day] ?? []) as $slot)<span class="timeline-slot {{ $slot['busy'] ? 'is-busy' : 'is-free' }}" title="{{ $slot['busy'] ? 'Занято' : 'Свободно' }}">{{ $slot['time'] }}</span>@endforeach</div></div></div>
            @empty <div class="col-12 text-muted">Пока нет запланированных записей.</div> @endforelse
        </div>
    </div>
</div>
@endif

<div class="card appointments-card">
    <div class="card-header bg-primary d-flex align-items-center gap-2">
        <span>Журнал записей</span>
        <span class="rn-chip ms-auto">{{ $appointments->total() }} {{ trans_choice('запись|записи|записей', $appointments->total()) }}</span>
    </div>
    <div class="appointments-table-wrap">
        <table class="table appointments-table {{ Auth::user()->isAdmin() || Auth::user()->isManager() ? 'appointments-table-management' : 'appointments-table-personal' }}">
            <thead><tr>
                <th>Услуга</th>
                @if(Auth::user()->isAdmin() || Auth::user()->isManager())<th>Клиент</th>@endif
                <th>Мастер</th><th>Дата и время</th><th>Цена</th><th>Статус</th>
                @if(Auth::user()->isMaster() || Auth::user()->isAdmin() || Auth::user()->isManager())<th>Действия</th>@endif
            </tr></thead>
            <tbody id="appointments-table-body">
            @forelse($appointments as $appointment)
                <tr id="appointment-row-{{ $appointment->id }}" data-id="{{ $appointment->id }}" data-current-status="{{ $appointment->status }}">
                    <td data-label="Услуга">
                        <strong>{{ $appointment->service->name }}</strong>
                        <small class="d-block text-muted">{{ $appointment->service->duration }} мин.</small>
                        @if($appointment->promotion_label)<small class="rn-discount">{{ $appointment->promotion_label }}</small>@endif
                    </td>
                    @if(Auth::user()->isAdmin() || Auth::user()->isManager())<td data-label="Клиент">{{ $appointment->client?->name }}</td>@endif
                    <td data-label="Мастер">
                        {{ $appointment->master->name }}
                        @if(Auth::user()->isAdmin() || Auth::user()->isManager() || Auth::user()->isClient())
                            <a class="d-block small" href="{{ route('masters.show', $appointment->master) }}">Профиль мастера</a>
                        @endif
                    </td>
                    <td data-label="Дата и время">{{ $appointment->appointment_date->format('d.m.Y H:i') }}</td>
                    <td data-label="Цена"><span class="rn-price">{{ number_format($appointment->final_price, 0, ',', ' ') }} ₽</span></td>
                    <td data-label="Статус" id="status-cell-{{ $appointment->id }}">
                        <span class="status-badge status-{{ $appointment->status }}" id="status-badge-{{ $appointment->id }}">
                            @switch($appointment->status)
                                @case('pending') Ожидает @break
                                @case('confirmed') Подтверждена @break
                                @case('completed') Выполнена @break
                                @case('cancelled') Отменена @break
                            @endswitch
                        </span>
                        @if($appointment->cancellation_reason)<small class="d-block text-muted cancellation-reason">Причина: {{ $appointment->cancellation_reason }}</small>@endif
                    </td>
                    @if(Auth::user()->isMaster() || Auth::user()->isAdmin() || Auth::user()->isManager())
                    <td data-label="Действия" class="appointment-actions">
                        <div class="appointment-actions-inner">
                            @if(!in_array($appointment->status, ['completed', 'cancelled']))
                                <select class="form-select form-select-sm status-select" data-id="{{ $appointment->id }}" data-current-status="{{ $appointment->status }}" data-url="{{ route('appointments.update-status', $appointment->id) }}" aria-label="Изменить статус записи">
                                    <option value="pending" {{ $appointment->status === 'pending' ? 'selected' : '' }}>Ожидает</option>
                                    <option value="confirmed" {{ $appointment->status === 'confirmed' ? 'selected' : '' }}>Подтвердить</option>
                                    <option value="completed" {{ $appointment->status === 'completed' ? 'selected' : '' }}>Выполнить</option>
                                    <option value="cancelled">Отменить</option>
                                </select>
                            @endif
                            @if(Auth::user()->isAdmin() || Auth::user()->isManager())
                                <a href="{{ route('appointments.edit', $appointment->id) }}" class="btn btn-sm btn-outline-secondary" title="Редактировать"><i class="bi bi-pencil"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-danger delete-appointment" title="Удалить" data-id="{{ $appointment->id }}" data-current-status="{{ $appointment->status }}" data-url="{{ route('appointments.destroy', $appointment->id) }}"><i class="bi bi-trash"></i></button>
                            @endif
                        </div>
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-5"><strong>Записей пока нет</strong><small class="d-block text-muted">Создайте первую запись по кнопке выше</small></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($appointments->hasPages())<div class="card-footer bg-white">{{ $appointments->links() }}</div>@endif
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

@push('scripts')
    <script src="{{ asset('js/appointments.js') }}" defer></script>
@endpush
