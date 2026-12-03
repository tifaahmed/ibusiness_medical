<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A named preset of the printed A4 card sheet (see App\Support\CardPrint). The ACTIVE layout stays the `card_sheet_layout` setting. */
class CardSheetTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'layout', 'created_by'];

    protected function casts(): array
    {
        return ['layout' => 'array'];
    }
}
