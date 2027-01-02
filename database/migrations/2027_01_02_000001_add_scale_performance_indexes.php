<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $indexSpecs = [
            'contracts' => [
                ['columns' => ['status', 'next_ppm_due'], 'name' => 'idx_contracts_status_next_ppm'],
                ['columns' => ['status', 'expiry_date'], 'name' => 'idx_contracts_status_expiry'],
                ['columns' => ['next_email_due'], 'name' => 'idx_contracts_next_email_due'],
                ['columns' => ['last_email_sent'], 'name' => 'idx_contracts_last_email_sent'],
                ['columns' => ['region_id', 'status'], 'name' => 'idx_contracts_region_status'],
            ],
            'responses' => [
                ['columns' => ['response', 'ppm_due'], 'name' => 'idx_responses_response_ppm_due'],
                ['columns' => ['reminder_sent'], 'name' => 'idx_responses_reminder_sent'],
            ],
            'services' => [
                ['columns' => ['status', 'visit_date'], 'name' => 'idx_services_status_visit_date'],
                ['columns' => ['last_email_sent'], 'name' => 'idx_services_last_email_sent'],
            ],
            'notification_logs' => [
                ['columns' => ['status', 'sent_at'], 'name' => 'idx_notification_logs_status_sent'],
            ],
        ];

        foreach ($indexSpecs as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $indexes) {
                foreach ($indexes as $spec) {
                    $allExist = collect($spec['columns'])->every(fn ($col) => Schema::hasColumn($tableName, $col));
                    if ($allExist) {
                        $table->index($spec['columns'], $spec['name']);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        $drops = [
            'contracts' => [
                'idx_contracts_status_next_ppm',
                'idx_contracts_status_expiry',
                'idx_contracts_next_email_due',
                'idx_contracts_last_email_sent',
                'idx_contracts_region_status',
            ],
            'responses' => [
                'idx_responses_response_ppm_due',
                'idx_responses_reminder_sent',
            ],
            'services' => [
                'idx_services_status_visit_date',
                'idx_services_last_email_sent',
            ],
            'notification_logs' => [
                'idx_notification_logs_status_sent',
            ],
        ];

        foreach ($drops as $tableName => $names) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($names) {
                foreach ($names as $name) {
                    $table->dropIndex($name);
                }
            });
        }
    }
};
