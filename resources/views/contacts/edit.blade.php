@extends('layouts.app')

@section('title', 'Редактирование контактов')

@section('content')
<div class="card">
    <div class="card-body p-4">
        <h3 class="page-heading mb-4">Контактная информация</h3>

        <form method="POST" action="{{ route('contacts.update') }}">
            @csrf
            @method('PUT')

            @foreach(['phone' => 'Телефон', 'email' => 'Email', 'address' => 'Адрес', 'map_url' => 'Ссылка на карту'] as $field => $label)
                <div class="mb-3">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $contacts->$field) }}">
                    @error($field)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            @endforeach

            <div class="mb-4">
                <label class="form-label">Режим работы</label>
                <input class="form-control" value="{{ $workingHours }}" readonly>
            </div>

            <button class="btn btn-primary" type="submit">Сохранить</button>
            <a class="btn btn-light" href="{{ route('contacts.index') }}">Отмена</a>
        </form>
    </div>
</div>
@endsection