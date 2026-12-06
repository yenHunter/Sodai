<?php

namespace Tests\Feature;

use FilesystemIterator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class PlaceholderLinkTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    /**
     * Storefront theme chrome that still uses anchors as JavaScript controls
     * (`toggle-wishlist`, the colour swatches) and the template's demo category
     * navigation, which is waiting on the real category mega-menu in the
     * roadmap. These are the only views allowed to ship a placeholder href; the
     * count is asserted below so the list cannot grow without a deliberate edit.
     */
    private const KNOWN_THEME_DEBT = [
        'visitor/include/header.blade.php',
        'visitor/partials/product-card.blade.php',
        'visitor/pages/product-details.blade.php',
    ];

    public function test_no_live_blade_ships_a_placeholder_link(): void
    {
        $offenders = [];

        foreach ($this->bladeFiles() as $relative => $path) {
            if (in_array($relative, self::KNOWN_THEME_DEBT, true)) {
                continue;
            }

            foreach ($this->placeholderLinks(file_get_contents($path)) as $link) {
                $offenders[] = "{$relative} {$link}";
            }
        }

        $this->assertSame([], $offenders, "Placeholder hrefs found:\n".implode("\n", $offenders));
    }

    public function test_the_known_theme_debt_list_is_accurate(): void
    {
        $this->assertCount(3, self::KNOWN_THEME_DEBT);

        foreach (self::KNOWN_THEME_DEBT as $relative) {
            $this->assertFileExists(resource_path('views/'.$relative));
        }
    }

    public function test_the_admin_user_menu_links_to_real_pages(): void
    {
        $admin = $this->createAdminWithPermissions(['admin.view']);

        $this->actingAsAdmin($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.users.profile.show'), false)
            ->assertSee(route('admin.logout'), false)
            ->assertDontSee('href="#!"', false);
    }

    /**
     * @return array<string, string> relative path => absolute path
     */
    private function bladeFiles(): array
    {
        $root = resource_path('views');
        $files = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            $files[$relative] = $file->getPathname();
        }

        ksort($files);

        return $files;
    }

    /**
     * @return list<string>
     */
    private function placeholderLinks(string $html): array
    {
        preg_match_all('/<a\b[^>]*>/s', $html, $matches, PREG_OFFSET_CAPTURE);

        $links = [];

        foreach ($matches[0] as [$tag, $offset]) {
            if (! preg_match('/href\s*=\s*["\']([^"\']*)["\']/i', $tag, $href)) {
                continue;
            }

            $value = trim($href[1]);
            $isPlaceholder = $value === ''
                || $value === '#'
                || $value === '#!'
                || str_starts_with($value, 'javascript:');

            // A toggle anchor opens a menu, modal or tab: it is a control, not navigation.
            $isControl = (bool) preg_match('/data-bs-toggle|data-toggle|role\s*=\s*["\']tab["\']/i', $tag);

            if ($isPlaceholder && ! $isControl) {
                $line = substr_count(substr($html, 0, $offset), "\n") + 1;
                $links[] = 'line '.$line.': '.preg_replace('/\s+/', ' ', $tag);
            }
        }

        return $links;
    }
}
