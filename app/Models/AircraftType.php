<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $type
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AircraftTypeGroup> $groups
 */
#[\Illuminate\Database\Eloquent\Attributes\Fillable(['type'])]
class AircraftType extends Model
{
    /** @return BelongsToMany<AircraftTypeGroup, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(AircraftTypeGroup::class, 'aircraft_type_group_items');
    }
}
