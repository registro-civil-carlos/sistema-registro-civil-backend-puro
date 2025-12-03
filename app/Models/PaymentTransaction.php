<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaymentTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'document_type',
        'record_id',
        'amount',
        'payment_method',
        'email_destination',
        'status',
        'qr_code',
        'payment_code',
        'download_token',
        'expires_at',
        'completed_at',
        'download_token_used_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expires_at' => 'datetime',
        'completed_at' => 'datetime',
        'download_token_used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending' && now()->isAfter($this->expires_at);
    }

    public function markAsCompleted()
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
            'download_token' => Str::random(64),
        ]);
    }

    public function markAsExpired()
    {
        $this->update(['status' => 'expired']);
    }

    public static function generatePaymentCode(): string
    {
        do {
            $code = strtoupper(Str::random(12));
        } while (self::where('payment_code', $code)->exists());

        return $code;
    }
}
