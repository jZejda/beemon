<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hive_id')->constrained()->cascadeOnDelete();
            // Druhé včelstvo (přesun rámků, spojení, oddělek).
            $table->foreignId('related_hive_id')->nullable()->constrained('hives')->nullOnDelete();
            // Stanoviště v den zásahu; u přesunu cílové, výchozí je ve from_location_id.
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30);
            $table->date('occurred_on');
            $table->json('data')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['hive_id', 'occurred_on']);
            $table->index(['tenant_id', 'occurred_on']);
        });

        // Údaje, které se k léčivům evidují (nařízení EU 2019/6, čl. 108).
        Schema::table('treatments', function (Blueprint $table) {
            $table->string('batch', 100)->nullable()->after('product');
            $table->string('dose', 100)->nullable()->after('batch');
            $table->string('supplier')->nullable()->after('dose');
            $table->unsignedSmallInteger('withdrawal_days')->nullable()->after('supplier');
        });
    }

    public function down(): void
    {
        Schema::table('treatments', function (Blueprint $table) {
            $table->dropColumn(['batch', 'dose', 'supplier', 'withdrawal_days']);
        });

        Schema::dropIfExists('interventions');
    }
};
