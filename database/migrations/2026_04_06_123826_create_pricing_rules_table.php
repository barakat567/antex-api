<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('from_city');
            $table->string('to_city');
            $table->enum('scope', ['local', 'international'])->default('local');
            $table->decimal('weight_min', 8, 2)->default(0);
            $table->decimal('weight_max', 8, 2)->default(999);
            $table->decimal('economy_rate', 10, 2);
            $table->decimal('express_rate', 10, 2);
            $table->decimal('same_day_rate', 10, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
