<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_sale_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            // Signed: pieces that came in are positive, pieces that left are negative.
            $table->integer('quantity');
            // Empty for drinks made at the gym, which have no stock.
            $table->integer('stock_after')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
            $table->index(['type', 'created_at']);
        });

        // Products counted before this table existed start their history here.
        DB::table('stock_movements')->insertUsing(
            ['product_id', 'type', 'quantity', 'stock_after', 'created_at'],
            DB::table('products')
                ->where('stock', '!=', 0)
                ->selectRaw("id, 'initial', stock, stock, ?", [now()]),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
