<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rose Nails — @yield('title', 'CRM')</title>

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Unbounded:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pages.css') }}">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-xl navbar-salon sticky-top">
        <div class="container">
            <a class="navbar-brand" href="{{ route('dashboard') }}">
                Rose Nails
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Меню">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    @auth
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('appointments.*') ? 'active' : '' }}" href="{{ route('appointments.index') }}">
                                <i class="bi bi-calendar3"></i> Записи
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('services.index') || request()->routeIs('services.public') ? 'active' : '' }}" href="{{ route('services.index') }}">
                                <i class="bi bi-stars"></i> Услуги
                            </a>
                        </li>
                        @if(Auth::user()->isAdmin() || Auth::user()->isManager())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('services.manage') || request()->routeIs('services.edit') ? 'active' : '' }}" href="{{ route('services.manage') }}">
                                    <i class="bi bi-sliders"></i> Управление
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('promotions.*') ? 'active' : '' }}" href="{{ route('promotions.manage') }}">
                                    <i class="bi bi-tag"></i> Акции
                                </a>
                            </li>
                            <li class="nav-item"><a class="nav-link {{ request()->routeIs('archive.*') ? 'active' : '' }}" href="{{ route('archive.index') }}"><i class="bi bi-archive"></i> Архив</a></li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                                    <i class="bi bi-people"></i> Команда
                                </a>
                            </li>
                        @endif
                        @if(Auth::user()->isClient())
                            @php
                                $notifications = Auth::user()->notifications()->latest()->limit(5)->get();
                                $unreadNotificationsCount = Auth::user()->unreadNotifications()->count();
                            @endphp
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="notificationsMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-bell"></i> Уведомления
                                    @if($unreadNotificationsCount)<span class="badge bg-danger">{{ $unreadNotificationsCount }}</span>@endif
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsMenu" style="min-width:280px">
                                    @forelse($notifications as $notification)
                                        <li>
                                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                                @csrf
                                                <button type="submit" class="dropdown-item text-wrap {{ $notification->read_at ? '' : 'fw-bold' }}">
                                                    <strong>{{ $notification->data['title'] ?? 'Уведомление' }}</strong><br>
                                                    <small>{{ $notification->data['message'] ?? '' }}</small>
                                                </button>
                                            </form>
                                        </li>
                                    @empty
                                        <li><span class="dropdown-item text-muted">Новых уведомлений нет</span></li>
                                    @endforelse
                                </ul>
                            </li>
                        @endif
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}">
                                <i class="bi bi-person"></i> Профиль
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('contacts.*') ? 'active' : '' }}" href="{{ route('contacts.index') }}">
                                <i class="bi bi-geo-alt"></i> Контакты
                            </a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-link nav-link">
                                    <i class="bi bi-box-arrow-right"></i> Выход
                                </button>
                            </form>
                        </li>
                    @endauth
                    @guest
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}"><i class="bi bi-key"></i> Вход</a>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main class="container mt-4 flex-grow-1">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрыть"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show alert-auto-dismiss" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрыть"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show alert-auto-dismiss" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрыть"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="footer-salon mt-auto">
        <div class="container">
            <div class="brand-line">Rose Nails</div>
            <span class="text-muted">© {{ date('Y') }} Маникюрный салон. Все права защищены.</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" defer></script>
    @stack('scripts')
</body>
</html>