<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;  
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankingSummary extends Model
{
    // KEIN SoftDeletes! Historische Daten werden archiviert, nicht gelöscht
    use HasFactory;
    protected $fillable = [
        'client_id',
        'keyword_id',
        'snapshot_date',
        'position',
        'url',
        'position_change',
    ];
    
    protected $casts = [
        'snapshot_date' => 'date',
    ];
    
    /**
     * Relationship: Gehört zu einem Client
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
    
    /**
     * Relationship: Gehört zu einem Keyword
     */
    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }
}
