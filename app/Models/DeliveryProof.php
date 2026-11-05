<?php

namespace App\Models;

use App\Enums\Delivery\ProofType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryProof extends Model
{
    protected $fillable = [
        'task_id', 'proof_type', 'signature_data', 'photos',
        'otp_code_hash', 'otp_verified', 'otp_verified_at',
        'recipient_name', 'recipient_id_number', 'recipient_id_image',
        'recipient_relation',
        'lat', 'lng', 'accuracy_m', 'captured_at',
        'status', 'verified_by', 'verified_at', 'rejection_reason',
        'integrity_hash',
    ];

    protected $casts = [
        'proof_type'      => ProofType::class,
        'photos'          => 'array',
        'otp_verified'    => 'boolean',
        'otp_verified_at' => 'datetime',
        'captured_at'     => 'datetime',
        'verified_at'     => 'datetime',
        'lat'             => 'decimal:7',
        'lng'             => 'decimal:7',
        'accuracy_m'      => 'integer',
    ];

    protected $hidden = [
        'otp_code_hash',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class, 'task_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeVerified($q)
    {
        return $q->where('status', 'verified');
    }

    public function scopePending($q)
    {
        return $q->where('status', 'pending');
    }

    public function isComplete(): bool
    {
        return match($this->proof_type) {
            ProofType::SIGNATURE       => !empty($this->signature_data),
            ProofType::PHOTO           => !empty($this->photos),
            ProofType::OTP             => $this->otp_verified,
            ProofType::ID_VERIFICATION => !empty($this->recipient_id_number) && !empty($this->recipient_id_image),
            ProofType::QR_SCAN         => !empty($this->signature_data),
            ProofType::NEIGHBOR        => !empty($this->signature_data) && !empty($this->photos) && $this->otp_verified,
            ProofType::COMPANY         => !empty($this->signature_data) && !empty($this->photos),
        };
    }
}