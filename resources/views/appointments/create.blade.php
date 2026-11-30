@extends('layouts.app')
@section('title', 'Новая запись')

@section('content')
@php
    // Если услуга уже выбрана (переход с карточки услуги), мастер и дата доступны сразу.
    $hasService = (bool) old('service_id', $selectedServiceId ?? '');
@endphp
<div class="booking-page"
     data-selected-service="{{ $selectedServiceId ?? '' }}"
     data-slots-url="{{ route('appointments.available-slots') }}"
     data-master-url="{{ url('/masters/__ID__') }}"
     data-daily='@json($serviceOfTheDayData)'>
    <div class="booking-heading">
        <div>
            <span class="eyebrow">ОНЛАЙН-ЗАПИСЬ</span>
            <h1 class="page-heading">Запланируйте визит</h1>
            <p class="page-subtitle">Выберите услугу, мастера и удобное время</p>
        </div>
        <a href="{{ $backUrl }}" class="btn btn-light">Назад</a>
    </div>

    <form method="POST" action="{{ route('appointments.store') }}" id="appointment-form">
        @csrf
        <input type="hidden" name="daily_promotion_id" id="daily_promotion_id" value="{{ $dailyPromotion->id ?? '' }}">
        <div class="row g-4">
            <div class="col-lg-7">
                <section class="card booking-card">
                    <div class="card-body p-4 p-lg-5">
                        <div class="step-title"><span>01</span><div><h5>Услуга и мастер</h5><p>Сначала выберите услугу, затем мастера</p></div></div>
                        @if($isAdminOrManager)
                            <label class="form-label" for="client_id">Клиент</label>
                            <select class="form-select mb-3" id="client_id" name="client_id" required>
                                <option value="">Выберите клиента</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" @selected((string)old('client_id') === (string)$client->id)>{{ $client->name }} — {{ $client->email }}</option>
                                @endforeach
                            </select>
                        @endif

                        <label class="form-label" for="service_id">Услуга</label>
                        <select class="form-select form-select-lg mb-3" id="service_id" name="service_id" required>
                            <option value="">Выберите услугу</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}"
                                        data-duration="{{ $service->duration }}"
                                        data-price="{{ $service->price }}"
                                        @selected((int) old('service_id', $selectedServiceId ?? 0) === (int) $service->id)>
                                    {{ $service->name }} — {{ $service->duration }} мин. — {{ number_format($service->price, 0, ',', ' ') }} ₽
                                </option>
                            @endforeach
                        </select>

                        <label class="form-label" for="master_id">Мастер</label>
                        <select class="form-select form-select-lg mb-2" id="master_id" name="master_id" required @disabled(!$hasService)>
                            <option value="">{{ $hasService ? 'Выберите мастера' : 'Сначала выберите услугу' }}</option>
                            @foreach($masters as $master)
                                <option value="{{ $master->id }}"
                                        data-specialization="{{ $master->specialization }}"
                                        data-experience="{{ $master->experience_years }}"
                                        data-profile-url="{{ route('masters.show', $master) }}"
                                        @selected((string)old('master_id') === (string)$master->id)>
                                    {{ $master->name }}
                                </option>
                            @endforeach
                        </select>
                        <div id="master-preview" class="master-preview d-none" aria-live="polite"></div>
                        <div id="service-info" class="service-summary mt-3">{{ $hasService ? '' : 'После выбора услуги здесь появятся её длительность и стоимость.' }}</div>
                    </div>
                </section>

                <section class="card booking-card mt-4">
                    <div class="card-body p-4 p-lg-5">
                        <div class="step-title"><span>02</span><div><h5>Дата и время</h5><p>Расписание обновляется при выборе мастера и даты</p></div></div>
                        <label class="form-label" for="appointment_date">Дата визита</label>
                        <input type="date"
                               class="form-control form-control-lg date-control mb-3"
                               id="appointment_date"
                               name="appointment_date"
                               min="{{ now()->format('Y-m-d') }}"
                               value="{{ old('appointment_date', ($dailyPromotion ?? null) ? $dailyPromotion->date->format('Y-m-d') : '') }}"
                               required
                               @disabled(!$hasService)>
                        <div class="slot-legend">
                            <span><i class="slot-dot free"></i> Свободно</span>
                            <span><i class="slot-dot busy"></i> Занято</span>
                        </div>
                        <div id="slots-loading" class="slots-empty">{{ $hasService ? 'Выберите мастера и дату.' : 'Выберите услугу, мастера и дату.' }}</div>
                        <div id="slot-grid" class="slot-grid"></div>
                        <input type="hidden" id="appointment_time" name="appointment_time" value="{{ old('appointment_time') }}" required>
                        <div id="slot-error" class="text-danger small mt-2"></div>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <aside class="card booking-summary sticky-lg-top">
                    <div class="card-body p-4">
                        <div class="step-title"><span>03</span><div><h5>Подтверждение</h5><p>Проверьте детали записи</p></div></div>
                        <div class="summary-line"><span>Услуга</span><strong id="summary-service">Не выбрана</strong></div>
                        <div class="summary-line"><span>Мастер</span><strong id="summary-master">Не выбран</strong></div>
                        <div class="summary-line"><span>Дата</span><strong id="summary-date">Не выбрана</strong></div>
                        <div class="summary-line"><span>Время</span><strong id="summary-time">Не выбрано</strong></div>
                        <hr>
                        <label for="promo_code" class="form-label">Промокод</label>
                        <input type="text" class="form-control text-uppercase" id="promo_code" name="promo_code" placeholder="Введите код" value="{{ old('promo_code') }}" maxlength="40">
                        <div class="small text-muted mt-2">Если промокод действителен, скидка будет учтена при оформлении.</div>
                        <button type="submit" class="btn btn-primary btn-lg w-100 mt-4" id="submit-btn" disabled>Подтвердить запись</button>
                        <p class="text-muted small text-center mt-3 mb-0">Запись появится в личном кабинете после подтверждения.</p>
                    </div>
                </aside>
            </div>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
