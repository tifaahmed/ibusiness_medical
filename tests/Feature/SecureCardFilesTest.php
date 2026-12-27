<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecureCardFilesTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function old_card_pictures_get_random_names_and_can_be_put_back(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $card = Membership::query()->forceCreate([
            'user_id' => User::factory()->create()->id, 'membership_number' => '123456', 'slug' => 'aa1111',
            'registration_date' => now(), 'plan' => Membership::PLAN_FULL, 'is_active' => true, 'is_visible' => true,
        ]);
        $old = 'cards/card-'.$card->id.'-1786355373.png';
        Storage::disk('public')->put($old, 'picture');
        Storage::disk('public')->put('cards/card-99-1786355373.png', 'orphan');
        Storage::disk('public')->put('cards/backs/template-1-abc.png', 'shared');
        DB::table('membership_cards')->insert(['membership_id' => $card->id, 'mode' => 'full', 'generated_image_path' => $old]);

        $this->artisan('cards:secure-files')->assertSuccessful();
        Storage::disk('public')->assertExists($old);

        $this->artisan('cards:secure-files --apply')->assertSuccessful();
        $new = DB::table('membership_cards')->value('generated_image_path');
        $this->assertMatchesRegularExpression('#^cards/card-\d+-[A-Za-z0-9]{32}\.png$#', $new);
        Storage::disk('public')->assertExists($new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertMissing('cards/card-99-1786355373.png');
        Storage::disk('public')->assertExists('cards/backs/template-1-abc.png');

        $manifest = collect(Storage::disk('local')->allFiles('cards-retired'))->first(fn ($p) => str_ends_with($p, 'manifest.json'));
        $this->artisan('cards:secure-files', ['--restore' => $manifest])->assertSuccessful();
        Storage::disk('public')->assertExists($old);
        $this->assertSame($old, DB::table('membership_cards')->value('generated_image_path'));
    }
}
