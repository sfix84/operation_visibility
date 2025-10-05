<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tracked_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_keyword_id')->constrained()->onDelete('cascade');
            $table->string('domain', 255);
            $table->boolean('is_primary')->default(false); // Hauptdomain markieren
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            // Eine Domain kann nicht doppelt für das gleiche Client-Keyword sein
            $table->unique(['client_keyword_id', 'domain'], 'unique_client_keyword_domain');
            
            // Performance: Schnelles Suchen nach Domain
            $table->index('domain');
            $table->index(['client_keyword_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tracked_domains');
    }
};