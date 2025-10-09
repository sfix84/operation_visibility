<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;  
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientKeyword extends Model
{
    use SoftDeletes;
    use HasFactory;
    protected $fillable = [
        'client_id',
        'keyword_id',
        'is_active',
        // tracked_domains ENTFERNT!
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        // tracked_domains Cast ENTFERNT!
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
    
    /**
     * Relationship: Hat viele TrackedDomains
     */
    public function trackedDomains(): HasMany
    {
        return $this->hasMany(TrackedDomain::class);
    }
    
    /**
     * Helper: Alle aktiven Domains als Array
     */
    public function getActiveDomains(): array
    {
        return $this->trackedDomains()
            ->where('is_active', true)
            ->pluck('domain')
            ->toArray();
    }
    
    /**
     * Helper: Primäre Domain holen
     */
    public function getPrimaryDomain(): ?TrackedDomain
    {
        return $this->trackedDomains()
            ->where('is_primary', true)
            ->where('is_active', true)
            ->first();
    }
}