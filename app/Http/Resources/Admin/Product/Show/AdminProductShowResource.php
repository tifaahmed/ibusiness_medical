<?php

namespace App\Http\Resources\Admin\Product\Show;

use App\Http\Resources\Admin\Concerns\ResolvesTranslations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminProductShowResource extends JsonResource
{
    use ResolvesTranslations;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->translationMap('name'),
            'short_subject' => $this->translationMap('short_subject'),
            'description' => $this->translationMap('description'),
            'slug' => $this->slug,
            'old_price' => $this->old_price,
            'new_price' => $this->new_price,
            'cost_price' => $this->cost_price,
            'profit_price' => $this->profit_price,
            'is_visible' => (bool) $this->is_visible,
            'is_accessible' => (bool) $this->is_accessible,
            'is_purchasable' => (bool) $this->is_purchasable,
            'wallet_payable' => (bool) $this->wallet_payable,
            'points_payable' => (bool) $this->points_payable,
            'points_max' => $this->points_max,
            'admin_note' => $this->admin_note,
            'banner_config' => $this->banner_config,
            'show_on_icafe' => (bool) $this->show_on_icafe,
            'points_cap' => $this->pointsCap(),
            'meta_title' => $this->translationMap('meta_title'),
            'meta_description' => $this->translationMap('meta_description'),
            'meta_keywords' => $this->translationMap('meta_keywords'),
            'canonical_url' => $this->canonical_url,
            'og_image' => $this->getFirstMediaUrl('og_image'),
            'store' => $this->whenLoaded('store', fn () => $this->store ? [
                'id' => $this->store->id,
                'title' => $this->store->title,
                'slug' => $this->store->slug,
            ] : null),
            'large_image' => $this->getFirstMediaUrl('large_image'),
            'small_image' => $this->getFirstMediaUrl('small_image'),
            'gallery' => $this->gallery,
            'product_type' => $this->whenLoaded('productType', fn () => [
                'id' => $this->productType->id,
                'name' => $this->productType->name,
                'slug' => $this->productType->slug,
            ]),
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'email' => $this->creator->email,
            ]),
            'tags' => $this->whenLoaded('tags', function () {
                return $this->tags->map(fn ($tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'icon' => $tag->icon,
                    'color' => $tag->color,
                ]);
            }),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
