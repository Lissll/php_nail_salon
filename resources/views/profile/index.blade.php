@extends('layouts.app')

@section('title', 'Личный кабинет')

@section('content')
<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-heading">Личный кабинет</h2>
        <p class="page-subtitle">Ваши данные и настройки безопасности</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card text-center rn-sticky">
            <div class="card-body p-4 p-lg-5">
                <div class="rn-avatar mx-auto mb-3">
                    @if($user->avatar)<img src="{{ asset('storage/'.$user->avatar) }}" alt="Аватар" class="profile-avatar">@else{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}@endif
                </div>
                <h4 class="mb-2">{{ $user->name }}</h4>
                <span class="rn-role-pill mb-4 d-inline-block">
                    @if($user->isAdmin()) Администратор
                    @elseif($user->isManager()) Менеджер
                    @elseif($user->isMaster()) Мастер
                    @else Клиент
                    @endif
                </span>

                <div class="text-start mt-2">
                    <div class="d-flex align-items-center gap-3 py-3" style="border-bottom: 1px solid var(--rn-border-soft);">
                        <span style="width: 2.4rem; height: 2.4rem; border-radius: .8rem; background: var(--rn-100); color: var(--rn-700); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <div style="min-width: 0;">
                            <div class="text-muted" style="font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em;">Email</div>
                            <div style="font-weight: 700; overflow: hidden; text-overflow: ellipsis;">{{ $user->email }}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 py-3">
                        <span style="width: 2.4rem; height: 2.4rem; border-radius: .8rem; background: var(--rn-100); color: var(--rn-700); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="bi bi-calendar3"></i>
                        </span>
                        <div>
                            <div class="text-muted" style="font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em;">В системе с</div>
                            <div style="font-weight: 700;">{{ $user->created_at->format('d.m.Y') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-primary">
                Редактирование профиля
            </div>
            <div class="card-body p-4 p-lg-5">
                <form method="POST" enctype="multipart/form-data" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <h6 class="rn-section-title"><i class="bi bi-person"></i> Основная информация</h6>
                    @if($user->isMaster())
                        <div class="mb-4">
                            <label for="avatar" class="form-label">Фотография профиля</label>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <div class="rn-avatar profile-avatar-current">
                                    @if($user->avatar)
                                        <img src="{{ asset('storage/' . $user->avatar) }}" alt="Текущая фотография мастера" class="profile-avatar">
                                    @else
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                    @endif
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" id="avatar" name="avatar" class="form-control @error('avatar') is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                    <div class="form-text">Можно загрузить JPG, PNG или WEBP размером до 2 МБ. Новая фотография заменит текущую.</div>
                                    @error('avatar')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="row g-3 mb-4">
                        <div class="col-md-6 mb-1">
                            <label for="name" class="form-label">Имя</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name', $user->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-1">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror"
                                   id="email" name="email" value="{{ old('email', $user->email) }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6"><label for="phone" class="form-label">Телефон</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"></div>
                    </div>
                    @if($user->isMaster())
                    <h6 class="rn-section-title"><i class="bi bi-briefcase"></i> Публичный профиль мастера</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6"><label class="form-label" for="specialization">Специализация</label><input class="form-control" id="specialization" name="specialization" maxlength="150" value="{{ old('specialization', $user->specialization) }}" placeholder="Например, маникюр и nail-дизайн"></div>
                        <div class="col-md-6"><label class="form-label" for="experience_years">Опыт работы, лет</label><input type="number" min="0" max="60" class="form-control" id="experience_years" name="experience_years" value="{{ old('experience_years', $user->experience_years) }}"></div>
                        <div class="col-12"><label class="form-label" for="bio">О себе</label><textarea class="form-control" id="bio" name="bio" rows="4" maxlength="2000" placeholder="Расскажите о своём опыте, подходе и услугах">{{ old('bio', $user->bio) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label" for="education">Обучение и квалификация</label><textarea class="form-control" id="education" name="education" rows="3" maxlength="1500" placeholder="Курсы, школы, сертификаты">{{ old('education', $user->education) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label" for="achievements">Достижения</label><textarea class="form-control" id="achievements" name="achievements" rows="3" maxlength="1500" placeholder="Конкурсы, награды, профессиональные достижения">{{ old('achievements', $user->achievements) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label" for="work_style">Подход к работе</label><textarea class="form-control" id="work_style" name="work_style" rows="3" maxlength="1500" placeholder="Расскажите о своём подходе к клиентам и работе">{{ old('work_style', $user->work_style) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label" for="services_description">Направления и услуги</label><textarea class="form-control" id="services_description" name="services_description" rows="3" maxlength="1500" placeholder="Какие процедуры и техники выполняете">{{ old('services_description', $user->services_description) }}</textarea></div>
                        <div class="col-12"><small class="text-muted">Эти сведения отображаются в публичной карточке мастера, которую клиенты видят перед записью.</small></div>
                    </div>
                    @endif

                    <h6 class="rn-section-title"><i class="bi bi-shield-lock"></i> Смена пароля</h6>
                    <p class="text-muted small" style="font-weight: 600; margin-top: -.75rem;">Заполните поля ниже, только если хотите задать новый пароль.</p>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4 mb-1">
                            <label for="current_password" class="form-label">Текущий пароль</label>
                            <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                   id="current_password" name="current_password" placeholder="••••••••">
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-1">
                            <label for="new_password" class="form-label">Новый пароль</label>
                            <input type="password" class="form-control @error('new_password') is-invalid @enderror"
                                   id="new_password" name="new_password" placeholder="••••••••">
                            @error('new_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-1">
                            <label for="new_password_confirmation" class="form-label">Подтверждение</label>
                            <input type="password" class="form-control" id="new_password_confirmation" name="new_password_confirmation" placeholder="••••••••">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> Сохранить изменения
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection