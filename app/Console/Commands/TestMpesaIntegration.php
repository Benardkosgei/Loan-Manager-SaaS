<?php

namespace App\Console\Commands;

use App\Models\Member;
use App\Models\MpesaTransaction;
use App\Models\Loan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestMpesaIntegration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mpesa:test {action=check}
                            {--tenant= : Tenant ID to check}
                            {--national-id= : National ID to test}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test M-PESA integration setup and data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');

        switch ($action) {
            case 'check':
                $this->checkSetup();
                break;
            case 'member':
                $this->testMemberLookup();
                break;
            case 'migrate':
                $this->migrateNationalIds();
                break;
            case 'stats':
                $this->showStats();
                break;
            default:
                $this->error("Unknown action: {$action}");
                $this->info("Available actions: check, member, migrate, stats");
        }

        return 0;
    }

    /**
     * Check M-PESA integration setup
     */
    protected function checkSetup()
    {
        $this->info("🔍 Checking M-PESA Integration Setup...\n");

        // Check environment variables
        $this->info("1. Environment Configuration:");
        $consumerKey = env('MPESA_CONSUMER_KEY');
        $consumerSecret = env('MPESA_CONSUMER_SECRET');
        $environment = env('MPESA_ENVIRONMENT', 'sandbox');

        if ($consumerKey && $consumerKey !== 'your_consumer_key_here') {
            $this->info("   ✅ MPESA_CONSUMER_KEY configured");
        } else {
            $this->warn("   ⚠️  MPESA_CONSUMER_KEY not configured");
        }

        if ($consumerSecret && $consumerSecret !== 'your_consumer_secret_here') {
            $this->info("   ✅ MPESA_CONSUMER_SECRET configured");
        } else {
            $this->warn("   ⚠️  MPESA_CONSUMER_SECRET not configured");
        }

        $this->info("   📍 Environment: {$environment}");

        // Check database schema
        $this->info("\n2. Database Schema:");
        
        if (DB::getSchemaBuilder()->hasColumn('members', 'national_id')) {
            $this->info("   ✅ members.national_id column exists");
            
            // Check index
            $indexes = DB::select("SHOW INDEX FROM members WHERE Column_name = 'national_id'");
            if (count($indexes) > 0) {
                $this->info("   ✅ national_id is indexed");
            } else {
                $this->warn("   ⚠️  national_id is not indexed (may be slow)");
            }
        } else {
            $this->error("   ❌ members.national_id column missing!");
        }

        if (DB::getSchemaBuilder()->hasTable('mpesa_transactions')) {
            $this->info("   ✅ mpesa_transactions table exists");
        } else {
            $this->error("   ❌ mpesa_transactions table missing!");
        }

        // Check data
        $this->info("\n3. Data Status:");
        
        $totalMembers = Member::withoutGlobalScopes()->count();
        $membersWithNationalId = Member::withoutGlobalScopes()
            ->whereNotNull('national_id')
            ->where('national_id', '!=', '')
            ->count();
        
        $this->info("   📊 Total members: {$totalMembers}");
        $this->info("   📊 Members with national_id: {$membersWithNationalId}");
        
        if ($totalMembers > 0) {
            $percentage = round(($membersWithNationalId / $totalMembers) * 100, 2);
            $this->info("   📊 Coverage: {$percentage}%");
            
            if ($percentage < 100) {
                $this->warn("   ⚠️  Some members missing national_id - run: php artisan mpesa:test migrate");
            }
        }

        $transactionCount = MpesaTransaction::count();
        $this->info("   📊 M-PESA transactions recorded: {$transactionCount}");

        // Check tenant shortcodes
        $this->info("\n4. Tenant Configuration:");
        $tenantShortcodes = DB::table('tenant_settings')
            ->where('name', 'tenant_shortcode')
            ->get();
        
        if ($tenantShortcodes->count() > 0) {
            $this->info("   ✅ {$tenantShortcodes->count()} tenant(s) configured with shortcodes:");
            foreach ($tenantShortcodes as $setting) {
                $this->info("      - Tenant {$setting->tenant_id}: {$setting->value}");
            }
        } else {
            $this->warn("   ⚠️  No tenant shortcodes configured");
            $this->info("      Add via: INSERT INTO tenant_settings (tenant_id, name, value) VALUES (1, 'tenant_shortcode', 'YOUR_SHORTCODE');");
        }

        $this->info("\n✅ Setup check complete!");
    }

    /**
     * Test member lookup by national ID
     */
    protected function testMemberLookup()
    {
        $nationalId = $this->option('national-id');
        $tenantId = $this->option('tenant');

        if (!$nationalId) {
            $nationalId = $this->ask('Enter national ID to test');
        }

        if (!$tenantId) {
            $tenantId = $this->ask('Enter tenant ID (or press enter for all)');
        }

        $this->info("🔍 Searching for member with national_id: {$nationalId}");

        $query = Member::withoutGlobalScopes()
            ->where('national_id', $nationalId);

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $member = $query->first();

        if ($member) {
            $this->info("✅ Member found!");
            $this->table(
                ['Field', 'Value'],
                [
                    ['ID', $member->id],
                    ['Name', $member->first_name . ' ' . $member->last_name],
                    ['Member No', $member->member_no],
                    ['National ID', $member->national_id],
                    ['Mobile', $member->country_code . $member->mobile],
                    ['Email', $member->email],
                    ['Tenant ID', $member->tenant_id],
                    ['Status', $member->status == 1 ? 'Active' : 'Inactive'],
                ]
            );

            // Check for active loans
            $loans = Loan::where('borrower_id', $member->id)
                ->where('status', 1)
                ->get();

            if ($loans->count() > 0) {
                $this->info("\n💰 Active Loans: {$loans->count()}");
                foreach ($loans as $loan) {
                    $this->info("   - Loan #{$loan->loan_id}: Balance " . 
                        ($loan->total_payable - ($loan->total_paid ?? 0)));
                }
            } else {
                $this->warn("\n⚠️  No active loans found for this member");
            }
        } else {
            $this->error("❌ Member not found!");
            
            // Check if it exists in JSON
            $this->info("\n🔍 Checking custom_fields JSON...");
            $membersWithJson = Member::withoutGlobalScopes()
                ->whereNotNull('custom_fields')
                ->get()
                ->filter(function($m) use ($nationalId) {
                    $customFields = json_decode($m->custom_fields, true);
                    if (is_array($customFields)) {
                        foreach ($customFields as $field) {
                            if (isset($field['field_value']) && $field['field_value'] == $nationalId) {
                                return true;
                            }
                        }
                    }
                    return false;
                });

            if ($membersWithJson->count() > 0) {
                $this->warn("⚠️  Found in JSON custom_fields but not in national_id column!");
                $this->info("   Run: php artisan mpesa:test migrate");
            }
        }
    }

    /**
     * Migrate national IDs from JSON to column
     */
    protected function migrateNationalIds()
    {
        $this->info("🔄 Migrating national IDs from JSON to column...\n");

        $members = Member::withoutGlobalScopes()
            ->whereNotNull('custom_fields')
            ->where('custom_fields', '!=', '')
            ->get();

        $migrated = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($members as $member) {
            // Skip if already has national_id
            if (!empty($member->national_id)) {
                $skipped++;
                continue;
            }

            $customFields = json_decode($member->custom_fields, true);
            
            if (is_array($customFields)) {
                $nationalId = null;
                
                // Try different possible keys
                foreach ($customFields as $key => $field) {
                    if (stripos($key, 'national') !== false || 
                        stripos($key, 'id number') !== false) {
                        if (isset($field['field_value']) && !empty($field['field_value'])) {
                            $nationalId = $field['field_value'];
                            break;
                        }
                    }
                }
                
                if ($nationalId) {
                    try {
                        $member->national_id = $nationalId;
                        $member->save();
                        $migrated++;
                        $this->info("✅ Migrated member {$member->id}: {$nationalId}");
                    } catch (\Exception $e) {
                        $errors++;
                        $this->error("❌ Error migrating member {$member->id}: " . $e->getMessage());
                    }
                }
            }
        }

        $this->info("\n📊 Migration Summary:");
        $this->info("   ✅ Migrated: {$migrated}");
        $this->info("   ⏭️  Skipped (already set): {$skipped}");
        if ($errors > 0) {
            $this->error("   ❌ Errors: {$errors}");
        }
    }

    /**
     * Show M-PESA statistics
     */
    protected function showStats()
    {
        $this->info("📊 M-PESA Integration Statistics\n");

        // Transaction stats
        $totalTransactions = MpesaTransaction::count();
        $totalAmount = MpesaTransaction::sum('trans_amount');
        
        $this->info("Transactions:");
        $this->info("   Total: {$totalTransactions}");
        $this->info("   Total Amount: KES " . number_format($totalAmount, 2));

        if ($totalTransactions > 0) {
            $avgAmount = $totalAmount / $totalTransactions;
            $this->info("   Average: KES " . number_format($avgAmount, 2));

            // Recent transactions
            $recent = MpesaTransaction::orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            $this->info("\nRecent Transactions:");
            $this->table(
                ['Date', 'Trans ID', 'Amount', 'National ID', 'Phone'],
                $recent->map(function($t) {
                    return [
                        $t->created_at->format('Y-m-d H:i'),
                        substr($t->trans_id, 0, 15) . '...',
                        'KES ' . number_format($t->trans_amount, 2),
                        $t->bill_ref_number,
                        $t->msisdn,
                    ];
                })
            );
        }

        // Member stats
        $this->info("\nMember Coverage:");
        $totalMembers = Member::withoutGlobalScopes()->count();
        $withNationalId = Member::withoutGlobalScopes()
            ->whereNotNull('national_id')
            ->where('national_id', '!=', '')
            ->count();
        
        if ($totalMembers > 0) {
            $percentage = round(($withNationalId / $totalMembers) * 100, 2);
            $this->info("   {$withNationalId} / {$totalMembers} members ({$percentage}%)");
        }
    }
}
