
<?php

namespace App\Services;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProductPriceHistoryService
{
    public function updatePrice(
        string $sku,
        string $price,
        string $currency = 'BDT'
    ): void {
        $sku = trim($sku);
        $price = $this->normalizePrice($price);
        $currency = strtoupper(trim($currency));

        if ($sku === '' || strlen($sku) > 100) {
            throw new InvalidArgumentException(
                'SKU must contain between 1 and 100 characters.'
            );
        }

        if (! preg_match('/\A[A-Z]{3}\z/', $currency)) {
            throw new InvalidArgumentException(
                'Currency must be a three-letter code.'
            );
        }

        DB::transaction(function () use ($sku, $price, $currency) {
            $now = now();

            $inserted = DB::table('product_prices')->insertOrIgnore([
                'sku' => $sku,
                'price' => $price,
                'currency' => $currency,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $product = DB::table('product_prices')
                ->where('sku', $sku)
                ->lockForUpdate()
                ->first();

            if (! $product) {
                throw new ModelNotFoundException(
                    'Unable to retrieve product price.'
                );
            }

            if ($inserted > 0) {
                DB::table('product_price_histories')->insert([
                    'product_price_id' => $product->id,
                    'old_price' => null,
                    'new_price' => $price,
                    'currency' => $currency,
                    'changed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return;
            }

            if (
                $product->price === $price
                && $product->currency === $currency
            ) {
                return;
            }

            DB::table('product_price_histories')->insert([
                'product_price_id' => $product->id,
                'old_price' => $product->price,
                'new_price' => $price,
                'currency' => $currency,
                'changed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('product_prices')
                ->where('id', $product->id)
                ->update([
                    'price' => $price,
                    'currency' => $currency,
                    'updated_at' => $now,
                ]);
        }, attempts: 3);
    }

    public function currentPrice(string $sku): object
    {
        $product = DB::table('product_prices')
            ->where('sku', trim($sku))
            ->first();

        if (! $product) {
            throw new ModelNotFoundException(
                'Product price not found.'
            );
        }

        return $product;
    }

    public function history(string $sku): Collection
    {
        $product = DB::table('product_prices')
            ->where('sku', trim($sku))
            ->first();

        if (! $product) {
            throw new ModelNotFoundException(
                'Product price not found.'
            );
        }

        return DB::table('product_price_histories')
            ->where('product_price_id', $product->id)
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->get();
    }

    private function normalizePrice(string $price): string
    {
        if (! preg_match('/\A(\d{1,10})(?:\.(\d{1,2}))?\z/', $price, $matches)) {
            throw new InvalidArgumentException(
                'Price must be a non-negative decimal with up to two decimal places.'
            );
        }

        return $matches[1] . '.' . str_pad(
            $matches[2] ?? '',
            2,
            '0'
        );
    }
}
