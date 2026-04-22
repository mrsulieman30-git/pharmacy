<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasFactory;
    protected $guarded = [];
    
    public function purchaseOrder() {
        return $this->belongsTo(PurchaseOrder::class);
    }
    
    public function drug() {
        return $this->belongsTo(Drug::class);
    }
    
    public function lot() {
        return $this->belongsTo(Lot::class);
    }
}