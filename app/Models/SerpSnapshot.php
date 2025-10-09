<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;  
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SerpSnapshot extends Model
{
    // KEIN SoftDeletes! Historische Daten werden archiviert, nicht gelöscht
    use HasFactory;
    protected $fillable = [
        'keyword_id',
        'snapshot_date',
        'fetched_at',
        'total_results',
    ];
    
    protected $casts = [
        'snapshot_date' => 'date',
        'fetched_at' => 'datetime',
    ];
    
    /**
     * Relationship: Gehört zu einem Keyword
     */
    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }
    
    /**
     * Relationship: Hat viele Rankings
     */
    public function rankings(): HasMany
    {
        return $this->hasMany(Ranking::class);
    }
}