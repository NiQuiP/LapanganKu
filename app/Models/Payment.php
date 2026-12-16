<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasUuids;

    protected $table = 'payments';

    protected $fillable = ['booking_id', 'amount', 'method', 'provider', 'reference', 'status', 'paid_at', 'payment_details', 'payer_reference', 'verified_reference', 'instruction_digest', 'qris_image', 'snap_token'];

    protected $hidden = ['verified_reference', 'instruction_digest', 'qris_image', 'snap_token'];

    protected $casts = ['paid_at' => 'immutable_datetime'];

    public function requiresLegacyReconciliation(): bool
    {
        return $this->provider === 'manual' && $this->status === 'PENDING'
            && ($this->payment_details !== null || $this->payer_reference !== null);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
