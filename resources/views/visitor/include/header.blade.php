<!-- ----- Header Section Start -----  -->
@php $brand = \App\Support\StorefrontBranding::logos(); @endphp
<header class="ec-header">
    <!-- Ec Header Bottom  Start -->
    <div class="ec-header-bottom d-none d-lg-block">
        <div class="container position-relative">
            <div class="row">
                <div class="ec-flex">
                    <!-- Ec Header Logo Start -->
                    <div class="align-self-center">
                        <div class="header-logo">
                            <a href="{{ route('visitor.index') }}">
                                <img src="{{ $brand['logo'] }}" alt="{{ setting('company', 'name', 'Site') }}" />
                                <img class="dark-logo" src="{{ $brand['logo_dark'] }}"
                                    alt="{{ setting('company', 'name', 'Site') }}" style="display: none;" />
                            </a>
                        </div>
                    </div>
                    <!-- Ec Header Logo End -->

                    <!-- Ec Header Search Start -->
                    <div class="align-self-center">
                        <div class="header-search">
                            <form class="ec-btn-group-form" action="#">
                                <input class="form-control ec-search-bar" placeholder="Search products..."
                                    type="text">
                                <button class="submit" type="submit"><i class="fi-rr-search"></i></button>
                            </form>
                        </div>
                    </div>
                    <!-- Ec Header Search End -->

                    <!-- Ec Header Button Start -->
                    <div class="align-self-center">
                        <div class="ec-header-bottons">

                            <!-- Header User Start -->
                            <div class="ec-header-user dropdown">
                                <button class="dropdown-toggle" data-bs-toggle="dropdown"><i
                                        class="fi-rr-user"></i></button>
                                <ul class="dropdown-menu dropdown-menu-right">
                                    @auth('customer')
                                        <li>
                                            <a class="dropdown-item" href="{{ route('visitor.account.show') }}">Account</a>
                                        </li>
                                        <li><a class="dropdown-item" href="{{ route('visitor.checkout') }}">Checkout</a></li>
                                        <li>
                                            <form action="{{ route('visitor.logout') }}" method="POST" class="m-0">
                                                @csrf
                                                <button type="submit" class="dropdown-item">Logout</button>
                                            </form>
                                        </li>
                                    @else
                                        <li><a class="dropdown-item" href="{{ route('visitor.register') }}">Register</a>
                                        </li>
                                        <li><a class="dropdown-item" href="{{ route('visitor.login') }}">Login</a></li>
                                    @endauth
                                </ul>
                            </div>
                            <!-- Header User End -->
                            <!-- Header wishlist Start -->
                            <a href="{{ route('visitor.account.wishlist.index') }}" class="ec-header-btn ec-header-wishlist">
                                <div class="header-icon"><i class="fi-rr-heart"></i></div>
                                <span class="ec-header-count">4</span>
                            </a>
                            <!-- Header wishlist End -->
                            <!-- Header Cart Start -->
                            <a href="#ec-side-cart" class="ec-header-btn ec-side-toggle">
                                <div class="header-icon"><i class="fi-rr-shopping-bag"></i></div>
                                <span class="ec-header-count cart-count-lable">{{ $miniCartCount ?? 0 }}</span>
                            </a>
                            <!-- Header Cart End -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Ec Header Button End -->
    <!-- Header responsive Bottom  Start -->
    <div class="ec-header-bottom d-lg-none">
        <div class="container position-relative">
            <div class="row ">

                <!-- Ec Header Logo Start -->
                <div class="col">
                    <div class="header-logo">
                        <a href="{{ route('visitor.index') }}">
                            <img src="{{ $brand['logo'] }}" alt="{{ setting('company', 'name', 'Site') }}" />
                            <img class="dark-logo" src="{{ $brand['logo_dark'] }}"
                                alt="{{ setting('company', 'name', 'Site') }}" style="display: none;" />
                        </a>
                    </div>
                </div>
                <!-- Ec Header Logo End -->
                <!-- Ec Header Search Start -->
                <div class="col">
                    <div class="header-search">
                        <form class="ec-btn-group-form" action="#">
                            <input class="form-control ec-search-bar" placeholder="Search products..." type="text">
                            <button class="submit" type="submit"><i class="fi-rr-search"></i></button>
                        </form>
                    </div>
                </div>
                <!-- Ec Header Search End -->
            </div>
        </div>
    </div>
    <!-- Header responsive Bottom  End -->
    <!-- EC Main Menu Start -->
    <div id="ec-main-menu-desk" class="d-none d-lg-block sticky-nav">
        <div class="container position-relative">
            <div class="row">
                <div class="col-md-12 align-self-center">
                    <div class="ec-main-menu">
                        @if (request()->routeIs('visitor.index'))
                            <button class="ec-header-btn ec-sidebar-toggle" type="button">
                                <i class="fi fi-rr-apps"></i>
                            </button>
                        @endif
                        <ul>
                            <li><a href="{{ route('visitor.index') }}">Home</a></li>
                            <li class="dropdown position-static">
                                <a href="{{ route('visitor.products.index') }}">Categories</a>
                                <ul class="mega-menu d-block">
                                    <li class="d-flex flex-wrap">
                                        @forelse ($navCategories as $category)
                                            <ul class="d-block">
                                                <li class="menu_title">
                                                    <a href="{{ route('visitor.products.category', $category->slug) }}">{{ $category->name }}</a>
                                                </li>
                                                @foreach ($category->activeChildren as $child)
                                                    <li>
                                                        <a href="{{ route('visitor.products.category', $child->slug) }}">{{ $child->name }}</a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @empty
                                            <ul class="d-block">
                                                <li class="menu_title"><a href="{{ route('visitor.products.index') }}">All products</a></li>
                                            </ul>
                                        @endforelse
                                    </li>
                                </ul>
                            </li>

                            <li>
                                <a href="{{ route('visitor.products.index') }}">Products</a>
                            </li>
                            <li>
                                <a href="{{ route('visitor.offers') }}">Hot Offers</a>
                            </li>
                            @if (request()->routeIs('visitor.index'))
                                <li class="dropdown scroll-to">
                                    <a href="#arrivals"><i class="fi fi-rr-sort-amount-down-alt"></i></a>
                                    <ul class="sub-menu">
                                        <li class="menu_title">Scroll To Section</li>
                                        <li><a href="#arrivals" data-scroll="arrivals" class="nav-scroll">New Arrivals</a></li>
                                        <li><a href="#categories" data-scroll="categories" class="nav-scroll">Categories</a></li>
                                        <li><a href="#offers" data-scroll="offers" class="nav-scroll">Offers</a></li>
                                        <li><a href="#services" data-scroll="services" class="nav-scroll">Services</a></li>
                                    </ul>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Ec Main Menu End -->
    <!-- ekka Mobile Menu Start -->
    <div id="ec-mobile-menu" class="ec-side-cart ec-mobile-menu">
        <div class="ec-menu-title">
            <span class="menu_title">My Menu</span>
            <button class="ec-close">×</button>
        </div>
        <div class="ec-menu-inner">
            <div class="ec-menu-content">
                <ul>
                    <li><a href="{{ route('visitor.index') }}">Home</a></li>
                    <li>
                        <a href="{{ route('visitor.products.index') }}">Categories</a>
                        <ul class="sub-menu">
                            @foreach ($navCategories as $category)
                                <li>
                                    <a href="{{ route('visitor.products.category', $category->slug) }}">{{ $category->name }}</a>
                                    @if ($category->activeChildren->isNotEmpty())
                                        <ul class="sub-menu">
                                            @foreach ($category->activeChildren as $child)
                                                <li><a href="{{ route('visitor.products.category', $child->slug) }}">{{ $child->name }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </li>
                    <li><a href="{{ route('visitor.products.index') }}">Products</a></li>
                    <li><a href="{{ route('visitor.offers') }}">Hot Offers</a></li>
                    <li><a href="{{ route('visitor.about') }}">About Us</a></li>
                    <li><a href="{{ route('visitor.faq') }}">FAQ</a></li>
                    <li><a href="{{ route('visitor.contact') }}">Contact</a></li>
                    <li><a href="{{ route('visitor.track-order') }}">Track Order</a></li>
                    @auth('customer')
                        <li><a href="{{ route('visitor.account.show') }}">My Account</a></li>
                    @else
                        <li><a href="{{ route('visitor.login') }}">Login</a></li>
                    @endauth
                </ul>
            </div>
            <div class="header-res-lan-curr">
                <!-- Social Start -->
                <div class="header-res-social">
                    <div class="header-top-social">
                        <ul class="mb-0">
                            @foreach (['facebook' => 'eci-facebook', 'twitter' => 'eci-twitter', 'instagram' => 'eci-instagram', 'linkedin' => 'eci-linkedin'] as $network => $icon)
                                @php $profileUrl = setting('social', $network . '_url'); @endphp
                                <li class="list-inline-item">
                                    @if ($profileUrl)
                                        <a class="hdr-{{ $network }}" href="{{ $profileUrl }}" target="_blank"
                                            rel="noopener noreferrer"><i class="ecicon {{ $icon }}"></i></a>
                                    @else
                                        <span class="hdr-{{ $network }}"><i class="ecicon {{ $icon }}"></i></span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <!-- Social End -->
            </div>
        </div>
    </div>
    <!-- ekka mobile Menu End -->
</header>
<!-- ----- Header Section End ----- -->

<!-- ----- Cart Section Start ----- -->
<div class="ec-side-cart-overlay"></div>
<div id="ec-side-cart" class="ec-side-cart">
    <div class="ec-cart-inner">
        <div class="ec-cart-top">
            <div class="ec-cart-title">
                <span class="cart_title">My Cart</span>
                <button class="ec-close">×</button>
            </div>
            <ul class="eccart-pro-items">
                @forelse (($miniCart->items ?? collect()) as $item)
                    <li>
                        <a href="{{ route('visitor.products.show', $item->variant->product->slug) }}"
                            class="sidecart_pro_img">
                            <img src="{{ $item->variant->thumbnail
                                ? asset('storage/' . $item->variant->thumbnail)
                                : $item->variant->product->thumbnail_url ?? asset('visitor/images/product-image/1.jpg') }}"
                                alt="product">
                        </a>
                        <div class="ec-pro-content">
                            <a href="{{ route('visitor.products.show', $item->variant->product->slug) }}"
                                class="cart_pro_title">
                                {{ $item->variant->product->name }}
                            </a>
                            @if ($item->variant->options_label)
                                <span class="d-block small text-muted">{{ $item->variant->options_label }}</span>
                            @endif
                            <span class="cart-price"><span>{{ money($item->unit_price) }}</span> x
                                {{ $item->quantity }}</span>
                            <form action="{{ route('visitor.cart.update', $item->id) }}" method="POST">
                                @csrf @method('PATCH')
                                <div class="qty-plus-minus">
                                    <input class="qty-input" type="number" name="quantity" min="1"
                                        value="{{ $item->quantity }}" onchange="this.form.submit()" />
                                </div>
                            </form>
                            <form action="{{ route('visitor.cart.destroy', $item->id) }}" method="POST"
                                class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="remove border-0 bg-transparent p-0">×</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="text-center py-4">Your cart is empty.</li>
                @endforelse
            </ul>
        </div>
        <div class="ec-cart-bottom">
            <div class="cart-sub-total">
                <table class="table cart-table">
                    <tbody>
                        <tr>
                            <td class="text-left">Sub-Total :</td>
                            <td class="text-right">{{ money($miniCartTotal ?? 0) }}</td>
                        </tr>
                        <tr>
                            <td class="text-left">Total :</td>
                            <td class="text-right primary-color">{{ money($miniCartTotal ?? 0) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="cart_btn">
                <a href="{{ route('visitor.cart.index') }}" class="btn btn-primary">View Cart</a>
                <a href="{{ route('visitor.cart.index') }}" class="btn btn-secondary">Checkout</a>
            </div>
        </div>
    </div>
</div>
<!-- ----- Cart Section End ----- -->
