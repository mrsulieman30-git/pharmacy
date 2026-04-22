<?php

$dir = __DIR__ . '/app/Models/';

$models = [
    'Category' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function drugs() {
        return \$this->hasMany(Drug::class);
    }
}
PHP,

    'Drug' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Drug extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function category() {
        return \$this->belongsTo(Category::class);
    }
    
    public function lots() {
        return \$this->hasMany(Lot::class);
    }
}
PHP,

    'Lot' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lot extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function drug() {
        return \$this->belongsTo(Drug::class);
    }
    
    public function inventory() {
        return \$this->hasOne(Inventory::class);
    }
}
PHP,

    'Inventory' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function lot() {
        return \$this->belongsTo(Lot::class);
    }
}
PHP,

    'Supplier' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function purchaseOrders() {
        return \$this->hasMany(PurchaseOrder::class);
    }
}
PHP,

    'PurchaseOrder' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function supplier() {
        return \$this->belongsTo(Supplier::class);
    }
    
    public function items() {
        return \$this->hasMany(PurchaseOrderItem::class);
    }
    
    public function user() {
        return \$this->belongsTo(User::class);
    }
}
PHP,

    'PurchaseOrderItem' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function purchaseOrder() {
        return \$this->belongsTo(PurchaseOrder::class);
    }
    
    public function drug() {
        return \$this->belongsTo(Drug::class);
    }
    
    public function lot() {
        return \$this->belongsTo(Lot::class);
    }
}
PHP,

    'POSSale' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class POSSale extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function user() {
        return \$this->belongsTo(User::class);
    }
    
    public function items() {
        return \$this->hasMany(POSSaleItem::class);
    }
}
PHP,

    'POSSaleItem' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class POSSaleItem extends Model
{
    use HasFactory;
    protected \$guarded = [];
    
    public function sale() {
        return \$this->belongsTo(POSSale::class, 'p_o_s_sale_id');
    }
    
    public function drug() {
        return \$this->belongsTo(Drug::class);
    }
    
    public function lot() {
        return \$this->belongsTo(Lot::class);
    }
}
PHP,

    'OnlineOrder' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineOrder extends Model
{
    use HasFactory;
    protected \$guarded = [];
}
PHP,

    'PrintTemplate' => <<<PHP
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrintTemplate extends Model
{
    use HasFactory;
    protected \$guarded = [];
}
PHP
];

foreach($models as $name => $content) {
    file_put_contents($dir . $name . '.php', $content);
    echo "Updated $name.php\n";
}

