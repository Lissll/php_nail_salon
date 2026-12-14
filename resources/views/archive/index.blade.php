@extends('layouts.app')

@section('title', 'Архив')

@section('content')
    <h2 class="page-heading mb-4">Архив</h2>

    @php($labels = [
        'users' => 'Пользователи и мастера',
        'appointments' => 'Записи',
        'services' => 'Услуги',
        'combos' => 'Комбо',
        'promo-codes' => 'Промокоды',
        'daily-promotions' => 'Акции дня',
        'extras' => 'Дополнительные услуги',
    ])

    @forelse($items as $type => $records)
        <div class="card mb-3">
            <div class="card-header">{{ $labels[$type] }}</div>
            <div class="card-body">
                @if($records->isEmpty())
                    <p class="text-muted mb-0">Нет архивных элементов.</p>
                @else
                    @foreach($records as $record)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <span>
                                {{ $record->name ?? $record->code ?? ('Запись №' . $record->id) }}
                                <small class="text-muted">Удалён: {{ $record->deleted_at?->format('d.m.Y H:i') }}</small>
                            </span>

                            <form method="POST" action="{{ route('archive.restore', [$type, $record->id]) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary">Восстановить</button>
                            </form>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    @empty
        <p>Архив пуст.</p>
    @endforelse
@endsection