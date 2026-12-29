<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_desktop_homepage_renders_the_homepage_sections(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Everything you')
            ->assertSee('Discover products across all your favorite categories')
            ->assertSee('Flash deals')
            ->assertSee('Trending Products')
            ->assertSee('New Arrivals')
            ->assertSee('Featured Products')
            ->assertSee('Top Vendors')
            ->assertSee('Why Shop With Us');
    }
}
