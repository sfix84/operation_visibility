<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ranking_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('keyword_id')->constrained()->onDelete('cascade');
            $table->date('snapshot_date');
            $table->unsignedTinyInteger('position')->nullable(); // NULL = nicht in Top 100
            $table->string('url')->nullable();
            $table->integer('position_change')->nullable(); // vs. gestern
            $table->timestamps();

            
            $table->unique(['client_id', 'keyword_id', 'snapshot_date']);
            $table->index(['client_id', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ranking_summaries');
    }
};
