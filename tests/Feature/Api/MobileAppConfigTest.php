<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

/**
 * The endpoint the mobile app reads to decide whether the installed build
 * must be updated before it can be used.
 */
class MobileAppConfigTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_it_returns_the_minimum_version_and_store_url(): void
    {
        config([
            'mobile_app.min_version_code' => 4,
            'mobile_app.store_url' => 'https://play.google.com/store/apps/details?id=com.deilar.card',
            'mobile_app.ios_min_build' => 2,
            'mobile_app.ios_store_url' => 'https://apps.apple.com/app/id123',
        ]);

        $this->getJson('/api/v1/mobile/app-config')
            ->assertOk()
            ->assertExactJson([
                'min_version_code' => 4,
                'store_url' => 'https://play.google.com/store/apps/details?id=com.deilar.card',
                'ios_min_build' => 2,
                'ios_store_url' => 'https://apps.apple.com/app/id123',
                'floating_icons' => ['refer_provider' => false, 'whatsapp' => true],
            ]);
    }

    public function test_it_is_never_cached(): void
    {
        $this->getJson('/api/v1/mobile/app-config')
            ->assertOk()
            ->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');
    }

    /** @test */
    public function it_says_which_floating_icons_to_draw(): void
    {
        $this->getJson('/api/v1/mobile/app-config')->assertOk()->assertJsonPath('floating_icons', ['refer_provider' => false, 'whatsapp' => true]);

        \App\Support\SiteSettings::put(\App\Support\AppIcons::REFER_PROVIDER, true, \App\Models\Setting::TYPE_BOOLEAN);
        \App\Support\SiteSettings::put(\App\Support\AppIcons::WHATSAPP, false, \App\Models\Setting::TYPE_BOOLEAN);
        \App\Support\SiteSettings::forget();

        $this->getJson('/api/v1/mobile/app-config')->assertJsonPath('floating_icons', ['refer_provider' => true, 'whatsapp' => false]);
    }
}
