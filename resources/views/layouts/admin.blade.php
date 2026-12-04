<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Content-Language" content="en">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Admin Dashboard - Book Sharing System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, shrink-to-fit=no"/>
    <meta name="description" content="Admin panel for Book Sharing System">
    
    <link rel="icon" href="{{ asset('admin-assets/favicon.ico') }}">
    
    <!-- Theme Styles -->
    <link href="{{ asset('admin-assets/assets/styles/main.css') }}" rel="stylesheet">

    <!-- Theme Scripts -->
    <script defer src="{{ asset('admin-assets/assets/scripts/main.js') }}"></script>
    <script defer src="{{ asset('admin-assets/assets/scripts/demo.js') }}"></script>
    <script defer src="{{ asset('admin-assets/assets/scripts/toastr.js') }}"></script>
    <script defer src="{{ asset('admin-assets/assets/scripts/scrollbar.js') }}"></script>
    <script defer src="{{ asset('admin-assets/assets/scripts/fullcalendar.js') }}"></script>
    <script defer src="{{ asset('admin-assets/assets/scripts/maps.js') }}"></script>
    <script defer src="{{ asset('admin-assets/assets/scripts/chart_js.js') }}"></script>
</head>
<body>
    <div class="app-container app-theme-white body-tabs-shadow fixed-sidebar fixed-header">
        
        <!-- Header -->
        <div class="app-header header-shadow">
            <div class="app-header__logo">
                <div class="logo-src"></div>
                <div class="header__pane ms-auto">
                    <div>
                        <button type="button" class="hamburger close-sidebar-btn hamburger--elastic" data-class="closed-sidebar">
                            <span class="hamburger-box"><span class="hamburger-inner"></span></span>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="app-header__mobile-menu">
                <div>
                    <button type="button" class="hamburger hamburger--elastic mobile-toggle-nav">
                        <span class="hamburger-box"><span class="hamburger-inner"></span></span>
                    </button>
                </div>
            </div>

            <div class="app-header__content">
                <div class="app-header-left">
                    <div class="search-wrapper">
                        <div class="input-holder">
                            <input type="text" class="search-input" placeholder="Type to search">
                            <button class="search-icon"><span></span></button>
                        </div>
                        <button class="btn-close"></button>
                    </div>
                </div>
                
                <div class="app-header-right">
                    <div class="header-btn-lg pe-0">
                        <div class="widget-content p-0">
                            <div class="widget-content-wrapper">
                                <div class="widget-content-left">
                                    <div class="btn-group">
                                        <a data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" class="p-0 btn">
                                            <img width="42" class="rounded-circle" src="{{ asset('admin-assets/assets/images/avatars/1.jpg') }}" alt="User Avatar">
                                            <i class="fa fa-angle-down ms-2 opacity-8"></i>
                                        </a>
                                        <div tabindex="-1" role="menu" aria-hidden="true" class="dropdown-menu dropdown-menu-right">
                                            <a href="{{ route('profile.edit') }}" class="dropdown-item">Edit Profile</a>
                                            <div tabindex="-1" class="dropdown-divider"></div>
                                            <!-- Logout Option -->
                                            <form method="POST" action="{{ route('logout') }}">
                                                @csrf
                                                <button type="submit" class="dropdown-item text-danger">Log Out</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="widget-content-left ms-3 header-user-info">
                                    <div class="widget-heading">{{ Auth::user()->name }}</div>
                                    <div class="widget-subheading">{{ ucfirst(Auth::user()->role ?? 'Admin') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-main">
            <!-- Sidebar Navigation -->
            <div class="app-sidebar sidebar-shadow">
                <div class="app-header__logo">
                    <div class="logo-src"></div>
                </div>
                <div class="scrollbar-sidebar">
                    <div class="app-sidebar__inner">
                        <ul class="vertical-nav-menu">
                            <li class="app-sidebar__heading">Overview</li>
                            <li>
                                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'mm-active' : '' }}">
                                    <i class="metismenu-icon pe-7s-rocket"></i> Dashboard
                                </a>
                            </li>
                            <li class="app-sidebar__heading">Platform Management</li>
                            <li>
                                <a href="{{ route('admin.kyc.index') }}" class="{{ request()->routeIs('admin.kyc.*') ? 'mm-active' : '' }}">
                                    <i class="metismenu-icon pe-7s-id"></i> KYC Verifications
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.books.index') }}" class="{{ request()->routeIs('admin.books.*') ? 'mm-active' : '' }}">
                                    <i class="metismenu-icon pe-7s-notebook"></i> Book Directory
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.transactions.index') }}" class="{{ request()->routeIs('admin.transactions.*') ? 'mm-active' : '' }}">
                                    <i class="metismenu-icon pe-7s-repeat"></i> Transactions & Loans
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.locations.index') }}" class="{{ request()->routeIs('admin.locations.*') ? 'mm-active' : '' }}">
                                    <i class="metismenu-icon pe-7s-map-marker"></i> Location & Geofence
                                </a>
                            </li>
                            <li class="app-sidebar__heading">Security & Integrations</li>
                            <li>
                                <a href="{{ route('admin.ledger.index') }}" class="{{ request()->routeIs('admin.ledger.*') ? 'mm-active' : '' }}">
                                    <i class="metismenu-icon pe-7s-shield"></i> Ledger Verification
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.security.index') }}" class="{{ request()->routeIs('admin.security.*') ? 'mm-active' : '' }}">
                                    <i class="metismenu-icon pe-7s-attention"></i> Security Alerts
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.telegram.index') }}" class="{{ request()->routeIs('admin.telegram.*') ? 'mm-active' : '' }}">
                                    <i class="metismenu-icon pe-7s-paper-plane"></i> Telegram Config
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Dynamic Content Outer Area -->
            <div class="app-main__outer">
                    <div class="app-main__inner">
                        @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @yield('content')
                </div>

                <!-- Footer -->
                <div class="app-wrapper-footer">
                    <div class="app-footer">
                        <div class="app-footer__inner">
                            <div class="app-footer-left">
                                <span class="text-muted">&copy; {{ date('Y') }} Book Sharing System - Admin Panel</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>