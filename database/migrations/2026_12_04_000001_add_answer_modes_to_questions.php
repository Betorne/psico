<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('answer_mode', 32)->default('single')->after('text');
            $table->json('config')->nullable()->after('answer_mode');
        });

        Schema::table('question_options', function (Blueprint $table) {
            $table->boolean('is_correct')->default(false)->after('score');
            $table->unsignedInteger('score')->default(0)->change();
        });

        Schema::table('evaluation_answers', function (Blueprint $table) {
            $table->json('answer')->nullable()->after('question_option_id');
            $table->unsignedInteger('score')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_answers', function (Blueprint $table) {
            $table->dropColumn('answer');
            $table->unsignedTinyInteger('score')->default(0)->change();
        });

        Schema::table('question_options', function (Blueprint $table) {
            $table->dropColumn('is_correct');
            $table->unsignedTinyInteger('score')->default(0)->change();
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['answer_mode', 'config']);
        });
    }
};
