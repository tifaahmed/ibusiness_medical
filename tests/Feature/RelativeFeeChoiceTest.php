<?php

namespace Tests\Feature;

use App\Actions\Membership\CreateRelative;
use App\Actions\Membership\RecordRelativePayment;
use App\Actions\Membership\UpdateRelative;
use App\Enums\Order\PaymentStatusEnum;
use App\Models\MemberPayment;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Staff choose per relative: free or paid, with their own prices and number. A relative holds no relatives (2026-11-29). */
class RelativeFeeChoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSettings::put('payment_cod_enabled', true, Setting::TYPE_BOOLEAN);
        SiteSettings::forget();
    }

    private function member(): array
    {
        $user = User::factory()->create(['name' => 'Ahmed Ali Hassan', 'gender' => 'male', 'phone' => '01062587475']);
        $card = Membership::factory()->create([
            'user_id' => $user->id, 'is_active' => true, 'is_visible' => true, 'plan' => Membership::PLAN_FULL,
            'member_kind' => Membership::KIND_INDIVIDUAL, 'expiration_date' => now()->addMonths(6),
        ]);

        return [$user, $card];
    }

    private function child(Membership $card, array $extra = [], string $name = 'Omar'): Membership
    {
        return app(CreateRelative::class)->handle($card, ['name' => $name, 'relationship' => 'son'] + $extra, Membership::ADDED_BY_ADMIN);
    }

    /** @test */
    public function a_free_relative_follows_the_card_and_is_never_asked_for_money(): void
    {
        [$user, $card] = $this->member();
        $free = $this->child($card, ['fee_type' => 'free']);

        $this->assertNull($free->fresh()->expiration_date);
        $this->assertTrue($free->fresh()->isCurrent());

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/mobile/relative-fees')->assertJsonPath('data.waiting', []);

        Sanctum::actingAs($free->user);
        $this->getJson('/api/v1/mobile/relative-fees')->assertJsonPath('data.can_pay', false)->assertJsonPath('data.reason', 'free_relative');

        $card->forceFill(['expiration_date' => now()->subDay()])->save();
        $this->assertSame(Membership::STATE_EXPIRED, $free->fresh()->state());
        $this->getJson('/api/v1/mobile/relative-fees')->assertJsonPath('data.reason', 'parent_not_paid');
    }

    /** @test */
    public function a_paid_relative_is_off_until_paid_and_is_charged_their_own_price(): void
    {
        [$user, $card] = $this->member();
        $own = $this->child($card, ['fee_type' => 'paid', 'monthly_price' => 9, 'year_price' => 90]);
        $default = $this->child($card, ['fee_type' => 'paid'], 'Ali');

        $this->assertSame(Membership::STATE_INACTIVE, $own->fresh()->state());
        $this->assertFalse($own->fresh()->isCurrent());

        Sanctum::actingAs($user);
        $code = $this->postJson('/api/v1/mobile/relative-fees/orders', ['relative_ids' => [$own->id, $default->id], 'payment_type' => 'cod', 'plan' => 'year'])
            ->assertCreated()->assertJsonPath('order.total_amount', 150)->json('order.order_code');
        Order::query()->where('order_code', $code)->firstOrFail()->update(['payment_status' => PaymentStatusEnum::ACCEPTED]);

        $this->assertTrue($own->fresh()->isCurrent());
        $this->assertTrue($default->fresh()->isCurrent());

        $card->forceFill(['expiration_date' => now()->subDay()])->save();
        $this->assertFalse($own->fresh()->isCurrent(), 'a paid relative ends with the primary card');
    }

    /** @test */
    public function staff_record_a_payment_once_and_it_moves_the_relatives_own_date(): void
    {
        [, $card] = $this->member();
        $relative = $this->child($card, ['fee_type' => 'paid']);

        app(RecordRelativePayment::class)->handle($relative, 'month', 5, null, null);

        $this->assertTrue($relative->fresh()->isCurrent());
        $this->assertTrue($relative->fresh()->expiration_date->between(now()->addMonth()->subDay(), now()->addMonth()->addDay()));
        $this->assertSame(1, MemberPayment::query()->where('membership_id', $relative->id)->count());

        $this->expectException(ValidationException::class);
        app(RecordRelativePayment::class)->handle($relative, 'month', 5, null, null);
    }

    /** @test */
    public function staff_change_the_number_but_never_to_one_that_is_taken(): void
    {
        [, $card] = $this->member();
        $relative = $this->child($card);

        $changed = app(UpdateRelative::class)->handle($relative, ['membership_number' => '777123'], true);
        $this->assertSame('777123', $changed->membership_number);
        $this->assertSame('777123', $changed->slug);

        $this->expectException(ValidationException::class);
        app(UpdateRelative::class)->handle($changed, ['membership_number' => $card->membership_number], true);
    }

    /** @test */
    public function only_a_primary_card_holds_relatives(): void
    {
        [, $card] = $this->member();
        $relative = $this->child($card);

        Sanctum::actingAs($relative->user);
        $this->getJson('/api/v1/family')->assertOk()->assertJsonPath('data.is_relative', true)->assertJsonPath('data.can_add_children', false);
        $this->postJson('/api/v1/family/members', ['name' => 'Mona Omar Ali', 'relationship' => 'wife', 'national_id' => '29001010101011'])
            ->assertForbidden()->assertJsonPath('reason', 'relative_cannot_add');

        try {
            $this->child($relative, [], 'Sami');
            $this->fail('A relative took a relative.');
        } catch (ValidationException) {
        }

        // A primary that holds relatives can never be turned into a relative.
        $other = Membership::factory()->create(['user_id' => User::factory()->create()->id, 'plan' => Membership::PLAN_FULL]);
        $this->expectException(ValidationException::class);
        $card->forceFill(['member_type' => Membership::TYPE_RELATIVE, 'parent_membership_id' => $other->id, 'relationship' => 'son'])->save();
    }
}
