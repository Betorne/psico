<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->string('certificate_code')->nullable()->unique()->after('psychologist_evaluated_at');
            $table->timestamp('certificate_issued_at')->nullable()->after('certificate_code');
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn(['certificate_code', 'certificate_issued_at']);
        });
    }
};
