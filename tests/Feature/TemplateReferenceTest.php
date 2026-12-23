<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The UBold demo pages were deleted in two passes (their routes first, then the
 * blade trees and the horizontal-nav partial that only linked to them). A link
 * left behind in a live view is a 404 a visitor finds by clicking, and a view()
 * call left behind is a 500 nobody sees until that page is opened, so this
 * scans the source rather than trusting that the cleanup was complete.
 */
class TemplateReferenceTest extends TestCase
{
    /**
     * URL prefixes whose routes were deleted. Each one is a directory of demo
     * pages, not a single route, so a prefix match is the right granularity.
     */
    private const DEMO_URLS = [
        'apps',
        'ui',
        'layouts',
        'tables',
        'form',
        'charts',
        'icons',
        'pages',
        'plugins',
        'maps',
        'error',
        'auth',
        'auth-split',
        'widgets',
        'configuration',
        'index',
        'landing',
        'dashboard/projects',
    ];

    /**
     * Blade namespaces deleted with the demo trees. `admin.dashboard` is not
     * here because it is also a route name — only its demo `projects` page went.
     */
    private const DEMO_VIEWS = [
        'admin.apps',
        'admin.ui',
        'admin.layouts',
        'admin.tables',
        'admin.form',
        'admin.charts',
        'admin.icons',
        'admin.maps',
        'admin.plugins',
        'admin.error',
        'admin.dashboard.projects',
        'admin.widgets',
        'admin.landing',
        'admin.include.horizontal',
        'admin.include.partials.horizontal-nav',
    ];

    /** @return array<string, string> path => source */
    private function sources(string $directory, string $extension): array
    {
        $sources = [];

        foreach (File::allFiles($directory) as $file) {
            if (str_ends_with($file->getFilename(), $extension)) {
                $sources[$file->getRelativePathname()] = File::get($file->getPathname());
            }
        }

        return $sources;
    }

    public function test_no_view_links_to_a_deleted_demo_page(): void
    {
        $offenders = [];

        foreach ($this->sources(resource_path('views'), '.blade.php') as $path => $source) {
            foreach (self::DEMO_URLS as $prefix) {
                $pattern = '/(?:url\(|href=|action=)\s*["\']{1,2}\/'.preg_quote($prefix, '/').'(?:\/|["\'?])/';

                if (preg_match($pattern, $source, $match)) {
                    $offenders[] = "{$path} → {$match[0]}";

                    break;
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "These views still link to a deleted demo page (delete the link, or restore the feature properly):\n  ".implode("\n  ", $offenders)
        );
    }

    public function test_no_view_or_controller_renders_a_deleted_demo_view(): void
    {
        $offenders = [];

        $sources = $this->sources(resource_path('views'), '.blade.php')
            + $this->sources(app_path(), '.php');

        // Only strings used as a view name count: admin.dashboard is also a
        // route name, so matching bare 'admin.dashboard' everywhere would flag
        // every redirect after login.
        $reference = '/(?:view\(|@extends\(|@include(?:If|When|Unless)?\(|@component\(|@each\(|(?:view|markdown|html|text)\s*:)\s*["\']([a-zA-Z0-9_.\-\/]+)["\']/';

        foreach ($sources as $path => $source) {
            preg_match_all($reference, $source, $matches);

            foreach ($matches[1] as $name) {
                $name = str_replace('/', '.', trim($name, '/'));

                foreach (self::DEMO_VIEWS as $view) {
                    if ($name === $view || str_starts_with($name, $view.'.')) {
                        $offenders[] = "{$path} → {$name}";

                        break 2;
                    }
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "These files render a deleted template view (the blade tree is gone, so this is a 500):\n  ".implode("\n  ", $offenders)
        );
    }

    public function test_the_deleted_demo_trees_stay_deleted(): void
    {
        $paths = [
            'admin/apps',
            'admin/ui',
            'admin/tables',
            'admin/form',
            'admin/charts',
            'admin/icons',
            'admin/maps',
            'admin/plugins',
            'admin/pages',
            'admin/error',
            'admin/layouts',
            'admin/dashboard',
            'admin/include/horizontal.blade.php',
            'admin/include/partials/horizontal-nav.blade.php',
            'admin/widgets.blade.php',
            'admin/landing.blade.php',
            'admin/index.blade.php',
        ];

        foreach ($paths as $path) {
            $this->assertFalse(
                File::exists(resource_path('views/'.$path)),
                "resources/views/{$path} is back — those pages have no routes, so nothing should render them."
            );
        }
    }
}
