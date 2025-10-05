<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->string('location_code'); // z.B. "2276" für Deutschland
            $table->string('language_code')->default('de');
            $table->string('search_engine')->default('google');
            $table->timestamps();
            $table->softDeletes();
            
            // Verhindert doppelte Keywords
$table->unique(['keyword', 'location_code', 'language_code', 'search_engine'], 'unique_keyword_combination');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};
