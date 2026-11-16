<?php

namespace App\Models;

use Database\Factories\InspectionPhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionPhoto extends Model
{
    /** @use HasFactory<InspectionPhotoFactory> */
    use HasFactory;

    /**
     * Photos live on this private disk and are only served through signed, authenticated URLs.
     */
    public const DISK = 'local';

    /**
     * @var list<string>
     */
    protected $fillable = ['inspection_id', 'path'];

    /**
     * @return BelongsTo<Inspection, $this>
     */
    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }
}
