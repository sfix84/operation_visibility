<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serp_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keyword_id')->constrained()->onDelete('cascade');
            $table->date('snapshot_date'); // NUR Datum!
            $table->timestamp('fetched_at');
            $table->integer('total_results')->nullable();
            $table->timestamps();

            // Nur ein Snapshot pro Keyword pro Tag
            $table->unique(['keyword_id', 'snapshot_date']);
            $table->index(['keyword_id', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serp_snapshots');
    }
};
