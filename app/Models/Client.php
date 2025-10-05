<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use SoftDeletes;
    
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
            ->withPivot(['tracked_domains', 'is_active'])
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
            ->where('snapshot_date', now()->toDateString())
            ->with('keyword')
            ->get();
    }
}