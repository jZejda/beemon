<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('note')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('hives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hive_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // Klíč se ukládá jen jako hash, v čitelné podobě ho vidí uživatel jednou při vytvoření.
            $table->char('api_key_hash', 64)->unique();
            $table->string('api_key_hint', 12);
            $table->boolean('active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('weight_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hive_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->timestamp('measured_at');
            $table->unsignedInteger('weight_g');
            $table->decimal('temperature_c', 5, 2)->nullable();
            $table->decimal('battery_v', 5, 2)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['hive_id', 'measured_at']);
            // Arduino při chybě spojení posílá znovu, stejné měření se nezdvojí.
            $table->unique(['device_id', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_readings');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('hives');
        Schema::dropIfExists('locations');
    }
};
