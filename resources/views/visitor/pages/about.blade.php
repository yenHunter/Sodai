@extends('visitor.layout.app', ['title' => $page->meta_title ?: $page->title, 'bodyClass' => 'aboutus_page'])

@section('styles')
@endsection

@section('content')
    <!-- Ec breadcrumb start -->
    <div class="sticky-header-next-sec  ec-breadcrumb section-space-mb">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="row ec_breadcrumb_inner">
                        <div class="col-md-6 col-sm-12">
                            <h2 class="ec-breadcrumb-title">{{ $page->title }}</h2>
                        </div>
                        <div class="col-md-6 col-sm-12">
                            <!-- ec-breadcrumb-list start -->
                            <ul class="ec-breadcrumb-list">
                                <li class="ec-breadcrumb-item"><a href="{{ route('visitor.index') }}">Home</a></li>
                                <li class="ec-breadcrumb-item active">{{ $page->title }}</li>
                            </ul>
                            <!-- ec-breadcrumb-list end -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Ec breadcrumb end -->
    <!-- Ec About Us page -->
    <section class="ec-page-content section-space-p">
        <div class="container">
            <div class="row">
                <div class="col-md-12 text-center">
                    <div class="section-title">
                        <h2 class="ec-bg-title">{{ $page->title }}</h2>
                        <h2 class="ec-title">{{ $page->title }}</h2>
                        <p class="sub-title mb-3">About our business Firm</p>
                    </div>
                </div>
                <div class="ec-common-wrapper">
                    <div class="row">
                        {{-- Only show the image column when the page has one; the old fallback
                             rendered the theme's "1920 X 1080" placeholder box. --}}
                        @if ($page->image_url)
                            <div class="col-md-6 ec-cms-block ec-abcms-block text-center">
                                <div class="ec-cms-block-inner">
                                    <img class="a-img" src="{{ $page->image_url }}" alt="{{ $page->title }}">
                                </div>
                            </div>
                        @endif
                        <div class="{{ $page->image_url ? 'col-md-6' : 'col-md-12' }} ec-cms-block ec-abcms-block text-center">
                            <div class="ec-cms-block-inner">
                                @if ($page->content)
                                    {!! $page->content !!}
                                @else
                                    <h3 class="ec-cms-block-title">What is the ekka?</h3>
                                    <p>
                                        Electronic typesetting text of the printing and typesetting industry. when an
                                        unknown printer took a galley of type and scrambled it to make a type specimen book.
                                        Lorem Ipsum is simply dutmmy text ever since the 1500s, It has survived not only,
                                        but also the leap into electronic typesetting.</p>
                                    <p>Lorem Ipsum is simply dummy text of the printing. It has survived not only five
                                        centuries, but also the leap into electronic typesetting.</p>
                                    <p>Also the leap into electronic typesetting printing and typesetting industry. It has
                                        survived not only five centuries, but also the leap into electronic typesetting,
                                        when an unknown printer took a galley of type and scrambled it to make a type
                                        specimen book. It has survived not only five centuries, but also the leap into
                                        electronic typesetting, remaining essentially unchanged.
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- The theme's Client Review slider held three identical "John Doe" lorem testimonials
         with placeholder avatars; it is gone rather than shown as real feedback. --}}

    <!--  services Section Start -->
    <section class="section ec-services-section section-space-p" id="services">
        <h2 class="d-none">Services</h2>
        <div class="container">
            <div class="row">
                <div class="ec_ser_content ec_ser_content_1 col-sm-12 col-md-6 col-lg-3" data-animation="zoomIn">
                    <div class="ec_ser_inner">
                        <div class="ec-service-image">
                            <i class="fi fi-ts-truck-moving"></i>
                        </div>
                        <div class="ec-service-desc">
                            <h2>Free Shipping</h2>
                            <p>Free shipping on all US order or order above {{ money(200) }}</p>
                        </div>
                    </div>
                </div>
                <div class="ec_ser_content ec_ser_content_2 col-sm-12 col-md-6 col-lg-3" data-animation="zoomIn">
                    <div class="ec_ser_inner">
                        <div class="ec-service-image">
                            <i class="fi fi-ts-hand-holding-seeding"></i>
                        </div>
                        <div class="ec-service-desc">
                            <h2>24X7 Support</h2>
                            <p>Contact us 24 hours a day, 7 days a week</p>
                        </div>
                    </div>
                </div>
                <div class="ec_ser_content ec_ser_content_3 col-sm-12 col-md-6 col-lg-3" data-animation="zoomIn">
                    <div class="ec_ser_inner">
                        <div class="ec-service-image">
                            <i class="fi fi-ts-badge-percent"></i>
                        </div>
                        <div class="ec-service-desc">
                            <h2>30 Days Return</h2>
                            <p>Simply return it within 30 days for an exchange</p>
                        </div>
                    </div>
                </div>
                <div class="ec_ser_content ec_ser_content_4 col-sm-12 col-md-6 col-lg-3" data-animation="zoomIn">
                    <div class="ec_ser_inner">
                        <div class="ec-service-image">
                            <i class="fi fi-ts-donate"></i>
                        </div>
                        <div class="ec-service-desc">
                            <h2>Payment Secure</h2>
                            <p>Contact us 24 hours a day, 7 days a week</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--services Section End -->

@endsection

@section('scripts')
@endsection
