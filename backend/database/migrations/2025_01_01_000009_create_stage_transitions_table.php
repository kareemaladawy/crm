<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stage_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_stage_id')->nullable()->constrained('stages')->nullOnDelete();
            $table->foreignId('to_stage_id')->constrained('stages')->cascadeOnDelete();
            $table->foreignId('acting_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('transitioned_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_transitions');
    }
};
