<?php

namespace Tests\Feature;

use App\Models\Category;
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
     * No live view may ship an anchor that goes nowhere. A dropdown, modal or tab
     * toggle is a control rather than navigation, so it is allowed to point at
     * "#" or javascript:; everything else has to name a real destination.
     */
    public function test_no_live_blade_ships_a_placeholder_link(): void
    {
        $offenders = [];

        foreach ($this->bladeFiles() as $relative => $path) {
            foreach ($this->anchors(file_get_contents($path)) as $anchor) {
                if ($this->isPlaceholder($anchor) && ! $this->isToggle($anchor)) {
                    $offenders[] = "{$relative} line {$anchor['line']}: {$anchor['tag']}";
                }
            }
        }

        $this->assertSame([], $offenders, "Placeholder hrefs found:\n".implode("\n", $offenders));
    }

    /**
     * The theme's demo navigation linked at static .html files that were never
     * part of this application. A link to one is a 404 that looks like a page.
     */
    public function test_no_live_blade_links_to_a_static_html_page(): void
    {
        $offenders = [];

        foreach ($this->bladeFiles() as $relative => $path) {
            foreach ($this->anchors(file_get_contents($path)) as $anchor) {
                if (preg_match('/\.html?([?#]|$)/i', $anchor['href']) === 1) {
                    $offenders[] = "{$relative} line {$anchor['line']}: {$anchor['href']}";
                }
            }
        }

        $this->assertSame([], $offenders, "Links to static .html pages found:\n".implode("\n", $offenders));
    }

    /**
     * The header mega menu and the mobile menu are built from the catalog, so a
     * category that exists in the admin is reachable from every storefront page.
     */
    public function test_the_storefront_navigation_links_to_real_categories(): void
    {
        $parent = Category::factory()->create([
            'name' => 'Stoneware',
            'slug' => 'stoneware',
            'parent_id' => null,
            'is_active' => true,
        ]);
        $child = Category::factory()->create([
            'name' => 'Mugs',
            'slug' => 'mugs',
            'parent_id' => $parent->id,
            'is_active' => true,
        ]);

        $this->get(route('visitor.index'))
            ->assertOk()
            ->assertSee(route('visitor.products.category', $parent->slug), false)
            ->assertSee(route('visitor.products.category', $child->slug), false);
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
     * @return list<array{href: string, line: int, tag: string}>
     */
    private function anchors(string $html): array
    {
        preg_match_all('/<a\b[^>]*>/s', $html, $matches, PREG_OFFSET_CAPTURE);

        $anchors = [];

        foreach ($matches[0] as [$tag, $offset]) {
            if (! preg_match('/href\s*=\s*["\']([^"\']*)["\']/i', $tag, $href)) {
                continue;
            }

            $anchors[] = [
                'href' => $href[1],
                'line' => substr_count(substr($html, 0, $offset), "\n") + 1,
                'tag' => preg_replace('/\s+/', ' ', $tag),
            ];
        }

        return $anchors;
    }

    /**
     * @param  array{href: string, line: int, tag: string}  $anchor
     */
    private function isPlaceholder(array $anchor): bool
    {
        $value = trim($anchor['href']);

        return $value === ''
            || $value === '#'
            || $value === '#!'
            || str_starts_with($value, 'javascript:');
    }

    /**
     * @param  array{href: string, line: int, tag: string}  $anchor
     */
    private function isToggle(array $anchor): bool
    {
        return (bool) preg_match('/data-bs-toggle|data-toggle|role\s*=\s*["\']tab["\']/i', $anchor['tag']);
    }
}
