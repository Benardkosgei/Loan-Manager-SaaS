<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration extracts national_id from custom_fields JSON
     * and populates the national_id column for existing members.
     */
    public function up(): void
    {
        // Get all members with custom_fields
        $members = DB::table('members')
            ->whereNotNull('custom_fields')
            ->where('custom_fields', '!=', '')
            ->get();

        foreach ($members as $member) {
            $customFields = json_decode($member->custom_fields, true);
            
            if (is_array($customFields)) {
                // Try different possible keys for national ID
                $nationalId = null;
                
                // Check common variations
                if (isset($customFields['National ID Number']['field_value'])) {
                    $nationalId = $customFields['National ID Number']['field_value'];
                } elseif (isset($customFields['national_id']['field_value'])) {
                    $nationalId = $customFields['national_id']['field_value'];
                } elseif (isset($customFields['National ID']['field_value'])) {
                    $nationalId = $customFields['National ID']['field_value'];
                } elseif (isset($customFields['ID Number']['field_value'])) {
                    $nationalId = $customFields['ID Number']['field_value'];
                }
                
                // Update the member if national ID found and column is empty
                if ($nationalId && empty($member->national_id)) {
                    DB::table('members')
                        ->where('id', $member->id)
                        ->update(['national_id' => $nationalId]);
                    
                    echo "Migrated national_id for member {$member->id}: {$nationalId}\n";
                }
            }
        }
        
        echo "National ID migration completed.\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No need to reverse - data is preserved in custom_fields JSON
        echo "No reverse action needed - data preserved in custom_fields.\n";
    }
};
