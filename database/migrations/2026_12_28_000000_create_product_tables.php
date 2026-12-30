<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('barcode', 64)->nullable()->index();
            $table->decimal('price', 10, 2);
            // Shakes, fresh juice, coffee: prepared at the gym, so no barcode and no stock.
            $table->boolean('made_in_house')->default(false);
            $table->integer('stock')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_sales', function (Blueprint $table): void {
            $table->id();
            $table->decimal('total', 10, 2);
            $table->string('payment_method', 20);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('product_sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            // Name and price as sold: later edits of the product do not rewrite history.
            $table->string('name');
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sale_items');
        Schema::dropIfExists('product_sales');
        Schema::dropIfExists('products');
    }
};
