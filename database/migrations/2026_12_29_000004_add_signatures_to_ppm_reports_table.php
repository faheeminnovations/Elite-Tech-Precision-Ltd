<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppm_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('ppm_reports', 'operative_name')) {
                $table->string('operative_name')->nullable()->after('summary');
            }
            if (! Schema::hasColumn('ppm_reports', 'operative_signature')) {
                $table->longText('operative_signature')->nullable()->after('operative_name');
            }
            if (! Schema::hasColumn('ppm_reports', 'customer_signer_name')) {
                $table->string('customer_signer_name')->nullable()->after('operative_signature');
            }
            if (! Schema::hasColumn('ppm_reports', 'customer_signature')) {
                $table->longText('customer_signature')->nullable()->after('customer_signer_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ppm_reports', function (Blueprint $table) {
            $table->dropColumn([
                'operative_name',
                'operative_signature',
                'customer_signer_name',
                'customer_signature',
            ]);
        });
    }
};
