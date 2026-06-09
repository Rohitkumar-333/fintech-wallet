<?php

use Database\Support\MigrationChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->decimal('price', 19, 4);
            $table->unsignedInteger('inventory_quantity')->default(0);
            $table->unsignedInteger('reserved_quantity')->default(0);
            $table->enum('status', ['active', 'inactive', 'archived'])->default('active');
            $table->timestamps();

            $table->index('status', 'products_status_index');
            $table->index(['status', 'inventory_quantity'], 'products_status_inventory_index');
        });

        MigrationChecks::mysql('ALTER TABLE products ADD CONSTRAINT products_price_non_negative CHECK (price >= 0)');
        MigrationChecks::mysql('ALTER TABLE products ADD CONSTRAINT products_inventory_non_negative CHECK (inventory_quantity >= 0)');
        MigrationChecks::mysql('ALTER TABLE products ADD CONSTRAINT products_reserved_non_negative CHECK (reserved_quantity >= 0)');
        MigrationChecks::mysql('ALTER TABLE products ADD CONSTRAINT products_reserved_lte_inventory CHECK (reserved_quantity <= inventory_quantity)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
