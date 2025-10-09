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
        Schema::table('rankings', function (Blueprint $table) {
            // URL kann jetzt NULL sein (für SERP-Features ohne direkte URL)
            $table->string('url', 2048)->nullable()->change();
            $table->string('domain')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rankings', function (Blueprint $table) {
            // Zurück zu NOT NULL (falls du rollback machst)
            $table->string('url', 2048)->nullable(false)->change();
            $table->string('domain')->nullable(false)->change();
        });
    }
};