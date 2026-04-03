<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LabResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'lab_order_id',       // Grouping ID (Accession)
        'order_item_id',      // Link to specific billing item
        'lab_test_id',        // Specific test definition
        'result_value',       // The actual text displayed
        'result_numeric',     // For graphing (nullable)
        'flag',               // Normal, High, Low, Critical
        'units',              // Snapshot of units at time of result
        'reference_range',    // Snapshot of range used
        'notes',
        'entered_by_user_id',
        'verified_by_user_id',
        'verified_at',
        'printed_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'printed_at' => 'datetime',
        'result_numeric' => 'float',
    ];

    public function labOrder()
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function test()
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'entered_by_user_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    /**
     * Aliases for Patient Portal compatibility
     */
    public function labTest()
    {
        return $this->test();
    }

    public function verifiedBy()
    {
        return $this->verifier();
    }
}
