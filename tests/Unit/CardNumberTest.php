<?php

namespace Tests\Unit;

use App\Http\Middleware\NormalizeCardNumberInput;
use App\Models\MemberExtraCard;
use App\Models\Membership;
use App\Support\CardNumber;
use Illuminate\Http\Request;
use Tests\TestCase;

/** No database: cleaning, the request middleware and the model mutators. */
class CardNumberTest extends TestCase
{
    public function test_keeps_digits_only(): void
    {
        foreach (['13-356' => '13356', '13 356' => '13356', '+13356' => '13356', '١٣-٣٥٦' => '13356', "\u{200F}13356" => '13356',
            'REG-ABC123' => 'REG-ABC123', '123456~del7' => '123456~del7', 'Ahmed1' => 'Ahmed1', '-' => '-'] as $typed => $stored) {
            $this->assertSame($stored, CardNumber::clean((string) $typed));
        }
    }

    public function test_cleans_what_a_client_sends(): void
    {
        $request = Request::create('/x', 'POST', ['card_number' => '13-356', 'items' => [['membership_number' => '1-2']], 'name' => 'a-b', 'phone' => '+201000000000']);

        (new NormalizeCardNumberInput)->handle($request, fn () => response('ok'));

        $this->assertSame('13356', $request->input('card_number'));
        $this->assertSame('12', $request->input('items.0.membership_number'));
        $this->assertSame('a-b', $request->input('name'));
        $this->assertSame('+201000000000', $request->input('phone'));
    }

    public function test_search_folds_only_the_printed_shape(): void
    {
        foreach (['13-356' => '13356', '123 456' => '123456', '2026-12-01' => '2026-12-01', 'Ali 123' => 'Ali 123', '+201000000000' => '+201000000000'] as $typed => $expected) {
            $request = Request::create('/x', 'GET', ['search' => $typed]);
            (new NormalizeCardNumberInput)->handle($request, fn () => response('ok'));
            $this->assertSame($expected, $request->input('search'));
        }
    }

    public function test_models_store_digits(): void
    {
        $this->assertSame('13356', (new Membership(['membership_number' => '13-356']))->membership_number);
        $this->assertSame('13356', (new MemberExtraCard(['card_number' => '13 356']))->card_number);
        $this->assertNull((new MemberExtraCard(['card_number' => null]))->card_number);
    }
}
