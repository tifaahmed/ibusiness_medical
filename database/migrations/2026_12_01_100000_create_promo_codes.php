<?php

use App\Enums\User\UserRoleEnum;
use App\Models\Setting;
use App\Support\PromoCodes;
use App\Support\SiteSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Promo codes (2026-12-01). ADDS only: the codes, one row per use, an append-only log, three columns on `orders` and
 * `membership_subscriptions`, the main switch and the `manage promo codes` permission (super admin only).
 */
return new class extends Migration
{
    private const PERMISSION = 'manage promo codes';

    public function up(): void
    {
        if (! Schema::hasTable('promo_codes')) {
            Schema::create('promo_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('title', 190)->nullable();
                $table->text('note')->nullable();
                $table->string('batch', 40)->nullable()->index();
                $table->boolean('is_active')->default(true);
                $table->string('discount_type', 20); // percent | fixed | free_shipping
                $table->decimal('value', 10, 2)->default(0);
                $table->decimal('max_discount', 10, 2)->nullable();
                $table->decimal('min_amount', 10, 2)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('per_user_limit')->nullable();
                $table->json('contexts'); // products | physical_cards | membership | relative_fee
                $table->json('product_ids')->nullable();
                $table->json('store_ids')->nullable();
                $table->json('product_type_ids')->nullable();
                $table->json('membership_plans')->nullable(); // month | half | year
                $table->json('relative_plans')->nullable(); // month | year
                $table->json('member_kinds')->nullable(); // individual | company
                $table->json('channels')->nullable(); // mobile | website
                $table->json('allowed_phones')->nullable();
                $table->string('audience', 20)->default('all'); // all | signed_in | members
                $table->boolean('first_purchase_only')->default(false);
                $table->boolean('allow_with_points')->default(true);
                $table->boolean('allow_with_wallet')->default(true);
                $table->boolean('allow_with_referral')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('promo_redemptions')) {
            Schema::create('promo_redemptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('promo_code_id')->index();
                $table->string('code', 40);
                $table->string('context', 20)->index();
                $table->string('status', 12)->index(); // reserved | used | released
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('name', 190)->nullable();
                $table->string('phone', 32)->nullable()->index();
                $table->string('membership_number', 64)->nullable();
                $table->unsignedBigInteger('order_id')->nullable()->unique();
                $table->unsignedBigInteger('membership_subscription_id')->nullable()->unique();
                $table->decimal('subtotal', 10, 2)->default(0);
                $table->decimal('discount', 10, 2)->default(0);
                $table->decimal('shipping_discount', 10, 2)->default(0);
                $table->string('channel', 12)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('used_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('promo_logs')) {
            Schema::create('promo_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('promo_code_id')->nullable()->index();
                $table->string('code', 40)->nullable()->index();
                $table->string('action', 20)->index(); // checked | rejected | reserved | used | released | created | updated | toggled | deleted
                $table->string('reason', 40)->nullable();
                $table->string('context', 20)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('phone', 32)->nullable();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('channel', 12)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->json('details')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        foreach (['orders', 'membership_subscriptions'] as $name) {
            if (! Schema::hasColumn($name, 'promo_discount')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->unsignedBigInteger('promo_code_id')->nullable()->index();
                    $table->string('promo_code', 40)->nullable();
                    $table->decimal('promo_discount', 10, 2)->default(0);
                });
            }
        }

        if (SiteSettings::get(PromoCodes::ENABLED) === null) {
            SiteSettings::put(PromoCodes::ENABLED, true, Setting::TYPE_BOOLEAN);
            Setting::query()->where('slug', PromoCodes::ENABLED)->first()?->forceFill([
                'name' => ['en' => 'Promo codes (off = no code is accepted anywhere)', 'ar' => 'أكواد الخصم (لو مقفولة مفيش كود بيتقبل في أي مكان)'],
            ])->save();
        }

        $permissionId = DB::table('permissions')->where('name', self::PERMISSION)->where('guard_name', 'web')->value('id')
            ?? DB::table('permissions')->insertGetId(['name' => self::PERMISSION, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);

        $roleId = DB::table('roles')->where('name', UserRoleEnum::SUPER_ADMIN)->where('guard_name', 'web')->value('id');
        if ($roleId !== null) {
            DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Left in place: dropping these would lose usage history and what was discounted on real orders.
    }
};
