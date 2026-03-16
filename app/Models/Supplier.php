<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'person_id',
        'supplier_code',
        'company_name',
        'tax_id',
        'payment_terms',
        'whatsapp_number',
        'balance',
        'status',
    ];

    public function getEffectiveWhatsappNumber(): ?string
    {
        if (!empty($this->whatsapp_number)) {
            return $this->whatsapp_number;
        }
        return $this->person?->whatsapp_number ?? $this->person?->phone;
    }

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }
}




