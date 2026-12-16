<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_exposes_local_stories_and_installable_app_metadata(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Stories from your neighborhood')
            ->assertSee('Mont-Ngafula')
            ->assertSee('Pompage · Ngaliema')
            ->assertSee('manifest.webmanifest')
            ->assertSee('rel="manifest"', false);

        $manifest = json_decode(
            file_get_contents(public_path('manifest.webmanifest')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $this->assertSame('/', $manifest['start_url']);
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/somba-market.svg'));
    }
}
