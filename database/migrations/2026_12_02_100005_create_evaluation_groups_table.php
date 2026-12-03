<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('evaluation_group_evaluation_type', function (Blueprint $table) {
            $table->foreignId('evaluation_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluation_type_id')->constrained()->cascadeOnDelete();
            $table->primary(['evaluation_group_id', 'evaluation_type_id']);
        });

        Schema::create('evaluation_group_job_position', function (Blueprint $table) {
            $table->foreignId('evaluation_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_position_id')->constrained()->cascadeOnDelete();
            $table->primary(['evaluation_group_id', 'job_position_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_group_job_position');
        Schema::dropIfExists('evaluation_group_evaluation_type');
        Schema::dropIfExists('evaluation_groups');
    }
};
