<?php

namespace Tests\Feature;

use App\Enums\User\UserPermissionEnum;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Only an authorized provider records a usage on a card. */
class UsageProviderOnlyTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function strangers_and_members_are_refused(): void
    {
        $card = Membership::factory()->active()->create();
        $api = '/api/v1/memberships/'.$card->membership_number.'/usage';

        $this->getJson($api.'/options')->assertUnauthorized();
        $this->postJson($api, [])->assertUnauthorized();
        $this->post('/membership/'.$card->slug.'/usage', [])->assertRedirect(route('login'));

        Sanctum::actingAs($card->user);
        $this->postJson($api, [])->assertForbidden();
    }

    /** @test */
    public function a_provider_is_let_through(): void
    {
        $card = Membership::factory()->active()->create();
        $provider = User::factory()->create();
        $provider->givePermissionTo(Permission::findOrCreate(UserPermissionEnum::MANAGE_OWN_MEMBERSHIP_USAGES, 'web'));
        Sanctum::actingAs($provider);

        $this->getJson('/api/v1/memberships/'.$card->membership_number.'/usage/options')->assertOk();
        $this->postJson('/api/v1/memberships/'.$card->membership_number.'/usage', [])->assertUnprocessable();
    }
}
