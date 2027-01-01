<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\AircraftType> $types
 */
#[\Illuminate\Database\Eloquent\Attributes\Fillable(['name'])]
class AircraftTypeGroup extends Model
{
    /** @return BelongsToMany<AircraftType, $this> */
    public function types(): BelongsToMany
    {
        return $this->belongsToMany(AircraftType::class, 'aircraft_type_group_items');
    }
}
