<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hives', function (Blueprint $table) {
            // Dosavadní poznámka se stává popisem úlu.
            $table->renameColumn('note', 'description');
        });

        Schema::table('hives', function (Blueprint $table) {
            // Označení na štítku úlu (např. "A-12"), v rámci včelařství jedinečné.
            $table->string('code', 50)->nullable()->after('name');
            // Neodhadnutelný identifikátor pro QR kód (/h/{token}), ať se v něm neprozrazují čísla ID.
            $table->string('qr_token', 16)->nullable()->unique()->after('code');

            $table->unique(['tenant_id', 'code']);
        });

        DB::table('hives')->whereNull('qr_token')->pluck('id')->each(function (int $id) {
            DB::table('hives')->where('id', $id)->update(['qr_token' => Str::lower(Str::random(16))]);
        });

        Schema::table('hives', function (Blueprint $table) {
            $table->string('qr_token', 16)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('hives', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'code']);
            $table->dropUnique(['qr_token']);
            $table->dropColumn(['code', 'qr_token']);
        });

        Schema::table('hives', function (Blueprint $table) {
            $table->renameColumn('description', 'note');
        });
    }
};
