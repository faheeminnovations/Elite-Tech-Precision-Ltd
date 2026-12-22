<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\EmailNotificationSetting;
use App\Models\Customer;
use App\Models\Region;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'manager']);
        Role::firstOrCreate(['name' => 'engineer']);

        // Admin user
        $admin = User::firstOrCreate(
            ['email' => 'sales@elitedoors.ie'],
            [
                'name' => 'Awais Ho',
                'password' => bcrypt('awais@8080'),
                'status' => 'active',
            ]
        );
        $admin->syncRoles('admin');

        // Seed Ireland counties/regions
        $this->seedIrelandRegions();

        // Disabled by default so db:seed only creates the Admin login and Ireland regions.
        // Uncomment below if you want to seed Engineer, Email Settings, or sample Customers later.
        // $this->seedEngineer();
        // $this->seedEmailNotificationSettings();
        // $this->seedCustomers();
    }

    private function seedIrelandRegions(): void
    {
        $counties = [
            'Carlow', 'Cavan', 'Clare', 'Cork', 'Donegal', 'Dublin',
            'Galway', 'Kerry', 'Kildare', 'Kilkenny', 'Laois', 'Leitrim',
            'Limerick', 'Longford', 'Louth', 'Mayo', 'Meath', 'Monaghan',
            'Offaly', 'Roscommon', 'Sligo', 'Tipperary', 'Waterford',
            'Westmeath', 'Wexford', 'Wicklow',
        ];

        foreach ($counties as $county) {
            Region::firstOrCreate(['name' => $county]);
        }
    }

    private function seedCustomers(): void
    {
        $customers = [
            [
                'name' => 'Dublin City Centre',
                'email' => 'dublin@example.com',
                'region' => 'Dublin',
                'category' => 'chain',
                'sites' => ['Grafton Street', 'Henry Street', 'O\'Connell Street'],
                'status' => 'active',
            ],
            [
                'name' => 'Cork Business Park',
                'email' => 'cork@example.com',
                'region' => 'Cork',
                'category' => 'chain',
                'sites' => ['Cork Airport', 'City Hall', 'Patrick Street'],
                'status' => 'active',
            ],
            [
                'name' => 'Galway Retail',
                'email' => 'galway@example.com',
                'region' => 'Galway',
                'category' => 'new',
                'sites' => ['Shop Street', 'Eyre Square'],
                'status' => 'new',
            ],
            [
                'name' => 'Limerick Industrial',
                'email' => 'limerick@example.com',
                'region' => 'Limerick',
                'category' => 'chain',
                'sites' => ['Raheen', 'Castletroy'],
                'status' => 'active',
            ],
            [
                'name' => 'Waterford Plaza',
                'email' => 'waterford@example.com',
                'region' => 'Waterford',
                'category' => 'new',
                'sites' => ['City Centre'],
                'status' => 'new',
            ],
        ];

        foreach ($customers as $customerData) {
            Customer::firstOrCreate(
                ['email' => $customerData['email']],
                $customerData
            );
        }
    }

    private function seedEmailNotificationSettings(): void
    {
        $settings = [
            [
                'email_type' => 'contract_created',
                'display_name' => 'Contract Created',
                'description' => 'Send email when a new contract is created',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'contract_updated',
                'display_name' => 'Contract Updated',
                'description' => 'Send email when a contract is updated',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'contract_deleted',
                'display_name' => 'Contract Deleted',
                'description' => 'Send email when a contract is deleted',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'contract_status_changed',
                'display_name' => 'Contract Status Changed',
                'description' => 'Send email when contract status changes',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'customer_created',
                'display_name' => 'Customer Created',
                'description' => 'Send email when a new customer is created',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'customer_updated',
                'display_name' => 'Customer Updated',
                'description' => 'Send email when a customer is updated',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'customer_deleted',
                'display_name' => 'Customer Deleted',
                'description' => 'Send email when a customer is deleted',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'customer_status_changed',
                'display_name' => 'Customer Status Changed',
                'description' => 'Send email when customer status changes',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'service_created',
                'display_name' => 'Service Created',
                'description' => 'Send email when a new service is created',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'service_updated',
                'display_name' => 'Service Updated',
                'description' => 'Send email when a service is updated',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'service_deleted',
                'display_name' => 'Service Deleted',
                'description' => 'Send email when a service is deleted',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'response_created',
                'display_name' => 'Response Created',
                'description' => 'Send email when a new response is created',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'response_updated',
                'display_name' => 'Response Updated',
                'description' => 'Send email when a response is updated',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'response_deleted',
                'display_name' => 'Response Deleted',
                'description' => 'Send email when a response is deleted',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'response_status_changed',
                'display_name' => 'Response Status Changed',
                'description' => 'Send email when response status changes',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'customer_ppm_reminder',
                'display_name' => 'Customer PPM Reminder',
                'description' => 'Send PPM reminder emails to customers',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'internal_ppm_reminder',
                'display_name' => 'Internal PPM Reminder',
                'description' => 'Send PPM reminder emails to internal team',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'contract_expiry_reminder',
                'display_name' => 'Contract Expiry Reminder',
                'description' => 'Send contract expiry reminder emails',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'service_due_reminder',
                'display_name' => 'Service Due Reminder',
                'description' => 'Send service due reminder emails',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'overdue_contract_reminder',
                'display_name' => 'Overdue Contract Reminder',
                'description' => 'Send overdue contract reminder emails',
                'is_enabled' => true,
            ],
            [
                'email_type' => 'response_pending_reminder',
                'display_name' => 'Response Pending Reminder',
                'description' => 'Send response pending reminder emails',
                'is_enabled' => true,
            ],
        ];

        foreach ($settings as $setting) {
            EmailNotificationSetting::firstOrCreate(
                ['email_type' => $setting['email_type']],
                $setting
            );
        }
    }
}
