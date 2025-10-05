<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('serp_snapshot_id')->constrained()->onDelete('cascade');
            $table->unsignedTinyInteger('position'); // 1-100
            $table->string('url', 500);
            $table->string('domain', 255);
            $table->string('title', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('type')->default('organic'); // organic, ads, featured_snippet
            $table->json('extra_data')->nullable();

            
            // Performance-Indices
            $table->index(['serp_snapshot_id', 'position']);
            $table->index('domain');
            $table->index(['serp_snapshot_id', 'domain']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rankings');
    }
};
