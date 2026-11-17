<?php
namespace App\Imports;

use App\Models\Branch;
use App\Models\Member;
use App\Models\SavingsAccount;
use App\Models\SavingsProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

class MembersImport implements ToCollection, WithStartRow
{
    private $data;

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    /**
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        $branches      = Branch::all();
        $accountsTypes = SavingsProduct::where('auto_create', 1)->get();

       foreach ($rows as $row) {
            if ($row->filter()->isEmpty()) continue;
            if ($row[0] == '' || $row[1] == '' || $row[3] == '') continue;
        
            if ($row[2] != '' && !filter_var($row[2], FILTER_VALIDATE_EMAIL)) continue;
            if ($row[2] != '' && Member::where('email', $row[2])->exists()) continue;
            if (Member::where('member_no', $row[3])->exists()) continue;
        
            $branch = isset($row[13]) ? Branch::where('name', $row[13])->first() : null;
        
            try {
                $member                = new Member();
                $member->first_name    = $row[0];
                $member->last_name     = $row[1];
                $member->email         = $row[2];
                $member->member_no     = $row[3];
                $member->country_code  = $row[4];
                $member->mobile        = $row[5];
                $member->national_id   = $row[6] ?? null;
                $member->business_name = $row[7];
                $member->gender        = strtolower($row[8]);
                $member->city          = $row[9];
                $member->state         = $row[10];
                $member->zip           = $row[11];
                $member->address       = $row[12];
                $member->credit_source = $row[13] ?? null;
                $member->branch_id     = $branch->id ?? null;
                $member->status        = 1;
                $member->user_id       = auth()->id();
                $member->save();
        
                // 🔁 reload fresh auto-create savings products each iteration
                $accountsTypes = SavingsProduct::where('auto_create', 1)->get();
        
                foreach ($accountsTypes as $accountType) {
                    $savingsaccount                     = new SavingsAccount();
                    $savingsaccount->account_number     = $accountType->account_number_prefix . $accountType->starting_account_number;
                    $savingsaccount->member_id          = $member->id;
                    $savingsaccount->savings_product_id = $accountType->id;
                    $savingsaccount->status             = 1;
                    $savingsaccount->opening_balance    = 0;
                    $savingsaccount->description        = '';
                    $savingsaccount->created_user_id    = auth()->id();
                    $savingsaccount->save();
        
                    // Increment for next account number
                    $accountType->increment('starting_account_number');
                }
        
            } catch (\Throwable $e) {
                Log::error('Error importing member', [
                    'row' => $row,
                    'message' => $e->getMessage(),
                ]);
            }
        }

    }

    public function startRow(): int
    {
        return 2;
    }
}