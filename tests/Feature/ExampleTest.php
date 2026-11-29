<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_the_welcome_page_displays_the_demo_catalog(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Somba Market')
            ->assertSee('Panier de produits frais')
            ->assertSee('Catalogue de démonstration');
    }
}
