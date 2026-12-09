<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One printed A4 sheet of a card batch in one print mode. Active while `undone_at` is null. */
class MembershipCardPrintMark extends Model
{
    public const MODES = ['both', 'fronts', 'flipped', 'mirror'];

    protected $fillable = ['membership_card_id', 'run_id', 'mode', 'sheet_no', 'from_number', 'to_number', 'printed_by', 'printed_at', 'undone_by', 'undone_at'];

    protected function casts(): array
    {
        return ['printed_at' => 'datetime', 'undone_at' => 'datetime'];
    }

    public function printer()
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    public function scopeActive($q)
    {
        return $q->whereNull('undone_at');
    }
}
