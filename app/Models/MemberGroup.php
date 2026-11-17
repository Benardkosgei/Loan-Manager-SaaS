<?php

namespace App\Models;

use App\Traits\Branch;
use App\Traits\MultiTenant;
use App\Models\User;
use App\Models\Member;
use Illuminate\Database\Eloquent\Model;

class MemberGroup extends Model
{
    use MultiTenant, Branch;

    protected $table = 'member_groups';

    protected $fillable = [
        'name',
        'group_code',
        'leader_id',
        'description',
        'formation_date',
        'meeting_frequency',
        'meeting_day',
        'meeting_time',
        'meeting_location',
        'status',
        'tenant_id',
        'branch_id',
        'created_user_id',
        'updated_user_id',
    ];

    protected $casts = [
        'formation_date' => 'date',
    ];

    /**
     * Get the group leader
     */
    public function leader()
    {
        return $this->belongsTo(Member::class, 'leader_id')->withDefault();
    }

    /**
     * Get all members in this group
     */
    public function members()
    {
        return $this->hasMany(Member::class, 'group_id');
    }

    /**
     * Get the branch this group belongs to
     */
    public function branch()
    {
        return $this->belongsTo('App\Models\Branch', 'branch_id')->withDefault();
    }

    /**
     * Get the user who created this group
     */
    public function createdBy()
    {
        return $this->belongsTo('App\Models\User', 'created_user_id')->withDefault();
    }

    /**
     * Get member count
     */
    public function getMemberCountAttribute()
    {
        return $this->members()->count();
    }

    /**
     * Format formation date
     */
    public function getFormationDateAttribute($value)
    {
        if ($value) {
            $date_format = get_date_format();
            return \Carbon\Carbon::parse($value)->format($date_format);
        }
        return null;
    }

    /**
     * Format created at
     */
    public function getCreatedAtAttribute($value)
    {
        $date_format = get_date_format();
        $time_format = get_time_format();
        return \Carbon\Carbon::parse($value)->format("$date_format $time_format");
    }
}
