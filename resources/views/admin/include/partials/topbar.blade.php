@php $adminBrand = \App\Support\AdminBranding::logos(); @endphp
<header class="app-topbar">
    <div class="container-fluid topbar-menu">
        <div class="d-flex align-items-center gap-2">
            <!-- Topbar Brand Logo -->
            <div class="logo-topbar">
                <!-- Logo light -->
                <a class="logo-light" href="{{ url('/') }}" title="View the storefront">
                    <span class="logo-lg">
                        <img alt="Sodai" src="{{ $adminBrand['logo_dark'] }}" />
                    </span>
                    <span class="logo-sm">
                        <img alt="Sodai" src="{{ $adminBrand['logo_dark_small'] }}" />
                    </span>
                </a>
                <!-- Logo Dark -->
                <a class="logo-dark" href="{{ url('/') }}" title="View the storefront">
                    <span class="logo-lg">
                        <img alt="Sodai" src="{{ $adminBrand['logo'] }}" />
                    </span>
                    <span class="logo-sm">
                        <img alt="Sodai" src="{{ $adminBrand['logo_small'] }}" />
                    </span>
                </a>
            </div>
            <!-- Sidebar Menu Toggle Button -->
            <button class="sidenav-toggle-button btn btn-default btn-icon" type="button">
                <i data-lucide="menu"></i>
            </button>
        </div>
        <div class="d-flex align-items-center gap-2">
            <div class="topbar-item" id="theme-dropdown">
                <div class="dropdown">
                    <button aria-expanded="false" aria-haspopup="false" class="topbar-link" data-bs-toggle="dropdown" type="button">
                        <i class="topbar-link-icon d-none" data-lucide="sun" id="theme-icon-light"></i>
                        <i class="topbar-link-icon d-none" data-lucide="moon" id="theme-icon-dark"></i>
                        <i class="topbar-link-icon d-none" data-lucide="sun-moon" id="theme-icon-system"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end" data-thememode="dropdown">
                        <label class="dropdown-item">
                            <input class="form-check-input" name="data-bs-theme" style="display: none" type="radio" value="light" />
                            <i class="align-middle me-1 fs-16" data-lucide="sun"></i>
                            <span class="align-middle">Light</span>
                        </label>
                        <label class="dropdown-item">
                            <input class="form-check-input" name="data-bs-theme" style="display: none" type="radio" value="dark" />
                            <i class="align-middle me-1 fs-16" data-lucide="moon"></i>
                            <span class="align-middle">Dark</span>
                        </label>
                        <label class="dropdown-item">
                            <input class="form-check-input" name="data-bs-theme" style="display: none" type="radio" value="system" />
                            <i class="align-middle me-1 fs-16" data-lucide="sun-moon"></i>
                            <span class="align-middle">System</span>
                        </label>
                    </div>
                    <!-- end dropdown-menu-->
                </div>
                <!-- end dropdown-->
            </div>
            <div class="topbar-item d-none d-sm-flex" id="fullscreen-toggler">
                <button class="topbar-link" data-toggle="fullscreen" type="button">
                    <i class="topbar-link-icon" data-lucide="maximize"></i>
                    <i class="topbar-link-icon d-none" data-lucide="minimize"></i>
                </button>
            </div>
            <div class="topbar-item" id="notification-dropdown-people">
                <div class="dropdown">
                    <button aria-expanded="false" aria-haspopup="false" class="topbar-link dropdown-toggle drop-arrow-none"
                        data-bs-auto-close="outside" data-bs-toggle="dropdown" type="button">
                        <i class="topbar-link-icon animate-ring" data-lucide="bell"></i>
                        @if (($topbarNotifications['total'] ?? 0) > 0)
                            <span class="badge text-bg-danger badge-circle topbar-badge">
                                {{ $topbarNotifications['total'] > 9 ? '9+' : $topbarNotifications['total'] }}
                            </span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-lg p-0">
                        <div class="px-3 py-2 border-bottom">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h6 class="m-0 fs-md fw-semibold">Notifications</h6>
                                </div>
                                <div class="col text-end d-flex align-items-center justify-content-end gap-2">
                                    <span class="badge badge-soft-success badge-label py-1">
                                        {{ str_pad((string) ($topbarNotifications['total'] ?? 0), 2, '0', STR_PAD_LEFT) }} Notifications
                                    </span>
                                    @if (($topbarNotifications['total'] ?? 0) > 0)
                                        <form action="{{ route('admin.notifications.read-all') }}" method="POST">
                                            @csrf
                                            <button class="btn btn-link btn-sm p-0 align-baseline" type="submit">
                                                Mark all as read
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div style="max-height: 300px" data-simplebar="">
                            @forelse (($topbarNotifications['items'] ?? collect()) as $notification)
                                <div class="dropdown-item notification-item py-2 text-wrap">
                                    <div class="d-flex align-items-center gap-3">
                                        <a class="flex-grow-1 text-reset text-decoration-none"
                                            href="{{ $notification['url'] }}">
                                            <span class="d-flex align-items-center gap-3">
                                                <span class="flex-shrink-0 position-relative">
                                                    <span
                                                        class="avatar-md rounded-circle bg-{{ $notification['color'] }}-subtle text-{{ $notification['color'] }} d-inline-flex align-items-center justify-content-center">
                                                        <i class="fs-lg" data-lucide="{{ $notification['icon'] }}"></i>
                                                    </span>
                                                </span>
                                                <span class="flex-grow-1 text-muted">
                                                    <span class="fw-medium text-body">{{ $notification['title'] }}</span>
                                                    {{ $notification['text'] }}
                                                    <br />
                                                    <span class="fs-xs">{{ $notification['time']->diffForHumans() }}</span>
                                                </span>
                                            </span>
                                        </a>
                                        <form action="{{ route('admin.notifications.dismiss') }}" method="POST"
                                            class="flex-shrink-0">
                                            @csrf
                                            <input type="hidden" name="type" value="{{ $notification['type'] }}">
                                            <input type="hidden" name="id" value="{{ $notification['id'] }}">
                                            <button class="btn btn-link p-0 text-muted" type="submit"
                                                title="Dismiss notification" aria-label="Dismiss notification">
                                                <i class="fs-lg" data-lucide="x"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="dropdown-item notification-item py-4 text-center text-muted text-wrap">
                                    No new notifications.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
            <div class="topbar-item nav-user" id="simple-user-dropdown">
                <div class="dropdown">
                    <button aria-expanded="false" aria-haspopup="false" class="topbar-link dropdown-toggle drop-arrow-none px-2 border-0 bg-transparent" data-bs-toggle="dropdown" type="button">
                        <img alt="{{ auth('admin')->user()?->name ?? 'Administrator' }}"
                            class="rounded-circle me-lg-2 d-flex"
                            src="{{ auth('admin')->user()?->avatar_url ?? asset('images/users/user.png') }}" width="32" />
                        <div class="d-lg-flex align-items-center gap-1 d-none">
                            <h5 class="my-0">{{ auth('admin')->user()?->name ?? 'Administrator' }}</h5>
                            <i class="align-middle" data-lucide="chevron-down"></i>
                        </div>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <!-- Header -->
                        <div class="dropdown-header noti-title">
                            <h6 class="text-overflow m-0">Welcome back!</h6>
                        </div>
                        <!-- My Profile -->
                        <a class="dropdown-item" href="{{ route('admin.users.profile.show') }}">
                            <i class="me-1 fs-lg align-middle" data-lucide="circle-user-round"></i>
                            <span class="align-middle">Profile</span>
                        </a>
                        <!-- Account settings, only for admins who can open them -->
                        @admincan('setting.view')
                            <a class="dropdown-item" href="{{ route('admin.settings.index') }}">
                                <i class="me-1 fs-lg align-middle" data-lucide="bolt"></i>
                                <span class="align-middle">Account Settings</span>
                            </a>
                        @endadmincan
                        <div class="dropdown-divider"></div>
                        <!-- Logout -->
                        <form action="{{ route('admin.logout') }}" method="POST">
                            @csrf
                            <button class="dropdown-item text-danger fw-semibold" type="submit">
                                <i class="me-1 fs-lg align-middle" data-lucide="log-out"></i>
                                <span class="align-middle">Log Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<!-- Topbar End -->
