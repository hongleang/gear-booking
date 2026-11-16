<?php

namespace App\Models;

use App\Enums\InspectionCondition;
use App\Enums\InspectionType;
use Database\Factories\InspectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspection extends Model
{
    /** @use HasFactory<InspectionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['booking_item_id', 'type', 'condition', 'notes', 'performed_by', 'performed_at'];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'type' => InspectionType::class,
        'condition' => InspectionCondition::class,
        'performed_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<BookingItem, $this>
     */
    public function bookingItem(): BelongsTo
    {
        return $this->belongsTo(BookingItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * @return HasMany<InspectionPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(InspectionPhoto::class);
    }
}
