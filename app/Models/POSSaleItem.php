<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class POSSaleItem extends Model
{
    use HasFactory;
    protected $guarded = [];
    
    public function sale() {
        return $this->belongsTo(POSSale::class, 'p_o_s_sale_id');
    }
    
    public function drug() {
        return $this->belongsTo(Drug::class);
    }
    
    public function lot() {
        return $this->belongsTo(Lot::class);
    }
}