<?php

namespace Tests\Feature;

use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_and_receive_rich_site_settings(): void
    {
        $this->seed(SiteSettingSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Home')
                ->where('siteSettings.running_text_enabled', true)
                ->has('siteSettings.tiktok_videos_json')
                ->has('siteSettings.google_reviews_json')
            );

        $this->get('/portofolio')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Portfolio')
                ->has('siteSettings.tiktok_videos_json')
            );

        $this->get('/kontak')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Contact')
                ->has('siteSettings.google_maps_embed_url')
                ->has('siteSettings.tiktok_url')
            );
    }
}