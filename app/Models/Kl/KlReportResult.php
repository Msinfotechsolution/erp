<?php

namespace App\Models\Kl;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KlReportResult extends Model
{
    protected $fillable = ['report_id','parameter_id','result','specification','custom_values','display_order','enabled'];

    protected $casts = ['enabled'=>'boolean', 'custom_values'=>'array'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(KlReport::class, 'report_id');
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(KlParameter::class, 'parameter_id')->withTrashed();
    }
}
