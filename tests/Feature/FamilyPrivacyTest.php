<?php

namespace Tests\Feature;

use App\Actions\Membership\CreateRelative;
use App\Models\Membership;
use App\Models\User;
use App\Services\Loyalty\QuizLeaderboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** What one person on a family card sees of the others. */
class FamilyPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function family(): array
    {
        $owner = User::factory()->create(['phone' => '01011111111']);
        $card = Membership::factory()->active()->create(['user_id' => $owner->id]);
        $add = fn (string $name, string $phone) => app(CreateRelative::class)->handle($card, ['name' => $name, 'relationship' => 'son', 'phone' => $phone, 'national_id' => '2990101123456'.substr($phone, -1), 'is_active' => true]);

        return [$card, $add('Ali Adel', '01022222222'), $add('Omar Adel', '01033333333')];
    }

    /** @test */
    public function a_relative_sees_the_owner_and_masked_others(): void
    {
        [$card, $ali] = $this->family();
        Sanctum::actingAs($ali->user);

        $people = collect($this->getJson('/api/v1/family/overview')->assertOk()->json('data.current'))->keyBy('name');
        $owner = $people->firstWhere('is_primary', true);
        $omar = $people->first(fn ($p) => str_starts_with((string) $p['name'], 'Omar'));

        $this->assertSame('01011111111', $owner['phone']);
        $this->assertSame('010••••••33', $omar['phone']);
        $this->assertNull($omar['national_id']);

        $lookup = $this->getJson('/api/v1/memberships/'.$card->membership_number)->assertOk()->json('membership.family_members');
        $this->assertStringNotContainsString('01033333333', json_encode($lookup));
        $this->assertStringNotContainsString('2990101123456', json_encode($lookup));
    }

    /** @test */
    public function a_waiting_relative_sees_themselves_and_the_owners_name(): void
    {
        [, $ali] = $this->family();
        $ali->forceFill(['approval_status' => 'pending'])->saveQuietly();
        Sanctum::actingAs($ali->user);

        $people = $this->getJson('/api/v1/family/overview')->assertOk()->json('data.current');

        $this->assertCount(2, $people);
        $this->assertNull(collect($people)->firstWhere('is_primary', true)['phone']);
    }

    /** @test */
    public function public_names_are_masked_even_when_one_word(): void
    {
        $this->assertSame('م••••', QuizLeaderboard::display('محمد'));
        $this->assertSame('M••••', QuizLeaderboard::display('Mona Adel'));
    }
}
