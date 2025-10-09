<?php

namespace App\Observers;

use App\Models\TrackedDomain;

class TrackedDomainObserver
{
    /**
     * Handle the TrackedDomain "creating" event.
     * Stellt sicher, dass nur eine Domain pro ClientKeyword is_primary=true sein kann
     */
    public function creating(TrackedDomain $trackedDomain): void
    {
        if ($trackedDomain->is_primary) {
            $this->ensureSinglePrimaryDomain($trackedDomain);
        }
    }

    /**
     * Handle the TrackedDomain "updating" event.
     * Stellt sicher, dass nur eine Domain pro ClientKeyword is_primary=true sein kann
     */
    public function updating(TrackedDomain $trackedDomain): void
    {
        if ($trackedDomain->isDirty('is_primary') && $trackedDomain->is_primary) {
            $this->ensureSinglePrimaryDomain($trackedDomain);
        }
    }

    /**
     * Deaktiviert alle anderen Primary Domains für das gleiche ClientKeyword
     */
    private function ensureSinglePrimaryDomain(TrackedDomain $trackedDomain): void
    {
        TrackedDomain::where('client_keyword_id', $trackedDomain->client_keyword_id)
            ->where('is_primary', true)
            ->when($trackedDomain->exists, function ($query) use ($trackedDomain) {
                // Wenn die Domain bereits existiert (Update), ignoriere sie selbst
                $query->where('id', '!=', $trackedDomain->id);
            })
            ->update(['is_primary' => false]);
    }
}