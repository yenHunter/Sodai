<!-- Category Sidebar start -->
<div class="ec-side-cat-overlay"></div>
<div class="col-lg-3 category-sidebar" data-animation="fadeIn">
    <div class="cat-sidebar">
        <div class="cat-sidebar-box">
            <div class="ec-sidebar-wrap">
                <!-- Sidebar Category Block -->
                <div class="ec-sidebar-block">
                    <div class="ec-sb-title">
                        <h3 class="ec-sidebar-title">Category<button class="ec-close">×</button></h3>
                    </div>
                    @forelse ($navCategories as $category)
                        <div class="ec-sb-block-content">
                            <ul>
                                <li>
                                    <div class="ec-sidebar-block-item{{ $category->activeChildren->isNotEmpty() ? ' has-children' : '' }}">
                                        <a href="{{ route('visitor.products.category', $category->slug) }}">
                                            {{ $category->name }}
                                            <span title="Products"> - {{ $category->products_count }}</span>
                                        </a>
                                    </div>
                                    @if ($category->activeChildren->isNotEmpty())
                                        <ul style="display: block;">
                                            @foreach ($category->activeChildren as $child)
                                                <li>
                                                    <div class="ec-sidebar-sub-item">
                                                        <a href="{{ route('visitor.products.category', $child->slug) }}">
                                                            {{ $child->name }}
                                                            <span title="Products"> - {{ $child->products_count }}</span>
                                                        </a>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            </ul>
                        </div>
                    @empty
                        <div class="ec-sb-block-content">
                            <ul>
                                <li>
                                    <div class="ec-sidebar-block-item">
                                        <a href="{{ route('visitor.products.index') }}">All products</a>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    @endforelse
                </div>
                <!-- Sidebar Category Block -->
            </div>
        </div>
        @if (($newArrivals ?? collect())->isNotEmpty())
            <div class="ec-sidebar-slider-cat">
                <div class="ec-sb-slider-title">New Arrivals</div>
                <div class="ec-sb-pro-sl">
                    @foreach ($newArrivals as $product)
                        <div>
                            <div class="ec-sb-pro-sl-item">
                                <a href="{{ route('visitor.products.show', $product->slug) }}"
                                    class="sidekka_pro_img">
                                    <img src="{{ $product->thumbnail_url ?? asset('visitor/images/product-image/6_1.jpg') }}"
                                        alt="{{ $product->name }}" /></a>
                                <div class="ec-pro-content">
                                    <h5 class="ec-pro-title"><a
                                            href="{{ route('visitor.products.show', $product->slug) }}">{{ $product->name }}</a>
                                    </h5>
                                    <div class="ec-pro-rating">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="ecicon eci-star{{ $i <= round($product->average_rating) ? ' fill' : '' }}"></i>
                                        @endfor
                                    </div>
                                    <span class="ec-price">
                                        <span class="new-price">{{ money($product->final_price) }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
<!-- Category Sidebar end -->
