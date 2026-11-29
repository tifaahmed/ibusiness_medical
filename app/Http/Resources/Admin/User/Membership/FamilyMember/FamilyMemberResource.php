<?php

namespace App\Http\Resources\Admin\User\Membership\FamilyMember;

use App\Enums\FamilyMember\ApprovalStatusEnum;
use App\Enums\FamilyMember\RelationshipEnum;
use App\Models\MemberPayment;
use App\Models\OrderProduct;
use App\Support\RelativeFee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A relative, drawn from its `memberships` row (type `relative`) and its user.
 * The JSON keys are the ones the old family table served, so admin pages and
 * clients keep reading the same shape; `id` is now the relative's membership id.
 */
class FamilyMemberResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $relationship = RelationshipEnum::tryFrom((string) $this->relationship);
        $dob = $this->user?->date_of_birth;

        return [
            'id' => $this->id,
            'membership_id' => $this->parent_membership_id,
            'membership_number' => $this->membership_number,
            // The relative's own member page and edit form are reached by their user's slug.
            'user_slug' => $this->user?->slug,
            // What the card is today (pending/trial/active/expired/inactive…), decided by the model.
            'state' => $this->state(),
            'expiration_date' => $this->expiration_date?->format('Y-m-d'),
            'fee_type' => $this->relative_fee_type,
            'fee_plan' => $this->relative_fee_plan,
            'monthly_price' => $this->relative_monthly_price !== null ? (float) $this->relative_monthly_price : null,
            'year_price' => $this->relative_year_price !== null ? (float) $this->relative_year_price : null,
            // What they are charged today (their own price, else the settings'); empty for a free one.
            'plans' => RelativeFee::plansFor($this->resource),
            'payments' => MemberPayment::query()->where('membership_id', $this->id)->latest('id')->get()->map(fn (MemberPayment $p) => [
                'id' => $p->id,
                'amount' => (float) $p->amount,
                'months' => $p->months_paid,
                'from_date' => $p->from_date?->format('Y-m-d'),
                'to_date' => $p->to_date?->format('Y-m-d'),
                'notes' => $p->notes,
            ])->all(),
            // The app's relative-fee orders that name this relative.
            'orders' => OrderProduct::query()->with('order')->where('slug', 'like', 'relative-fee-'.$this->id.'-%')->latest('id')->get()
                ->filter(fn (OrderProduct $line) => $line->order !== null)
                ->map(fn (OrderProduct $line) => [
                    'code' => $line->order->order_code,
                    'amount' => (float) $line->line_total,
                    'plan' => str_ends_with((string) $line->slug, '-month') ? 'month' : 'year',
                    'status' => $line->order->payment_status?->value,
                    'date' => $line->order->created_at?->format('Y-m-d'),
                ])->values()->all(),
            'name' => $this->user?->name,
            'relationship' => $this->relationship,
            'relationship_label' => $relationship?->label() ?? $this->relationship,
            'date_of_birth' => $dob?->format('Y-m-d'),
            'date_of_birth_formatted' => $dob?->format('Y-m-d'),
            'phone' => $this->user?->phone,
            'email' => $this->user?->email,
            'photo_url' => get_image_url($this->resource, 'photo', '/images/defaults/avatar.png'),
            'has_photo' => $this->resource->hasMedia('photo'),
            'is_active' => $this->is_active ?? true,
            'national_id' => $this->national_id,
            'approval_status' => $this->approval_status ?: ApprovalStatusEnum::APPROVED->value,
            'added_by' => $this->added_by,
            'rejection_reason' => $this->rejection_reason,
            'has_id_front' => $this->resource->hasMedia('national_id_front'),
            'has_id_back' => $this->resource->hasMedia('national_id_back'),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
