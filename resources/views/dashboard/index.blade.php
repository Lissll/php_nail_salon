@extends('layouts.app')

@section('title', 'Дашборд')

@section('content')
@php
    if ($user->isAdmin() || $user->isManager()) {
        $statCards = [
            ['label' => 'Всего записей', 'value' => $stats['total_appointments'], 'icon' => 'bi-calendar3'],
            ['label' => 'Ожидают', 'value' => $stats['pending_appointments'], 'icon' => 'bi-hourglass-split'],
            ['label' => 'Выполнено', 'value' => $stats['completed_appointments'], 'icon' => 'bi-check2-circle'],
            ['label' => 'Сегодня', 'value' => $stats['today_appointments'], 'icon' => 'bi-sun'],
        ];
    } elseif ($user->isMaster()) {
        $statCards = [
            ['label' => 'Сегодня', 'value' => $stats['my_today_appointments'] ?? 0, 'icon' => 'bi-calendar-day'],
            ['label' => 'Ожидают', 'value' => $stats['my_pending_appointments'] ?? 0, 'icon' => 'bi-hourglass-split'],
            ['label' => 'На неделю', 'value' => $stats['my_week_appointments'] ?? 0, 'icon' => 'bi-calendar-week'],
        ];
    } else {
        $statCards = [
            ['label' => 'Мои записи', 'value' => $stats['my_appointments'] ?? 0, 'icon' => 'bi-calendar3'],
            ['label' => 'Предстоящие', 'value' => $stats['my_upcoming_appointments'] ?? 0, 'icon' => 'bi-calendar-heart'],
            ['label' => 'Выполнено', 'value' => $stats['my_completed_appointments'] ?? 0, 'icon' => 'bi-check2-circle'],
        ];
    }
    if ($user->isAdmin()) {
        $quickActions = [
            ['label' => 'Записи', 'icon' => 'bi-calendar3', 'url' => route('appointments.index')],
            ['label' => 'Услуги', 'icon' => 'bi-stars', 'url' => route('services.index')],
            ['label' => 'Пользователи', 'icon' => 'bi-people', 'url' => route('users.index')],
            ['label' => 'Акции и комбо', 'icon' => 'bi-tag', 'url' => route('promotions.manage')],
        ];
    } elseif ($user->isManager()) {
        $quickActions = [
            ['label' => 'Записи', 'icon' => 'bi-calendar3', 'url' => route('appointments.index')],
            ['label' => 'Новая запись', 'icon' => 'bi-plus-lg', 'url' => route('appointments.create')],
            ['label' => 'Услуги', 'icon' => 'bi-stars', 'url' => route('services.index')],
            ['label' => 'Пользователи', 'icon' => 'bi-people', 'url' => route('users.index')],
        ];
    } else {
        $quickActions = [
            ['label' => 'Мои записи', 'icon' => 'bi-calendar3', 'url' => route('appointments.index')],
            ['label' => 'Новая запись', 'icon' => 'bi-plus-lg', 'url' => route('appointments.create', ['return' => 'dashboard'])],
            ['label' => 'Услуги', 'icon' => 'bi-stars', 'url' => route('services.index')],
            ['label' => 'Профиль', 'icon' => 'bi-person', 'url' => route('profile.index')],
        ];
    }
@endphp
<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-heading">Здравствуйте, {{ $user->name }}!</h2>
        <p class="page-subtitle mb-0">{{ now()->format('d.m.Y') }} · @if($user->isAdmin()) панель администратора @elseif($user->isManager()) панель менеджера @elseif($user->isMaster()) рабочий кабинет мастера @else личный кабинет клиента @endif</p>
    </div>
    <span class="rn-role-pill">@if($user->isAdmin()) Администратор @elseif($user->isManager()) Менеджер @elseif($user->isMaster()) Мастер @else Клиент @endif</span>
</div>
@if($user->isClient())
    @include('partials.promotions', ['serviceOfTheDay' => $serviceOfTheDay, 'combos' => $combos, 'canBook' => true])
@endif
<div class="dashboard-stats mb-4">
    @foreach($statCards as $card)
        <div class="dashboard-stat-card"><span class="dashboard-stat-icon"><i class="bi {{ $card['icon'] }}"></i></span><div class="dashboard-stat-copy"><span>{{ $card['label'] }}</span><strong>{{ $card['value'] }}</strong></div></div>
    @endforeach
</div>
<h6 class="rn-section-title"><i class="bi bi-lightning-charge"></i> Быстрые действия</h6>
<div class="dashboard-quick-actions">
    @foreach($quickActions as $action)
        <a href="{{ $action['url'] }}" class="dashboard-action-card"><i class="bi {{ $action['icon'] }}"></i><span>{{ $action['label'] }}</span></a>
    @endforeach
</div>
@endsection
