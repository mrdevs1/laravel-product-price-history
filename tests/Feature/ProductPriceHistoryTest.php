<?php

namespace Tests\Feature;

use App\Services\ProductPriceHistoryService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class ProductPriceHistoryTest extends TestCase
{
    use RefreshDatabase;

    private ProductPriceHistoryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ProductPriceHistoryService::class);
    }

    public function test_it_creates_a_product_price_and_initial_history(): void
    {
        $this->service->updatePrice('SHOE-001', '2160', 'BDT');

        $this->assertDatabaseHas('product_prices', [
            'sku' => 'SHOE-001',
            'price' => '2160.00',
            'currency' => 'BDT',
        ]);

        $this->assertDatabaseHas('product_price_histories', [
            'old_price' => null,
            'new_price' => '2160.00',
            'currency' => 'BDT',
        ]);
    }

    public function test_it_records_a_price_change(): void
    {
        $this->service->updatePrice('SHOE-001', '2160');

        $this->service->updatePrice('SHOE-001', '1990');

        $this->assertDatabaseHas('product_price_histories', [
            'old_price' => '2160.00',
            'new_price' => '1990.00',
            'currency' => 'BDT',
        ]);

        $this->assertSame(
            '1990.00',
            $this->service->currentPrice('SHOE-001')->price
        );
    }

    public function test_it_does_not_record_an_unchanged_price(): void
    {
        $this->service->updatePrice('SHOE-001', '2160');
        $this->service->updatePrice('SHOE-001', '2160.00');

        $this->assertDatabaseCount('product_price_histories', 1);
    }

    public function test_it_records_a_currency_change(): void
    {
        $this->service->updatePrice('SHOE-001', '2160', 'BDT');
        $this->service->updatePrice('SHOE-001', '2160', 'USD');

        $this->assertDatabaseHas('product_price_histories', [
            'old_price' => '2160.00',
            'new_price' => '2160.00',
            'currency' => 'USD',
        ]);
    }

    public function test_it_returns_price_history_newest_first(): void
    {
        $this->service->updatePrice('SHOE-001', '2160');
        $this->service->updatePrice('SHOE-001', '1990');
        $this->service->updatePrice('SHOE-001', '1850');

        $history = $this->service->history('SHOE-001');

        $this->assertCount(3, $history);
        $this->assertSame('1850.00', $history[0]->new_price);
        $this->assertSame('1990.00', $history[1]->new_price);
        $this->assertSame('2160.00', $history[2]->new_price);
    }

    public function test_it_rejects_invalid_price_values(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->updatePrice('SHOE-001', '-100');
    }

    public function test_it_rejects_more_than_two_decimal_places(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->updatePrice('SHOE-001', '100.123');
    }

    public function test_it_rejects_an_invalid_currency_code(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->updatePrice('SHOE-001', '100', 'BDT1');
    }

    public function test_it_throws_when_current_price_does_not_exist(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->currentPrice('UNKNOWN-SKU');
    }

    public function test_it_throws_when_history_does_not_exist(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->history('UNKNOWN-SKU');
    }
}
