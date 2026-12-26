<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dateTime('next_ppm_due')->nullable()->change();
            $table->dateTime('last_email_sent')->nullable()->change();
            $table->dateTime('next_email_due')->nullable()->change();
        });

        if (Schema::hasTable('services')) {
            Schema::table('services', function (Blueprint $table) {
                $table->dateTime('last_email_sent')->nullable()->change();
                $table->dateTime('next_email_due')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->date('next_ppm_due')->nullable()->change();
            $table->date('last_email_sent')->nullable()->change();
            $table->date('next_email_due')->nullable()->change();
        });

        if (Schema::hasTable('services')) {
            Schema::table('services', function (Blueprint $table) {
                $table->date('last_email_sent')->nullable()->change();
                $table->date('next_email_due')->nullable()->change();
            });
        }
    }
};
