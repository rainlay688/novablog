<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_seed_runs', function (Blueprint $table) {
            $table->string('collection')->primary();
            $table->timestamp('seeded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_seed_runs');
    }
};
