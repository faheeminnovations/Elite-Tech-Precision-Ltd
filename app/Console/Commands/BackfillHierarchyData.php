<?php

namespace App\Console\Commands;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Region;
use App\Models\Response;
use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillHierarchyData extends Command
{
    protected $signature = 'eliteflow:backfill-hierarchy';

    protected $description = 'Safely backfill regions, primary_region_id, customer_sites, and foreign keys on contracts, services, responses, and contract_doors.';

    public function handle(): int
    {
        $this->info('Starting Elite Flow hierarchy backfill...');

        $regionsCreated = 0;
        $customersLinked = 0;
        $sitesCreated = 0;
        $contractsUpdated = 0;
        $servicesUpdated = 0;
        $responsesUpdated = 0;
        $pivotSynced = 0;

        // 1. Migrate customers.region -> regions & customers.primary_region_id
        Customer::withTrashed()->chunkById(100, function ($customers) use (&$regionsCreated, &$customersLinked, &$sitesCreated) {
            foreach ($customers as $customer) {
                if (! empty($customer->region) && empty($customer->primary_region_id)) {
                    $regionName = trim($customer->region);
                    $region = Region::firstOrCreate(['name' => $regionName]);
                    if ($region->wasRecentlyCreated) {
                        $regionsCreated++;
                    }
                    $customer->primary_region_id = $region->id;
                    $customer->saveQuietly();
                    $customersLinked++;
                }

                // 2. Migrate JSON customers.sites -> customer_sites rows
                if (! empty($customer->sites) && is_array($customer->sites)) {
                    foreach ($customer->sites as $rawSite) {
                        $siteName = null;
                        $address = null;
                        $area = null;
                        $contactPerson = null;
                        $contactNumber = null;
                        $email = null;

                        if (is_string($rawSite)) {
                            $siteName = trim($rawSite);
                        } elseif (is_array($rawSite)) {
                            $siteName = trim((string) ($rawSite['site_name'] ?? $rawSite['name'] ?? ''));
                            $address = $rawSite['address'] ?? null;
                            $area = $rawSite['area'] ?? null;
                            $contactPerson = $rawSite['contact_person'] ?? null;
                            $contactNumber = $rawSite['contact_number'] ?? $rawSite['phone'] ?? null;
                            $email = $rawSite['email'] ?? null;
                        }

                        if (! $siteName) {
                            continue;
                        }

                        $exists = CustomerSite::withTrashed()
                            ->where('customer_id', $customer->id)
                            ->where('site_name', $siteName)
                            ->exists();

                        if (! $exists) {
                            CustomerSite::create([
                                'customer_id' => $customer->id,
                                'region_id' => $customer->primary_region_id,
                                'site_name' => $siteName,
                                'area' => $area ?: ($customer->region ?: null),
                                'address' => $address,
                                'contact_person' => $contactPerson,
                                'contact_number' => $contactNumber,
                                'email' => $email,
                                'status' => 'active',
                            ]);
                            $sitesCreated++;
                        }
                    }
                }
            }
        });

        // 3. Backfill contracts.customer_id, site_id, region_id & contract_doors pivot
        Contract::withTrashed()->chunkById(100, function ($contracts) use (&$contractsUpdated, &$pivotSynced) {
            foreach ($contracts as $contract) {
                $dirty = false;

                if (! $contract->customer_id && $contract->site_id) {
                    $site = CustomerSite::withTrashed()->find($contract->site_id);
                    if ($site) {
                        $contract->customer_id = $site->customer_id;
                        $contract->region_id = $contract->region_id ?: $site->region_id;
                        $dirty = true;
                    }
                }

                if (! $contract->customer_id && ! empty($contract->customer_name)) {
                    $customer = Customer::withTrashed()->where('name', $contract->customer_name)->first();
                    if ($customer) {
                        $contract->customer_id = $customer->id;
                        $contract->region_id = $contract->region_id ?: $customer->primary_region_id;
                        $dirty = true;
                    }
                }

                if (! $contract->site_id && $contract->customer_id && ! empty($contract->site_name)) {
                    $site = CustomerSite::withTrashed()
                        ->where('customer_id', $contract->customer_id)
                        ->where('site_name', $contract->site_name)
                        ->first();
                    if ($site) {
                        $contract->site_id = $site->id;
                        $contract->region_id = $contract->region_id ?: $site->region_id;
                        $dirty = true;
                    }
                }

                if ($dirty) {
                    $contract->saveQuietly();
                    $contractsUpdated++;
                }

                if ($contract->door_id) {
                    $exists = DB::table('contract_doors')
                        ->where('contract_id', $contract->id)
                        ->where('door_id', $contract->door_id)
                        ->exists();
                    if (! $exists) {
                        DB::table('contract_doors')->insert([
                            'contract_id' => $contract->id,
                            'door_id' => $contract->door_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $pivotSynced++;
                    }
                }
            }
        });

        // 4. Backfill services.customer_id, site_id, region_id, contract_id
        Service::chunkById(100, function ($services) use (&$servicesUpdated) {
            foreach ($services as $service) {
                $dirty = false;

                if (! $service->customer_id && $service->site_id) {
                    $site = CustomerSite::withTrashed()->find($service->site_id);
                    if ($site) {
                        $service->customer_id = $site->customer_id;
                        $service->region_id = $service->region_id ?: $site->region_id;
                        $dirty = true;
                    }
                }

                if (! $service->customer_id && ! empty($service->customer_name)) {
                    $customer = Customer::withTrashed()->where('name', $service->customer_name)->first();
                    if ($customer) {
                        $service->customer_id = $customer->id;
                        $service->region_id = $service->region_id ?: $customer->primary_region_id;
                        $dirty = true;
                    }
                }

                if (! $service->site_id && $service->customer_id && ! empty($service->site_installation)) {
                    $site = CustomerSite::withTrashed()
                        ->where('customer_id', $service->customer_id)
                        ->where('site_name', $service->site_installation)
                        ->first();
                    if ($site) {
                        $service->site_id = $site->id;
                        $service->region_id = $service->region_id ?: $site->region_id;
                        $dirty = true;
                    }
                }

                if (! $service->contract_id && ! empty($service->job_ref)) {
                    $contract = Contract::withTrashed()->where('job_ref', $service->job_ref)->first();
                    if ($contract) {
                        $service->contract_id = $contract->id;
                        $dirty = true;
                    }
                }

                if ($dirty) {
                    $service->saveQuietly();
                    $servicesUpdated++;
                }
            }
        });

        // 5. Backfill responses.region_id, customer_id, site_id, contract_id, service_id
        Response::chunkById(100, function ($responses) use (&$responsesUpdated) {
            foreach ($responses as $response) {
                $dirty = false;

                if (! $response->contract_id && ! empty($response->contract_ref)) {
                    $contract = Contract::withTrashed()->where('contract_ref', $response->contract_ref)->first();
                    if ($contract) {
                        $response->contract_id = $contract->id;
                        $response->customer_id = $response->customer_id ?: $contract->customer_id;
                        $response->site_id = $response->site_id ?: $contract->site_id;
                        $response->region_id = $response->region_id ?: $contract->region_id;
                        $dirty = true;
                    }
                }

                if (! $response->service_id && ! empty($response->job_ref)) {
                    $service = Service::where('job_ref', $response->job_ref)->first();
                    if ($service) {
                        $response->service_id = $service->id;
                        $response->customer_id = $response->customer_id ?: $service->customer_id;
                        $response->site_id = $response->site_id ?: $service->site_id;
                        $response->region_id = $response->region_id ?: $service->region_id;
                        $dirty = true;
                    }
                }

                if (! $response->customer_id && ! empty($response->customer_name)) {
                    $customer = Customer::withTrashed()->where('name', $response->customer_name)->first();
                    if ($customer) {
                        $response->customer_id = $customer->id;
                        $response->region_id = $response->region_id ?: $customer->primary_region_id;
                        $dirty = true;
                    }
                }

                if (! $response->site_id && $response->customer_id && ! empty($response->site_name)) {
                    $site = CustomerSite::withTrashed()
                        ->where('customer_id', $response->customer_id)
                        ->where('site_name', $response->site_name)
                        ->first();
                    if ($site) {
                        $response->site_id = $site->id;
                        $response->region_id = $response->region_id ?: $site->region_id;
                        $dirty = true;
                    }
                }

                if ($dirty) {
                    $response->saveQuietly();
                    $responsesUpdated++;
                }
            }
        });

        $this->info("Backfill complete:");
        $this->line("  Regions created: {$regionsCreated}");
        $this->line("  Customers linked to primary_region_id: {$customersLinked}");
        $this->line("  CustomerSites created from JSON: {$sitesCreated}");
        $this->line("  Contracts updated: {$contractsUpdated}");
        $this->line("  Contract-Door pivot rows synced: {$pivotSynced}");
        $this->line("  Services updated: {$servicesUpdated}");
        $this->line("  Responses updated: {$responsesUpdated}");

        return self::SUCCESS;
    }
}
