import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';


export default defineConfig({
    plugins: [
        laravel({
            input: [
                // =============== Visitor Pages Starts =================

                // ───────────── Auth Pages ─────────────
                'resources/js/pages/visitor-auth-login.js',
                'resources/js/pages/visitor-auth-register.js',
                'resources/js/pages/visitor-auth-forgot-password.js',
                'resources/js/pages/visitor-auth-reset-password.js',

                // ──────────── E-commerce Pages ─────────────
                'resources/js/pages/visitor-products.js',
                'resources/js/pages/visitor-product-card-swatch.js',
                'resources/js/pages/visitor-product-details.js',
                'resources/js/pages/visitor-checkout.js',
                'resources/js/pages/visitor-contact.js',

                // ───────────── Account Pages ─────────────
                'resources/js/pages/visitor-account-address.js',
                'resources/js/pages/visitor-account-reviews.js',
                
                // =============== Visitor Pages Ends =================

                // ================ Admin Pages Starts =================

                // ───────────── Dashboard ─────────────
                'resources/js/pages/admin-main-dashboard.js',

                // ───────────── Auth Pages ─────────────
                'resources/js/pages/admin-auth-login.js',
                'resources/js/pages/admin-auth-forgot-password.js',
                'resources/js/pages/admin-auth-reset-password.js',

                // ───────────── E-commerce Pages ─────────────
                'resources/js/pages/admin-ecommerce-category.js',
                'resources/js/pages/admin-ecommerce-brand.js',
                'resources/js/pages/admin-ecommerce-product-index.js',
                'resources/js/pages/admin-ecommerce-product-create.js',
                'resources/js/pages/admin-ecommerce-product-edit.js',
                'resources/js/pages/admin-ecommerce-product-details.js',
                'resources/js/pages/admin-ecommerce-order-index.js',
                'resources/js/pages/admin-ecommerce-order-pos.js',
                'resources/js/pages/admin-ecommerce-customer.js',
                'resources/js/pages/admin-ecommerce-cart.js',
                'resources/js/pages/admin-ecommerce-refund.js',
                'resources/js/pages/admin-ecommerce-attribute.js',
                'resources/js/pages/admin-ecommerce-review.js',
                'resources/js/pages/admin-ecommerce-coupon.js',

                // ───────────── CMS Pages ─────────────
                'resources/js/pages/admin-cms-banner.js',
                'resources/js/pages/admin-cms-offer.js',
                'resources/js/pages/admin-cms-page-edit.js',
                'resources/js/pages/admin-cms-faq.js',

                // ───────────── Settings Pages ─────────────
                'resources/js/pages/admin-settings-users-index.js',
                'resources/js/pages/admin-settings-users-role-details.js',
                'resources/js/pages/admin-settings-configuration.js',

                'resources/js/app.js',
                'resources/js/maps/leaflet-data.js',
                'resources/js/pages/apps-api-keys.js',
                'resources/js/pages/apps-calendar.js',
                'resources/js/pages/apps-chat.js',
                'resources/js/pages/apps-create-invoice.js',
                'resources/js/pages/apps-crm-pipeline.js',
                'resources/js/pages/apps-email-compose.js',
                'resources/js/pages/apps-email.js',
                'resources/js/pages/auth-password.js',
                'resources/js/pages/auth-two-factor.js',
                'resources/js/pages/chart-apex-area.js',
                'resources/js/pages/chart-apex-bar.js',
                'resources/js/pages/chart-apex-boxplot.js',
                'resources/js/pages/chart-apex-bubble.js',
                'resources/js/pages/chart-apex-candlestick.js',
                'resources/js/pages/chart-apex-column.js',
                'resources/js/pages/chart-apex-funnel.js',
                'resources/js/pages/chart-apex-heatmap.js',
                'resources/js/pages/chart-apex-line.js',
                'resources/js/pages/chart-apex-mixed.js',
                'resources/js/pages/chart-apex-pie.js',
                'resources/js/pages/chart-apex-polar-area.js',
                'resources/js/pages/chart-apex-radar.js',
                'resources/js/pages/chart-apex-radialbar.js',
                'resources/js/pages/chart-apex-range.js',
                'resources/js/pages/chart-apex-scatter.js',
                'resources/js/pages/chart-apex-slope.js',
                'resources/js/pages/chart-apex-sparklines.js',
                'resources/js/pages/chart-apex-timeline.js',
                'resources/js/pages/chart-apex-treemap.js',
                'resources/js/pages/chartjs-area.js',
                'resources/js/pages/chartjs-bar.js',
                'resources/js/pages/chartjs-line.js',
                'resources/js/pages/chartjs-other.js',
                'resources/js/pages/coming-soon.js',
                'resources/js/pages/custom-table.js',
                'resources/js/pages/dashboard-ecommerce.js',
                'resources/js/pages/dashboard-projects.js',
                'resources/js/pages/datatables-ajax.js',
                'resources/js/pages/datatables-basic.js',
                'resources/js/pages/datatables-checkbox-select.js',
                'resources/js/pages/datatables-child-rows.js',
                'resources/js/pages/datatables-column-search.js',
                'resources/js/pages/datatables-export-data.js',
                'resources/js/pages/datatables-fixed-columns.js',
                'resources/js/pages/datatables-fixed-header.js',
                'resources/js/pages/datatables-javascript-source.js',
                'resources/js/pages/datatables-range-search.js',
                'resources/js/pages/datatables-rendering.js',
                'resources/js/pages/datatables-rows-add.js',
                'resources/js/pages/datatables-scroll.js',
                'resources/js/pages/datatables-select.js',
                'resources/js/pages/datatables-show-hide-columns.js',
                'resources/js/pages/ecommerce-product-add.js',
                'resources/js/pages/ecommerce-product-views.js',
                'resources/js/pages/ecommerce-products.js',
                'resources/js/pages/ecommerce-reviews.js',
                'resources/js/pages/ecommerce-seller-details.js',
                'resources/js/pages/flags-listing.js',
                'resources/js/pages/form-choice.js',
                'resources/js/pages/form-colorpickr.js',
                'resources/js/pages/form-date-range-picker.js',
                'resources/js/pages/form-elements.js',
                'resources/js/pages/form-fileupload.js',
                'resources/js/pages/form-inputmask.js',
                'resources/js/pages/form-quilljs.js',
                'resources/js/pages/form-range-slider.js',
                'resources/js/pages/form-select2.js',
                // 'resources/js/pages/form-summernote.js',
                'resources/js/pages/form-typehead.js',
                'resources/js/pages/form-wizard.js',
                'resources/js/pages/landing.js',
                'resources/js/pages/maps-leaflet.js',
                'resources/js/pages/maps-vector.js',
                'resources/js/pages/plugins-animation.js',
                'resources/js/pages/plugins-clipboard.js',
                'resources/js/pages/plugins-nestable.js',
                'resources/js/pages/plugins-pass-meter.js',
                'resources/js/pages/plugins-pdf-viewer.js',
                'resources/js/pages/plugins-plyr.js',
                'resources/js/pages/plugins-sweetalerts.js',
                'resources/js/pages/plugins-tour.js',
                'resources/js/pages/plugins-treeview.js',
                'resources/js/pages/ui-alerts.js',
                'resources/js/pages/ui-modals.js',
                'resources/js/pages/ui-notifications.js',
                'resources/js/vendor.js'
            ],
            refresh: true,
        }),

    ],
});