
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_prices', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 100)->unique();
            $table->decimal('price', 12, 2);
            $table->char('currency', 3);
            $table->timestamps();
        });

        Schema::create('product_price_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_price_id')
                ->constrained('product_prices')
                ->cascadeOnDelete();

            $table->decimal('old_price', 12, 2)->nullable();
            $table->decimal('new_price', 12, 2);
            $table->char('currency', 3);
            $table->timestamp('changed_at');

            $table->timestamps();

            $table->index(['product_price_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_price_histories');
        Schema::dropIfExists('product_prices');
    }
};
