<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateways', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->char('api_key_hash', 64)->unique();
            $table->string('api_key_hint', 12);
            $table->boolean('active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('silent_notified_at')->nullable();
            // Kanály, ze kterých přišla data, ale nemají přiřazený úl: {"3": "čas posledního příjmu"}.
            $table->json('unknown_channels')->nullable();
            $table->timestamps();
        });

        // Váha na bráně je běžné zařízení bez vlastního klíče, určuje ji brána a kanál.
        Schema::table('devices', function (Blueprint $table) {
            $table->char('api_key_hash', 64)->nullable()->change();
            $table->string('api_key_hint', 12)->nullable()->change();
            $table->foreignId('gateway_id')->nullable()->after('hive_id')->constrained()->nullOnDelete();
            $table->string('channel', 20)->nullable()->after('gateway_id');
            $table->unique(['gateway_id', 'channel']);
        });

        Schema::create('environment_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            // Stanoviště platné v okamžiku měření, přesun brány historii nepřepíše.
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gateway_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('measured_at');
            $table->decimal('temperature_c', 5, 2)->nullable();
            $table->decimal('humidity_pct', 5, 2)->nullable();
            $table->decimal('battery_v', 5, 2)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['location_id', 'measured_at']);
            $table->unique(['gateway_id', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('environment_readings');

        Schema::table('devices', function (Blueprint $table) {
            $table->dropForeign(['gateway_id']);
            $table->dropUnique(['gateway_id', 'channel']);
            $table->dropColumn(['gateway_id', 'channel']);
        });

        Schema::dropIfExists('gateways');
    }
};
