<header class="app-topbar">
    <div class="container-fluid topbar-menu">
        <div class="d-flex align-items-center gap-2">
            <!-- Topbar Brand Logo -->
            <div class="logo-topbar">
                <!-- Logo light -->
                <a class="logo-light" href="{{ url('/') }}" title="View the storefront">
                    <span class="logo-lg">
                        <img alt="Sodai" src="/images/logo-sodai-white.png" />
                    </span>
                    <span class="logo-sm">
                        <img alt="Sodai" src="/images/logo-sodai-mark-white.png" />
                    </span>
                </a>
                <!-- Logo Dark -->
                <a class="logo-dark" href="{{ url('/') }}" title="View the storefront">
                    <span class="logo-lg">
                        <img alt="Sodai" src="/images/logo-black.png" />
                    </span>
                    <span class="logo-sm">
                        <img alt="Sodai" src="/images/logo-sodai-mark-dark.png" />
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
            <div class="topbar-item d-none d-sm-flex">
                <button class="topbar-link btn-theme-setting" data-bs-target="#theme-settings-offcanvas" data-bs-toggle="offcanvas" type="button">
                    <i class="topbar-link-icon" data-lucide="settings"></i>
                </button>
            </div>
            <div class="topbar-item nav-user" id="simple-user-dropdown">
                <div class="dropdown">
                    <button aria-expanded="false" aria-haspopup="false" class="topbar-link dropdown-toggle drop-arrow-none px-2 border-0 bg-transparent" data-bs-toggle="dropdown" type="button">
                        <img alt="{{ auth('admin')->user()?->name ?? 'Administrator' }}"
                            class="rounded-circle me-lg-2 d-flex"
                            src="{{ auth('admin')->user()?->avatar_url ?? '/images/users/user-1.jpg' }}" width="32" />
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
