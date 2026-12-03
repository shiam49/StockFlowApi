<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderLine;
use Makamay\StockFlow\Domain\Shared\Money;

/**
 * The JSON shape of an order in API responses. Amounts are in minor units
 * (cents); the time is in UTC, ISO 8601.
 */
final class OrderResponse
{
    /**
     * @return array{
     *     id: string,
     *     customerId: string,
     *     status: string,
     *     currency: string,
     *     createdAt: string,
     *     cancelReason: string|null,
     *     lines: list<array{productId: string, quantity: int, unitPrice: array{amount: int, currency: string}, total: array{amount: int, currency: string}}>,
     *     total: array{amount: int, currency: string},
     * }
     */
    public static function fromOrder(Order $order): array
    {
        return [
            'id' => $order->id()->value,
            'customerId' => $order->customer()->id()->value,
            'status' => $order->status()->value,
            'currency' => $order->currency(),
            'createdAt' => $order->createdAt()->format(DATE_ATOM),
            'cancelReason' => $order->cancelReason(),
            'lines' => array_map(
                static fn(OrderLine $line): array => [
                    'productId' => $line->product()->id()->value,
                    'quantity' => $line->quantity(),
                    'unitPrice' => self::money($line->unitPrice()),
                    'total' => self::money($line->total()),
                ],
                $order->lines(),
            ),
            'total' => self::money($order->total()),
        ];
    }

    /**
     * @return array{amount: int, currency: string}
     */
    private static function money(Money $money): array
    {
        return ['amount' => $money->amount, 'currency' => $money->currency];
    }
}
