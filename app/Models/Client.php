<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;  
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use SoftDeletes;
    use HasFactory;
    
    protected $fillable = [
        'name',
        'website',
    ];
    
    /**
     * Relationship: Client hat viele Keywords (Many-to-Many)
     */
    public function keywords(): BelongsToMany
    {
        return $this->belongsToMany(Keyword::class, 'client_keywords')
            ->withPivot(['is_active'])  // ← tracked_domains ENTFERNT!
            ->withTimestamps();
    }
    
    /**
     * Relationship: Client hat viele Ranking Summaries
     */
    public function rankingSummaries(): HasMany
    {
        return $this->hasMany(RankingSummary::class);
    }
    
    /**
     * Helper: Aktuelle Rankings für heute
     */
    public function getCurrentRankings()
    {
        return $this->rankingSummaries()
            ->whereDate('snapshot_date', now())
            ->with('keyword')
            ->get();
    }
}