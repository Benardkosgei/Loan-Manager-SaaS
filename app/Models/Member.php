<?php
namespace App\Models;

use App\Traits\Branch;
use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Member extends Model {
    use Notifiable, MultiTenant, Branch;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'members';
    protected $fillable = [
        'first_name',
        'last_name',
        'branch_id',
        'user_id',
        'status',
        'email',
        'country_code',
        'mobile',
        'business_name',
        'member_no',
        'national_id', // Direct column for M-PESA integration
        'gender',
        'city',
        'state',
        'zip',
        'address',
        'credit_source',
        'photo',
        'custom_fields',
        'group_id',
        'group_join_date',
        // 'tenant_id',  // usually set automatically by MultiTenant trait, so keep it out of fillable
    ];

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected static function booted() {
        static::addGlobalScope('status', function (Builder $builder) {
            return $builder->where('status', 1);
        });
    }

    public function getCreatedAtAttribute($value) {
        $date_format = get_date_format();
        $time_format = get_time_format();
        return \Carbon\Carbon::parse($value)->format("$date_format $time_format");
    }

    public function getNameAttribute() {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function branch() {
        return $this->belongsTo('App\Models\Branch', 'branch_id')->withDefault();
    }

    public function user() {
        return $this->belongsTo('App\Models\User', 'user_id')->withDefault();
    }

    public function loans() {
        return $this->hasMany('App\Models\Loan', 'borrower_id');
    }

    public function documents() {
        return $this->hasMany('App\Models\MemberDocument', 'member_id');
    }

    public function group() {
        return $this->belongsTo('App\Models\MemberGroup', 'group_id')->withDefault();
    }

    public function ledGroups() {
        return $this->hasMany('App\Models\MemberGroup', 'leader_id');
    }
}