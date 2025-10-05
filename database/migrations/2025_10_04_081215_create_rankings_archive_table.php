<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rankings_archive', function (Blueprint $table) {
            $table->id();
            $table->foreignId('serp_snapshot_id')->constrained('serp_snapshots')->onDelete('cascade');
            $table->unsignedTinyInteger('position');
            $table->string('url', 500);
            $table->string('domain', 255);
            $table->string('title', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('type')->default('organic');
            $table->json('extra_data')->nullable();
            $table->timestamp('archived_at');

            
            $table->index(['serp_snapshot_id', 'domain']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rankings_archive');
    }
};
