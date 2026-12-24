<?php

namespace Tests\Feature\Storefront;

use Tests\TestCase;

class HomepageTest extends TestCase
{
    public function test_desktop_homepage_renders_the_homepage_sections(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Everything you')
            ->assertSee('Discover products across all your favorite categories')
            ->assertSee('Flash deals')
            ->assertSee('Best Sellers')
            ->assertSee('New Arrivals')
            ->assertSee('Featured Products')
            ->assertSee('Top Vendors')
            ->assertSee('Why Shop With Us');
    }
}
