<?php

namespace App\Http\Controllers\Admin\CardGenerator;

use App\Http\Controllers\Concerns\ProvidesCardTemplates;
use App\Http\Controllers\Controller as BaseController;
use App\Models\Partner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminCardGeneratorController extends BaseController
{
    use ProvidesCardTemplates;

    public function __invoke(Request $request): Response
    {
        $partners = Partner::orderBy('title')
            ->get()
            ->map(fn (Partner $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'image' => $p->image ?: null,
                'card_x' => $p->card_x,
                'card_y' => $p->card_y,
                'card_scale' => $p->card_scale,
            ])
            ->values();

        // The design this card was saved with (a card changed in the generator keeps its own layout and typed values), so opening the
        // generator for the same card shows it again instead of starting from the template.
        $saved = null;
        $number = trim((string) ($request->input('policy') ?: $request->input('slug')));
        if ($number !== '') {
            $membership = \App\Models\Membership::withTrashed()->where('membership_number', $number)->orWhere('slug', $number)->first();
            $cl = $membership ? \App\Models\CardLayout::where('membership_id', $membership->id)->where('mode', 'full')->first() : null;
            if ($cl && is_array($cl->layout) && $cl->layout) {
                $saved = ['partner_id' => $cl->partner_id, 'card_template_id' => $cl->card_template_id, 'layout' => $cl->layout, 'field_values' => is_array($cl->field_values) ? $cl->field_values : []];
            }
        }

        return Inertia::render('Admin/CardGenerator/Index', [
            'saved' => $saved,
            'partners' => $partners,
            // Selecting a partner switches the page to the `with_partner`
            // design and clearing it switches to `no_partner`, so the artwork
            // and slots come from /admin/card-templates.
            'templates' => $this->cardTemplatesByStatus(),
            'initial' => [
                'name' => $request->input('name', ''),
                'policy' => $request->input('policy', ''),
                'member' => $request->input('member', ''),
                'member_ar' => $request->input('member_ar', ''),
                'member_en' => $request->input('member_en', ''),
                'status' => $request->input('status', ''),
                'status_ar' => $request->input('status_ar', ''),
                'status_en' => $request->input('status_en', ''),
                'valid' => $request->input('valid', ''),
                'url' => $request->input('url', ''),
                // The member's slug, so the page can tag the QR address with
                // `?slug=` even when the link was made before it carried one.
                'slug' => $request->input('slug', ''),
                'avatar' => $request->input('avatar', ''),
                'partner' => $request->input('partner', ''),
            ],
        ]);
    }
}
