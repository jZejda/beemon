<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('frame_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            // Oblíbená výchozí míra má jen preset; vlastní míra má název a rozměry.
            $table->string('preset', 10)->nullable();
            $table->string('name', 50)->nullable();
            $table->decimal('width', 4, 1)->nullable();
            $table->decimal('height', 4, 1)->nullable();
            $table->boolean('favorite')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'preset']);
        });

        // Míry, které už včelařství u nástavků používá, budou rovnou oblíbené.
        $used = DB::table('boxes')->select('tenant_id', 'frame_size')->distinct()->get();

        foreach ($used as $row) {
            DB::table('frame_sizes')->insert([
                'tenant_id' => $row->tenant_id, 'preset' => $row->frame_size, 'favorite' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('frame_sizes');
    }
};
