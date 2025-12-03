<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskAnalysis extends Model
{
    use HasFactory;

    protected $table = 'risk_analysis';

    protected $fillable = [
        'ip_address',
        'user_agent',
        'risk_score',
        'last_activity',
        'total_requests',
        'failed_attempts',
        'is_blocked',
        'block_reason',
        'block_expires_at',
        'country',
        'region',
        'city',
        'is_proxy',
        'is_vpn',
        'is_datacenter',
        'user_id'
    ];

    protected $casts = [
        'last_activity' => 'datetime',
        'block_expires_at' => 'datetime',
        'risk_score' => 'integer',
        'total_requests' => 'integer',
        'failed_attempts' => 'integer',
        'is_blocked' => 'boolean',
        'is_proxy' => 'boolean',
        'is_vpn' => 'boolean',
        'is_datacenter' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActiveBlock($query)
    {
        return $query->where('is_blocked', true)
                    ->where(function($q) {
                        $q->whereNull('block_expires_at')
                          ->orWhere('block_expires_at', '>', now());
                    });
    }
}