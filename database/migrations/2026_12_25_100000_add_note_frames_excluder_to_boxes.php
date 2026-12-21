<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boxes', function (Blueprint $table) {
            $table->string('note', 200)->nullable();
        });

        // Počet rámků a mřížka se mění v čase, proto jsou u umístění.
        Schema::table('box_placements', function (Blueprint $table) {
            $table->unsignedTinyInteger('frames')->default(11);
            $table->boolean('excluder_above')->default(false);
        });

        foreach (DB::table('boxes')->get(['id', 'frames']) as $box) {
            DB::table('box_placements')->where('box_id', $box->id)->update(['frames' => $box->frames]);
        }
    }

    public function down(): void
    {
        Schema::table('box_placements', function (Blueprint $table) {
            $table->dropColumn(['frames', 'excluder_above']);
        });
        Schema::table('boxes', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }
};
