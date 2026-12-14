@extends('layouts.app')
@section('title', 'Профиль мастера')

@section('content')
<div class="master-profile-page">
    <div class="card master-profile-card">
        <div class="card-body p-4 p-lg-5">
            <div class="text-center">
                <span class="rn-role-pill">Мастер Rose Nails</span>
                <div class="master-profile-avatar-wrap mt-3">
                    @if($master->avatar)
                        <img src="{{ asset('storage/' . $master->avatar) }}" alt="Аватар {{ $master->name }}" class="master-avatar master-profile-avatar">
                    @else
                        <span class="master-avatar master-avatar-placeholder master-profile-avatar">{{ mb_strtoupper(mb_substr($master->name, 0, 1)) }}</span>
                    @endif
                </div>
                <h1 class="page-heading mt-3 mb-2">{{ $master->name }}</h1>
                <p class="text-muted mb-0">{{ $master->specialization ?: 'Мастер ногтевого сервиса' }}</p>
            </div>

            <div class="row g-3 my-4">
                <div class="col-sm-4"><div class="master-stat"><strong>{{ $master->experience_years ?? '—' }}</strong><span>Лет опыта</span></div></div>
                <div class="col-sm-4"><div class="master-stat"><strong>{{ $master->completed_appointments_count }}</strong><span>Завершённых записей</span></div></div>
                <div class="col-sm-4"><div class="master-stat"><strong>{{ $master->specialization ? 'Есть' : '—' }}</strong><span>Специализация</span></div></div>
            </div>

            <div class="master-profile-details">
                @if($master->bio)
                    <section><h5>О мастере</h5><p>{{ $master->bio }}</p></section>
                @endif
                @if($master->services_description)
                    <section><h5>Направления и услуги</h5><p>{{ $master->services_description }}</p></section>
                @endif
                @if($master->work_style)
                    <section><h5>Подход к работе</h5><p>{{ $master->work_style }}</p></section>
                @endif
                @if($master->education)
                    <section><h5>Обучение и квалификация</h5><p>{{ $master->education }}</p></section>
                @endif
                @if($master->achievements)
                    <section><h5>Достижения</h5><p>{{ $master->achievements }}</p></section>
                @endif
                @if(!$master->bio && !$master->services_description && !$master->work_style && !$master->education && !$master->achievements)
                    <p class="text-muted">Мастер пока не заполнил подробную информацию о себе.</p>
                @endif
            </div>

            <div class="text-center mt-4">
                <a href="{{ route('appointments.create') }}" class="btn btn-primary btn-lg">Записаться к мастеру</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')

@endpush