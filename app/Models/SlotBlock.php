<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlotBlock extends Model
{
    protected $fillable = ['availability_day_id', 'time_slot_id'];

    public function day(): BelongsTo
    {
        return $this->belongsTo(AvailabilityDay::class, 'availability_day_id');
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }
}
