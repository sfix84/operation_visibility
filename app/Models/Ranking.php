<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;  
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ranking extends Model
{
    // KEIN SoftDeletes! Historische Daten werden archiviert, nicht gelöscht
    use HasFactory;
    
    // WICHTIG: Rankings-Tabelle hat keine timestamps!
    public $timestamps = false;
    
    protected $fillable = [
        'serp_snapshot_id',
        'position',
        'url',
        'domain',
        'title',
        'description',
        'type',
        'extra_data',
    ];
    
    protected $casts = [
        'extra_data' => 'array',
    ];
    
    /**
     * Relationship: Gehört zu einem SERP Snapshot
     */
    public function serpSnapshot(): BelongsTo
    {
        return $this->belongsTo(SerpSnapshot::class);
    }
}