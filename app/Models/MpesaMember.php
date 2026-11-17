<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use App\Traits\MultiTenant; // <-- Import your trait

class MpesaMember extends Model
{
    use HasFactory, Notifiable, MultiTenant; // <-- Apply trait here

    // Specify the table associated with the MpesaMember model
    protected $table = 'members';

    // Specify the primary key of the table
    protected $primaryKey = 'id';

    // Allow mass assignment for these attributes
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'national_id',
        'country_code',
        'mobile',
        'branch_id',
        'user_id',
        'status',
        'member_no',
        'gender',
        'city',
        'state',
        'zip',
        'address',
        'credit_source',
        'photo',
        'custom_fields',
        'tenant_id',
        'created_at',
        'updated_at',
    ];

    // Relationship: a member belongs to a branch
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // Scope for active members
    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    // Get National ID - now from direct column (fallback to JSON for legacy data)
    public function getNationalId()
    {
        // First check direct column
        if (!empty($this->national_id)) {
            return $this->national_id;
        }
        
        // Fallback to JSON field for legacy data
        $customFields = json_decode($this->custom_fields, true);
        return $customFields['National ID Number']['field_value'] ?? null;
    }
}
