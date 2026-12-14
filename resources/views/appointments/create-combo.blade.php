@extends('layouts.app')

@section('title', 'Запись на комбо')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-box-seam"></i> {{ $combo->name }}</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <strong>{{ $combo->service1->name }}</strong>
                            <div class="text-muted small">{{ $combo->service1->duration }} мин · {{ number_format($combo->service1->price, 0, ',', ' ') }} ₽</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <strong>{{ $combo->service2->name }}</strong>
                            <div class="text-muted small">{{ $combo->service2->duration }} мин · {{ number_format($combo->service2->price, 0, ',', ' ') }} ₽</div>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="promo-price-old">{{ number_format($combo->original_total, 0, ',', ' ') }} ₽</span>
                    <span class="promo-price-new">{{ number_format($combo->discounted_total, 0, ',', ' ') }} ₽</span>
                    <span class="promo-save-badge">−{{ $combo->discount_percent }}%</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Выберите время для обеих услуг</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('appointments.store-combo') }}" id="combo-form"
                      data-slots-url="{{ route('appointments.available-slots') }}"
                      data-service1-id="{{ $combo->service_id_1 }}"
                      data-service2-id="{{ $combo->service_id_2 }}"
                      data-duration1="{{ $combo->service1->duration }}"
                      data-duration2="{{ $combo->service2->duration }}"
                      data-admin-manager="{{ $isAdminOrManager ? '1' : '0' }}">
                    @csrf
                    <input type="hidden" name="combo_id" value="{{ $combo->id }}">

                    @if($isAdminOrManager)
                    <div class="mb-4">
                        <label for="client_id" class="form-label">Клиент</label>
                        <select class="form-select @error('client_id') is-invalid @enderror" id="client_id" name="client_id" required>
                            <option value="">-- Выберите клиента --</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}" {{ (string) old('client_id') === (string) $client->id ? 'selected' : '' }}>
                                    {{ $client->name }} ({{ $client->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('client_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    @endif

                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="mb-3">{{ $combo->service1->name }}</h6>
                            <div class="mb-3">
                                <label for="master_id_1" class="form-label">Мастер</label>
                                <select class="form-select @error('master_id_1') is-invalid @enderror" id="master_id_1" name="master_id_1" required>
                                    <option value="">-- Выберите мастера --</option>
                                    @foreach($masters as $master)
                                        <option value="{{ $master->id }}" {{ (string) old('master_id_1') === (string) $master->id ? 'selected' : '' }}>
                                            {{ $master->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('master_id_1')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="appointment_date_1" class="form-label">Дата</label>
                                <input type="date" class="form-control @error('appointment_date_1') is-invalid @enderror" id="appointment_date_1" name="appointment_date_1" min="{{ now()->format('Y-m-d') }}" value="{{ old('appointment_date_1') }}" required>
                                @error('appointment_date_1')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="appointment_time_1" class="form-label">Время</label>
                                <select class="form-select @error('appointment_time_1') is-invalid @enderror" id="appointment_time_1" name="appointment_time_1" required disabled>
                                    <option value="">-- Сначала выберите мастера и дату --</option>
                                </select>
                                @error('appointment_time_1')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6 class="mb-3">{{ $combo->service2->name }}</h6>
                            <div class="mb-3">
                                <label for="master_id_2" class="form-label">Мастер</label>
                                <select class="form-select @error('master_id_2') is-invalid @enderror" id="master_id_2" name="master_id_2" required>
                                    <option value="">-- Выберите мастера --</option>
                                    @foreach($masters as $master)
                                        <option value="{{ $master->id }}" {{ (string) old('master_id_2') === (string) $master->id ? 'selected' : '' }}>
                                            {{ $master->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('master_id_2')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="appointment_date_2" class="form-label">Дата</label>
                                <input type="date" class="form-control @error('appointment_date_2') is-invalid @enderror" id="appointment_date_2" name="appointment_date_2" min="{{ now()->format('Y-m-d') }}" value="{{ old('appointment_date_2') }}" required>
                                @error('appointment_date_2')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="appointment_time_2" class="form-label">Время</label>
                                <select class="form-select @error('appointment_time_2') is-invalid @enderror" id="appointment_time_2" name="appointment_time_2" required disabled>
                                    <option value="">-- Сначала выберите мастера и дату --</option>
                                </select>
                                @error('appointment_time_2')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 mt-2">
                        <button type="submit" class="btn btn-primary" id="submit-btn" disabled>
                            Записаться на комбо
                        </button>
                        <a href="{{ $backUrl }}" class="btn btn-secondary">Назад</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/booking-combo.js') }}" defer></script>
@endpush