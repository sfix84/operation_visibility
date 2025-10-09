<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Diese Migration stellt sicher, dass pro client_keyword_id nur eine Domain is_primary=true hat.
     * Falls mehrere existieren, wird nur die neueste (höchste ID) behalten.
     */
    public function up(): void
    {
        // Finde alle client_keyword_ids mit mehreren Primary Domains
        $duplicates = DB::table('tracked_domains')
            ->select('client_keyword_id', DB::raw('COUNT(*) as count'))
            ->where('is_primary', true)
            ->whereNull('deleted_at')
            ->groupBy('client_keyword_id')
            ->having('count', '>', 1)
            ->get();

        foreach ($duplicates as $duplicate) {
            // Hole alle Primary Domains für dieses ClientKeyword
            $primaryDomains = DB::table('tracked_domains')
                ->where('client_keyword_id', $duplicate->client_keyword_id)
                ->where('is_primary', true)
                ->whereNull('deleted_at')
                ->orderBy('id', 'desc')
                ->get();

            // Behalte nur die neueste (erste nach DESC Sortierung)
            $keepId = $primaryDomains->first()->id;

            // Setze alle anderen auf is_primary=false
            DB::table('tracked_domains')
                ->where('client_keyword_id', $duplicate->client_keyword_id)
                ->where('is_primary', true)
                ->where('id', '!=', $keepId)
                ->whereNull('deleted_at')
                ->update(['is_primary' => false]);
        }
    }

    /**
     * Reverse the migrations.
     * 
     * Ein Rollback ist hier nicht sinnvoll, da wir nicht wissen können,
     * welche Domains ursprünglich primary waren.
     */
    public function down(): void
    {
        // Kein Rollback - wir können den vorherigen Zustand nicht wiederherstellen
    }
};