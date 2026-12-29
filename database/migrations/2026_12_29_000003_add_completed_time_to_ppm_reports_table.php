<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppm_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('ppm_reports', 'completed_time')) {
                $table->string('completed_time', 20)->nullable()->after('completed_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ppm_reports', function (Blueprint $table) {
            if (Schema::hasColumn('ppm_reports', 'completed_time')) {
                $table->dropColumn('completed_time');
            }
        });
    }
};
