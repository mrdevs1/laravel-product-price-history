# Laravel Product Price History

A lightweight Laravel service for tracking product price changes.

It stores the current product price and maintains a historical record whenever the price is created or updated.

## Features

- Store product prices by SKU.
- Track previous and new prices.
- Store currency codes.
- Record the time of every price change.
- Avoid creating history records when the price remains unchanged.
- Use database transactions and row-level locking.
- Retrieve price change history for a product.

## Requirements

- PHP 8.3 or later
- Laravel 13.x
- A configured Laravel database connection

## Installation

Copy the files into their corresponding directories.

Run the migration:

```bash
php artisan migrate
```

## Create or Update a Product Price

```php
use App\Services\ProductPriceHistoryService;

$service = app(ProductPriceHistoryService::class);

$service->updatePrice(
    sku: 'SHOE-001',
    price: '2160.00',
    currency: 'BDT'
);
```

The first call creates the product price and records its initial price.

Calling the method again with a different price updates the current price and records the change.

## Retrieve Current Price

```php
$price = $service->currentPrice('SHOE-001');
```

The result contains the SKU, price, and currency.

## Retrieve Price History

```php
$history = $service->history('SHOE-001');
```

History is returned in newest-first order.

Each record contains:

- Previous price
- New price
- Currency
- Change timestamp

## Validation

The service accepts non-negative decimal prices with up to two decimal places and three-letter currency codes.

Invalid values throw `InvalidArgumentException`.

Unknown SKUs throw `Illuminate\Database\Eloquent\ModelNotFoundException`.

## Running Tests

```bash
php artisan test --filter=ProductPriceHistoryTest
```

## Important Notes

- SKUs must be unique.
- Prices are stored as decimal values, not floating-point values.
- Every successful price change is recorded in the same database transaction.
- The service does not manage product descriptions, inventory, discounts, or orders.
- The service does not automatically detect changes made outside this service. Use this service for price updates that need history tracking.

## License

MIT
