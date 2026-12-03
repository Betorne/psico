<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->decimal('questionnaire_score', 8, 2)->nullable()->after('notes');
            $table->decimal('questionnaire_max_score', 8, 2)->nullable()->after('questionnaire_score');
            $table->text('psychologist_notes')->nullable()->after('questionnaire_max_score');
            $table->timestamp('psychologist_evaluated_at')->nullable()->after('psychologist_notes');
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn([
                'questionnaire_score',
                'questionnaire_max_score',
                'psychologist_notes',
                'psychologist_evaluated_at',
            ]);
        });
    }
};
