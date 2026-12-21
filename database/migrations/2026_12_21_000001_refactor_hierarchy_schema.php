<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. customers: primary_region_id + softDeletes
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'primary_region_id')) {
                $table->foreignId('primary_region_id')
                    ->nullable()
                    ->after('region')
                    ->constrained('regions')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('customers', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 2. customer_sites: area + softDeletes
        Schema::table('customer_sites', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_sites', 'area')) {
                $table->string('area', 150)->nullable()->after('site_name');
            }
            if (! Schema::hasColumn('customer_sites', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 3. doors: door_type + notes + softDeletes
        Schema::table('doors', function (Blueprint $table) {
            if (! Schema::hasColumn('doors', 'door_type')) {
                $table->string('door_type', 100)->nullable()->after('location_details');
            }
            if (! Schema::hasColumn('doors', 'notes')) {
                $table->text('notes')->nullable()->after('door_type');
            }
            if (! Schema::hasColumn('doors', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 4. contracts: customer_id + softDeletes
        Schema::table('contracts', function (Blueprint $table) {
            if (! Schema::hasColumn('contracts', 'customer_id')) {
                $table->foreignId('customer_id')
                    ->nullable()
                    ->after('region_id')
                    ->constrained('customers')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('contracts', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 5. contract_doors pivot table (multi-door contracts)
        if (! Schema::hasTable('contract_doors')) {
            Schema::create('contract_doors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
                $table->foreignId('door_id')->constrained('doors')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['contract_id', 'door_id']);
            });
        }

        // 6. services: customer_id + contract_id
        Schema::table('services', function (Blueprint $table) {
            if (! Schema::hasColumn('services', 'customer_id')) {
                $table->foreignId('customer_id')
                    ->nullable()
                    ->after('region_id')
                    ->constrained('customers')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('services', 'contract_id')) {
                $table->foreignId('contract_id')
                    ->nullable()
                    ->after('door_id')
                    ->constrained('contracts')
                    ->nullOnDelete();
            }
        });

        // 7. responses: region_id, customer_id, site_id, contract_id, service_id
        Schema::table('responses', function (Blueprint $table) {
            if (! Schema::hasColumn('responses', 'region_id')) {
                $table->foreignId('region_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('regions')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('responses', 'customer_id')) {
                $table->foreignId('customer_id')
                    ->nullable()
                    ->after('region_id')
                    ->constrained('customers')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('responses', 'site_id')) {
                $table->foreignId('site_id')
                    ->nullable()
                    ->after('customer_id')
                    ->constrained('customer_sites')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('responses', 'contract_id')) {
                $table->foreignId('contract_id')
                    ->nullable()
                    ->after('site_id')
                    ->constrained('contracts')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('responses', 'service_id')) {
                $table->foreignId('service_id')
                    ->nullable()
                    ->after('contract_id')
                    ->constrained('services')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('responses', function (Blueprint $table) {
            foreach (['service_id', 'contract_id', 'site_id', 'customer_id', 'region_id'] as $col) {
                if (Schema::hasColumn('responses', $col)) {
                    $table->dropConstrainedForeignId($col);
                }
            }
        });

        Schema::table('services', function (Blueprint $table) {
            foreach (['contract_id', 'customer_id'] as $col) {
                if (Schema::hasColumn('services', $col)) {
                    $table->dropConstrainedForeignId($col);
                }
            }
        });

        Schema::dropIfExists('contract_doors');

        Schema::table('contracts', function (Blueprint $table) {
            if (Schema::hasColumn('contracts', 'customer_id')) {
                $table->dropConstrainedForeignId('customer_id');
            }
            if (Schema::hasColumn('contracts', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('doors', function (Blueprint $table) {
            foreach (['door_type', 'notes'] as $col) {
                if (Schema::hasColumn('doors', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('doors', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('customer_sites', function (Blueprint $table) {
            if (Schema::hasColumn('customer_sites', 'area')) {
                $table->dropColumn('area');
            }
            if (Schema::hasColumn('customer_sites', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'primary_region_id')) {
                $table->dropConstrainedForeignId('primary_region_id');
            }
            if (Schema::hasColumn('customers', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
