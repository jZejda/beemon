<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('frame_size', 10);
            $table->unsignedTinyInteger('frames')->default(11);
            $table->date('retired_on')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
        });

        // Kde nástavek byl a od kdy do kdy. Bez otevřeného umístění leží ve skladu.
        Schema::create('box_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('box_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hive_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position'); // 1 = spodní
            $table->string('orientation', 4)->nullable(); // warm | cold
            $table->date('from_date');
            $table->date('to_date')->nullable();

            $table->index(['hive_id', 'from_date']);
            $table->index(['box_id', 'from_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('box_placements');
        Schema::dropIfExists('boxes');
    }
};
