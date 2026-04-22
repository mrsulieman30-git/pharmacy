<?php
$dir = __DIR__ . '/database/migrations/';
$files = scandir($dir);

$schemas = [
    'create_categories_table' => <<<PHP
            \$table->id();
            \$table->string('name');
            \$table->text('description')->nullable();
            \$table->boolean('is_active')->default(true);
            \$table->timestamps();
PHP,

    'create_drugs_table' => <<<PHP
            \$table->id();
            \$table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
            \$table->string('name');
            \$table->string('generic_name')->nullable();
            \$table->string('brand')->nullable();
            \$table->string('manufacturer')->nullable();
            \$table->string('type')->nullable(); // tablet, syrup, injection
            \$table->text('description')->nullable();
            \$table->text('ai_leaflet_text')->nullable();
            \$table->string('barcode')->nullable()->unique();
            \$table->string('image_path')->nullable();
            \$table->boolean('rx_required')->default(false);
            \$table->boolean('is_active')->default(true);
            \$table->timestamps();
PHP,

    'create_lots_table' => <<<PHP
            \$table->id();
            \$table->foreignId('drug_id')->constrained('drugs')->onDelete('cascade');
            \$table->string('batch_number');
            \$table->date('manufacturing_date')->nullable();
            \$table->date('expiry_date');
            \$table->boolean('is_active')->default(true);
            \$table->timestamps();
PHP,

    'create_inventories_table' => <<<PHP
            \$table->id();
            \$table->foreignId('lot_id')->constrained('lots')->onDelete('cascade');
            \$table->integer('quantity')->default(0);
            \$table->decimal('unit_cost', 10, 2)->default(0);
            \$table->decimal('unit_price', 10, 2)->default(0);
            \$table->string('location_shelf')->nullable();
            \$table->timestamps();
PHP,

    'create_suppliers_table' => <<<PHP
            \$table->id();
            \$table->string('name');
            \$table->string('contact_person')->nullable();
            \$table->string('phone')->nullable();
            \$table->string('email')->nullable();
            \$table->text('address')->nullable();
            \$table->timestamps();
PHP,

    'create_purchase_orders_table' => <<<PHP
            \$table->id();
            \$table->foreignId('supplier_id')->constrained('suppliers')->onDelete('cascade');
            \$table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            \$table->string('status')->default('pending'); // pending, completed, cancelled
            \$table->decimal('total_amount', 12, 2)->default(0);
            \$table->text('notes')->nullable();
            \$table->timestamps();
PHP,

    'create_purchase_order_items_table' => <<<PHP
            \$table->id();
            \$table->foreignId('purchase_order_id')->constrained('purchase_orders')->onDelete('cascade');
            \$table->foreignId('drug_id')->constrained('drugs')->onDelete('cascade');
            \$table->foreignId('lot_id')->nullable()->constrained('lots')->onDelete('set null');
            \$table->integer('quantity');
            \$table->decimal('unit_cost', 10, 2);
            \$table->timestamps();
PHP,

    'create_p_o_s_sales_table' => <<<PHP
            \$table->id();
            \$table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null'); // pharmacist
            \$table->string('customer_name')->nullable();
            \$table->string('customer_phone')->nullable();
            \$table->decimal('subtotal', 12, 2)->default(0);
            \$table->decimal('discount', 12, 2)->default(0);
            \$table->decimal('tax', 12, 2)->default(0);
            \$table->decimal('total_amount', 12, 2)->default(0);
            \$table->string('payment_method')->default('cash');
            \$table->string('status')->default('completed'); // completed, refunded
            \$table->timestamps();
PHP,

    'create_p_o_s_sale_items_table' => <<<PHP
            \$table->id();
            \$table->foreignId('p_o_s_sale_id')->constrained('p_o_s_sales')->onDelete('cascade');
            \$table->foreignId('drug_id')->constrained('drugs')->onDelete('cascade');
            \$table->foreignId('lot_id')->nullable()->constrained('lots')->onDelete('set null');
            \$table->integer('quantity');
            \$table->decimal('unit_price', 10, 2);
            \$table->decimal('total_price', 10, 2);
            \$table->timestamps();
PHP,

    'create_online_orders_table' => <<<PHP
            \$table->id();
            \$table->string('customer_name')->nullable();
            \$table->string('customer_phone')->nullable();
            \$table->string('customer_address')->nullable();
            \$table->string('prescription_image_path')->nullable();
            \$table->text('ai_prescription_text')->nullable();
            \$table->string('status')->default('pending'); // pending, approved, preparing, out_for_delivery, delivered, cancelled
            \$table->decimal('total_amount', 12, 2)->default(0);
            \$table->text('notes')->nullable();
            \$table->timestamps();
PHP,

    'create_print_templates_table' => <<<PHP
            \$table->id();
            \$table->string('name');
            \$table->string('format'); // thermal_80, thermal_58, a4, a5, a6
            \$table->boolean('include_logo')->default(true);
            \$table->boolean('include_instructions')->default(true);
            \$table->text('header_text')->nullable();
            \$table->text('footer_text')->nullable();
            \$table->boolean('is_active')->default(true);
            \$table->timestamps();
PHP,
];

foreach ($files as $file) {
    if (str_ends_with($file, '.php')) {
        foreach ($schemas as $key => $schema) {
            if (str_contains($file, $key)) {
                $content = file_get_contents($dir . $file);
                // Replace up to the first timestamps() or id()
                $content = preg_replace('/\\$table->id\(\);.*?\\$table->timestamps\(\);/s', $schema, $content);
                file_put_contents($dir . $file, $content);
                echo "Updated \$file\\n";
            }
        }
    }
}
