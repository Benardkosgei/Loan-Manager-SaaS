<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\MultiTenant; // ✅ use your existing tenant trait

class EmailSMSTemplate extends Model
{
    use HasFactory, MultiTenant;

    protected $table = 'email_sms_templates';

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'subject',
        'email_body',
        'sms_body',
        'notification_body',
        'shortcode',
        'email_status',
        'sms_status',
        'notification_status',
        'template_mode'
    ];
}
