<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;  
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Keyword extends Model
{
    use SoftDeletes;
    use HasFactory;
    
    protected $fillable = [
        'keyword',
        'location_code',
        'language_code',
        'search_engine',
    ];
    
    /**
     * Relationship: Keyword gehört zu vielen Clients (Many-to-Many)
     */
    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'client_keywords')
            ->withPivot(['is_active'])  // ← tracked_domains ENTFERNT!
            ->withTimestamps();
    }
    
    /**
     * Relationship: Keyword hat viele SERP Snapshots
     */
    public function serpSnapshots(): HasMany
    {
        return $this->hasMany(SerpSnapshot::class);
    }
    
    /**
     * Relationship: Keyword hat viele Ranking Summaries
     */
    public function rankingSummaries(): HasMany
    {
        return $this->hasMany(RankingSummary::class);
    }
}