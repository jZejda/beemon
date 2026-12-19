<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weight_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hive_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('before_g');
            $table->unsignedInteger('after_g');
            $table->unsignedInteger('drop_g');
            $table->timestamp('detected_at');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index(['hive_id', 'detected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_alerts');
    }
};