.booking-page{max-width:1120px;margin:auto}
.booking-heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem}
.eyebrow{font-size:.7rem;letter-spacing:.16em;font-weight:800;color:var(--rn-600)}
.booking-card,.booking-summary{border:1px solid var(--rn-border-soft);border-radius:1.35rem;box-shadow:var(--rn-shadow-sm);background:#fff}
/* Ниже шапки (navbar z-index 1030), чтобы блок с промокодом не перекрывал меню */
.booking-summary{top:100px;z-index:10}
.step-title{display:flex;gap:1rem;align-items:center;margin-bottom:1.6rem}
.step-title>span{width:2.5rem;height:2.5rem;display:grid;place-items:center;border-radius:.85rem;background:var(--rn-100);color:var(--rn-700);font-weight:900;flex-shrink:0}
.step-title h5{margin:0}
.step-title p{margin:.25rem 0 0;color:var(--rn-muted);font-size:.82rem}
.service-summary{padding:1rem;border-radius:1rem;background:var(--rn-50);color:var(--rn-ink-soft);font-size:.9rem}
.master-preview{display:flex;gap:1rem;align-items:center;padding:1rem;margin-top:.75rem;border:1px solid var(--rn-border);border-radius:1rem;background:#fff}
.master-avatar{width:3.2rem;height:3.2rem;border-radius:1rem;background:var(--rn-grad-soft);display:grid;place-items:center;color:var(--rn-700);font-weight:900;font-size:1.2rem;flex-shrink:0}
.master-preview a{display:inline-block;margin-top:.35rem;font-size:.82rem;font-weight:800;color:var(--rn-700)}
.slot-legend{display:flex;gap:1.2rem;font-size:.8rem;color:var(--rn-muted);margin:1rem 0}
.slot-legend span{display:flex;align-items:center;gap:.45rem}
.slot-dot{width:.65rem;height:.65rem;border-radius:50%;display:inline-block}
.slot-dot.free{background:#45b98b}
.slot-dot.busy{background:#e4a0b4}
.slot-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.55rem}
.slot-button{border:1px solid #b9e6d4;background:#f1fbf6;color:#18764f;border-radius:.75rem;padding:.7rem .25rem;font-weight:800;font-size:.88rem;cursor:pointer}
.slot-button:hover,.slot-button.selected{background:#258b65;color:#fff;border-color:#258b65}
.slot-button.busy{background:#f9edf1;border-color:#f1dce4;color:#c08b9d;cursor:not-allowed;text-decoration:line-through}
.slots-empty{color:var(--rn-muted);font-size:.9rem;padding:.5rem 0}
.summary-line{display:flex;justify-content:space-between;align-items:center;padding:.55rem 0;border-bottom:1px dashed var(--rn-border-soft);font-size:.92rem}
.summary-line span{color:var(--rn-muted)}
.summary-line strong{font-weight:800}
.date-control{cursor:pointer}
@media(max-width:575px){
  .booking-heading{align-items:flex-start;gap:1rem}
  .slot-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
  .booking-card .card-body{padding:1.25rem!important}
}
</style>
@endpush

@push('scripts')
@endpush