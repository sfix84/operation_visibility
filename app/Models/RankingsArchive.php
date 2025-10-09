<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;  
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankingsArchive extends Model
{
    // KEIN SoftDeletes! Das ist das Archiv selbst
    use HasFactory;
    
    protected $table = 'rankings_archive';
    
    // WICHTIG: Archive-Tabelle hat keine timestamps!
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
        'archived_at',
    ];
    
    protected $casts = [
        'extra_data' => 'array',
        'archived_at' => 'datetime',
    ];
    
    /**
     * Relationship: Gehört zu einem SERP Snapshot
     */
    public function serpSnapshot(): BelongsTo
    {
        return $this->belongsTo(SerpSnapshot::class);
    }
}