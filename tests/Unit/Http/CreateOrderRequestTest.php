<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Faker\Factory;
use Makamay\StockFlow\Application\Order\OrderLineInput;
use Makamay\StockFlow\Http\Api\Request\CreateOrderRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CreateOrderRequestTest extends TestCase
{
    private const string CUSTOMER_ID = '0195f3a2-7c1e-7b3a-9d4e-1a2b3c4d5e6f';

    private const string PRODUCT_ID = '0195f3a1-0b2c-7d3e-8f40-5a6b7c8d9e0f';

    #[Test]
    public function it_reads_a_valid_body(): void
    {
        $faker = Factory::create();
        $otherProductId = $faker->uuid();

        $request = CreateOrderRequest::fromParsedBody([
            'customerId' => strtoupper(self::CUSTOMER_ID),
            'lines' => [
                ['productId' => self::PRODUCT_ID, 'quantity' => 2],
                ['productId' => $otherProductId, 'quantity' => CreateOrderRequest::MAX_QUANTITY],
            ],
        ]);

        self::assertSame(self::CUSTOMER_ID, $request->customerId?->value);
        self::assertSame(
            [[self::PRODUCT_ID, 2], [$otherProductId, CreateOrderRequest::MAX_QUANTITY]],
            array_map(static fn(OrderLineInput $line): array => [$line->productId->value, $line->quantity], $request->lines),
        );
    }

    #[Test]
    public function customer_id_may_be_left_out(): void
    {
        $request = CreateOrderRequest::fromParsedBody(['lines' => [['productId' => self::PRODUCT_ID, 'quantity' => 1]]]);

        // CreateOrderAction then uses the customer's own ID (or asks an admin for one).
        self::assertNull($request->customerId);
    }

    #[Test]
    public function it_reports_every_missing_field_at_once(): void
    {
        self::assertSame([
            'lines' => ['This field is required.'],
        ], self::errorsFor(null));
    }

    /**
     * @param array<string, mixed> $changes fields that replace those of a valid body
     * @param array<string, list<string>> $expectedErrors
     */
    #[Test]
    #[DataProvider('invalidFields')]
    public function it_reports_an_invalid_field(array $changes, array $expectedErrors): void
    {
        $body = array_merge(
            ['customerId' => self::CUSTOMER_ID, 'lines' => [['productId' => self::PRODUCT_ID, 'quantity' => 1]]],
            $changes,
        );

        self::assertSame($expectedErrors, self::errorsFor($body));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, list<string>>}>
     */
    public static function invalidFields(): iterable
    {
        yield 'customer ID not a UUID' => [
            ['customerId' => 'ada'],
            ['customerId' => ['"ada" is not a valid customer ID.']],
        ];
        yield 'lines not a list' => [
            ['lines' => ['productId' => self::PRODUCT_ID, 'quantity' => 1]],
            ['lines' => ['This field must be a list.']],
        ];
        yield 'no lines' => [
            ['lines' => []],
            ['lines' => ['This field must not be empty.']],
        ];
        yield 'too many lines' => [
            ['lines' => array_fill(0, CreateOrderRequest::MAX_LINES + 1, ['productId' => self::PRODUCT_ID, 'quantity' => 1])],
            ['lines' => ['This field must not have more than 100 items.']],
        ];
        yield 'line not an object' => [
            ['lines' => [['productId' => self::PRODUCT_ID, 'quantity' => 1], 'TSH-BLK-M']],
            ['lines.1' => ['This field must be an object.']],
        ];
        yield 'line fields missing' => [
            ['lines' => [[]]],
            ['lines.0.productId' => ['This field is required.'], 'lines.0.quantity' => ['This field is required.']],
        ];
        yield 'product ID not a UUID' => [
            ['lines' => [['productId' => 'TSH-BLK-M', 'quantity' => 1]]],
            ['lines.0.productId' => ['"TSH-BLK-M" is not a valid product ID.']],
        ];
        yield 'quantity zero' => [
            ['lines' => [['productId' => self::PRODUCT_ID, 'quantity' => 0]]],
            ['lines.0.quantity' => ['This field must be between 1 and 1000.']],
        ];
        yield 'quantity too large' => [
            ['lines' => [['productId' => self::PRODUCT_ID, 'quantity' => 1001]]],
            ['lines.0.quantity' => ['This field must be between 1 and 1000.']],
        ];
        yield 'quantity not a whole number' => [
            ['lines' => [['productId' => self::PRODUCT_ID, 'quantity' => 1.5]]],
            ['lines.0.quantity' => ['This field must be a whole number.']],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private static function errorsFor(mixed $body): array
    {
        try {
            CreateOrderRequest::fromParsedBody($body);
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        self::fail('Expected a ValidationException.');
    }
}
