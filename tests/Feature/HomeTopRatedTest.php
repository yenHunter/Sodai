<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomeTopRatedTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_top_rated_section_is_ordered_by_rating(): void
    {
        $best = Product::factory()->create([
            'name' => 'Aster Mug',
            'average_rating' => 4.90,
            'review_count' => 3,
        ]);
        $wellReviewed = Product::factory()->create([
            'name' => 'Birch Board',
            'average_rating' => 4.50,
            'review_count' => 40,
            'created_at' => now()->subDays(3),
        ]);
        $fewReviews = Product::factory()->create([
            'name' => 'Cedar Tray',
            'average_rating' => 4.50,
            'review_count' => 8,
            'created_at' => now()->subDay(),
        ]);
        $unrated = Product::factory()->create([
            'name' => 'Unrated Vase',
            'average_rating' => 0,
            'review_count' => 0,
        ]);

        $section = $this->topRatedSection();

        $this->assertStringContainsString($best->name, $section);
        $this->assertStringContainsString($wellReviewed->name, $section);
        $this->assertStringContainsString($fewReviews->name, $section);

        $this->assertLessThan(
            strpos($section, $wellReviewed->name),
            strpos($section, $best->name),
            'The highest rated product comes first.'
        );
        $this->assertLessThan(
            strpos($section, $fewReviews->name),
            strpos($section, $wellReviewed->name),
            'Equal ratings break on the number of reviews.'
        );
        $this->assertStringNotContainsString($unrated->name, $section, 'A product without reviews has no rating to rank.');
    }

    public function test_the_top_rated_section_is_hidden_when_nothing_has_been_reviewed(): void
    {
        Product::factory()->create(['name' => 'Unrated Vase', 'review_count' => 0]);

        $this->get(route('visitor.index'))
            ->assertOk()
            ->assertDontSee('Top Rated Products');
    }

    private function topRatedSection(): string
    {
        $html = $this->get(route('visitor.index'))->assertOk()->getContent();

        $section = Str::between($html, '<!-- Top Rated Start -->', '<!-- Top Rated End -->');

        $this->assertNotSame('', trim($section), 'The Top Rated section did not render.');

        return $section;
    }
}
