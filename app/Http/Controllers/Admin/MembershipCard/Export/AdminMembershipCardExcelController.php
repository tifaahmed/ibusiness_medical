<?php

namespace App\Http\Controllers\Admin\MembershipCard\Export;

use App\Http\Controllers\Admin\User\Membership\Export\AdminUserMembershipExportController;
use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\Membership;
use App\Models\MembershipCard;
use App\Models\User;
use App\Support\BatchNumbers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The batch's cards as the SAME Excel the members list exports (same builder, same look, same column choice, family sheet, split into files):
 * one row per card number of the batch. A number a member holds carries that member; a number nobody holds yet is a row with the number only.
 * Read-only.
 */
class AdminMembershipCardExcelController extends BaseController
{
    use ScopesByMembershipCardCreator;

    public function __invoke(Request $request, MembershipCard $card): StreamedResponse
    {
        $this->assertCanManageCard($card);
        $locale = Session::get('locale', config('app.locale'));
        App::setLocale(in_array($locale, ['en', 'ar'], true) ? $locale : config('app.locale'));

        $numbers = array_map('strval', BatchNumbers::numbersOf($card));
        $held = [];
        foreach (array_chunk($numbers, 1000) as $chunk) {
            Membership::query()->whereIn('membership_number', $chunk)->where('member_type', Membership::TYPE_PRIMARY)
                ->with(['user', 'company', 'partner', 'creator:id,name,email', 'memberPayments', 'latestActiveHistory', 'sales', 'governorate', 'city'])
                ->withCount('relatives as family_members_count')
                ->when($request->boolean('include_family'), fn ($q) => $q->with(['relatives' => fn ($fq) => $fq->with('user')->orderBy('created_at')]))
                ->get()->each(function ($m) use (&$held) {
                    $held[(string) $m->membership_number] = $m;
                });
        }

        $users = collect();
        foreach ($numbers as $number) {
            $m = $held[$number] ?? null;
            if ($m && $m->user) {
                $user = $m->user;
                $user->setRelation('memberships', collect([$m]));
            } else {
                // Nobody holds this number yet: an empty row carrying only the number (and the batch's partner).
                $user = new User(['name' => '']);
                $placeholder = new Membership(['membership_number' => $number, 'partner_id' => $card->partner_id]);
                $placeholder->setRelation('relatives', collect());
                $user->setRelation('memberships', collect([$placeholder]));
            }
            $users->push($user);
        }

        $filters = [
            'search' => '', 'email' => '', 'phone' => '', 'membership_number' => '', 'is_active' => null, 'is_paid' => null,
            'partner_id' => $card->partner_id ? (int) $card->partner_id : null, 'creator_id' => null, 'sale_id' => null, 'company_id' => null,
            'created_from' => null, 'created_to' => null, 'registration_date_from' => null, 'registration_date_to' => null,
            'expiration_date_from' => null, 'expiration_date_to' => null, 'is_from_card_patch' => null,
            'last_activation_changer' => '', 'last_activation_from' => null, 'last_activation_to' => null,
        ];
        $allowed = array_flip(['index', 'name', 'email', 'phone', 'membership_number', 'national_id', 'status', 'visibility', 'job_title', 'company', 'partner', 'sales', 'governorate', 'city', 'registration_date', 'created_at', 'updated_at', 'family_members', 'last_active_history', 'creator']);
        $columns = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('columns', ''))), fn ($c) => isset($allowed[$c])));
        $chunk = (int) $request->input('chunk_size', 0);

        return app(AdminUserMembershipExportController::class)->respond($users, $filters, $request->boolean('include_family'), $columns, $chunk >= 1 && $chunk <= 10000 ? $chunk : 0);
    }
}
