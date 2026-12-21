<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Odmítnuté a jen částečně přijaté požadavky z vah a bran, pro ladění firmwaru.
        Schema::create('ingest_errors', function (Blueprint $table) {
            $table->id();
            // Prázdné u neznámého klíče, takový záznam vidí jen správce aplikace.
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('gateway_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('endpoint', 40);
            $table->unsignedSmallInteger('status');
            $table->string('reason', 500);
            $table->string('key_hint', 8)->nullable();
            $table->text('payload')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingest_errors');
    }
};
