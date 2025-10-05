<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackedDomain extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'client_keyword_id',
        'domain',
        'is_primary',
        'is_active',
    ];
    
    protected $casts = [
        'is_primary' => 'boolean',
        'is_active' => 'boolean',
    ];
    
    /**
     * Relationship: Gehört zu einem ClientKeyword
     */
    public function clientKeyword(): BelongsTo
    {
        return $this->belongsTo(ClientKeyword::class);
    }
}
