<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Http\Api\Pagination\Cursor;
use Makamay\StockFlow\Http\Api\Request\ListOrdersRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ListOrdersRequestTest extends TestCase
{
    #[Test]
    public function without_parameters_it_reads_the_first_page_of_20_unfiltered(): void
    {
        $request = ListOrdersRequest::fromQueryParams([]);

        self::assertNull($request->filter->customerId);
        self::assertNull($request->filter->status);
        self::assertSame(20, $request->limit);
        self::assertNull($request->before);
    }

    #[Test]
    public function it_reads_the_filters_the_limit_and_the_position_in_the_cursor(): void
    {
        $customerId = CustomerId::generate()->value;
        $orderId = OrderId::generate()->value;

        $request = ListOrdersRequest::fromQueryParams([
            'customerId' => $customerId,
            'status' => 'paid',
            'limit' => '5',
            'cursor' => Cursor::encode($orderId),
        ]);

        self::assertSame($customerId, $request->filter->customerId?->value);
        self::assertSame(OrderStatus::Paid, $request->filter->status);
        self::assertSame(5, $request->limit);
        self::assertSame($orderId, $request->before?->value);
    }

    /**
     * @param array<string, mixed>        $query
     * @param array<string, list<string>> $expectedErrors
     */
    #[Test]
    #[DataProvider('invalidQueries')]
    public function it_reports_invalid_values(array $query, array $expectedErrors): void
    {
        try {
            ListOrdersRequest::fromQueryParams($query);
            self::fail('Expected a ValidationException.');
        } catch (ValidationException $exception) {
            self::assertSame('The query parameters are invalid.', $exception->getMessage());
            self::assertSame($expectedErrors, $exception->errors());
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, list<string>>}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'customer ID not a UUID' => [['customerId' => 'abc'], ['customerId' => ['"abc" is not a valid customer ID.']]];
        yield 'unknown status' => [
            ['status' => 'lost'],
            ['status' => ['"lost" is not a valid status. Use one of: draft, placed, paid, shipped, cancelled.']],
        ];
        yield 'limit=0' => [['limit' => '0'], ['limit' => ['This field must be between 1 and 100.']]];
        yield 'cursor of something else' => [['cursor' => Cursor::encode('hello')], ['cursor' => ['This cursor is invalid.']]];
    }
}
