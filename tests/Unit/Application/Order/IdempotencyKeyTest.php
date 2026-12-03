<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use InvalidArgumentException;
use Makamay\StockFlow\Application\Order\IdempotencyKey;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IdempotencyKeyTest extends TestCase
{
    #[Test]
    public function it_keeps_the_key_and_its_order_and_matches_only_the_same_request(): void
    {
        $order = self::order();

        $key = new IdempotencyKey('6f1c2a9e-order-1', str_repeat('a', 64), $order);

        self::assertSame('6f1c2a9e-order-1', $key->key());
        self::assertSame($order, $key->order());
        self::assertSame('UTC', $key->createdAt()->getTimezone()->getName());
        self::assertTrue($key->matches(str_repeat('a', 64)));
        self::assertFalse($key->matches(str_repeat('b', 64)));
    }

    #[Test]
    public function a_key_of_255_visible_characters_is_valid(): void
    {
        $key = new IdempotencyKey(str_repeat('k', 255), str_repeat('a', 64), self::order());

        self::assertSame(255, strlen($key->key()));
    }

    #[Test]
    #[DataProvider('invalidKeys')]
    public function it_rejects_an_invalid_key(string $key): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The key must be 1 to 255 visible ASCII characters without spaces.');

        IdempotencyKey::validate($key);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('k', 256)];
        yield 'with a space' => ['order 1'];
        yield 'not ASCII' => ['bestellung-ä'];
        yield 'control character' => ["order\n1"];
    }

    private static function order(): Order
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));

        return new Order(OrderId::generate(), $customer, 'EUR');
    }
}
