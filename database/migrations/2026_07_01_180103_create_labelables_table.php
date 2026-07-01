<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labelables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('label_id')->constrained('labels')->cascadeOnDelete();
            $table->morphs('labelable');
            $table->timestamps();

            $table->unique(['label_id', 'labelable_id', 'labelable_type'], 'labelables_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('labelables');
    }
};
