<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Request\UpdateProductRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UpdateProductRequestTest extends TestCase
{
    private const string CATEGORY_ID = '0195f3a2-7c1e-7b3a-9d4e-1a2b3c4d5e6f';

    #[Test]
    public function fields_that_are_not_sent_stay_null(): void
    {
        $request = UpdateProductRequest::fromParsedBody(['price' => ['amount' => 1499, 'currency' => 'EUR']]);

        self::assertNull($request->name);
        self::assertNotNull($request->price);
        self::assertSame(1499, $request->price->amount);
        self::assertSame('EUR', $request->price->currency);
        self::assertNull($request->categoryId);
    }

    #[Test]
    public function it_reads_every_changeable_field(): void
    {
        $request = UpdateProductRequest::fromParsedBody([
            'name' => ' Black T-shirt, size M ',
            'price' => ['amount' => 1499, 'currency' => 'EUR'],
            'categoryId' => strtoupper(self::CATEGORY_ID),
        ]);

        self::assertSame('Black T-shirt, size M', $request->name);
        self::assertSame(1499, $request->price?->amount);
        self::assertSame(self::CATEGORY_ID, $request->categoryId?->value);
    }

    /**
     * @param array<string, list<string>> $expectedErrors
     */
    #[Test]
    #[DataProvider('invalidBodies')]
    public function it_reports_invalid_bodies(mixed $body, array $expectedErrors): void
    {
        try {
            UpdateProductRequest::fromParsedBody($body);
            self::fail('Expected a ValidationException.');
        } catch (ValidationException $exception) {
            self::assertSame($expectedErrors, $exception->errors());
        }
    }

    /**
     * @return iterable<string, array{mixed, array<string, list<string>>}>
     */
    public static function invalidBodies(): iterable
    {
        $nothingToChange = ['body' => ['Send at least one of: name, price, categoryId.']];

        yield 'no body' => [null, $nothingToChange];
        yield 'empty object' => [[], $nothingToChange];
        yield 'only unknown fields' => [['nmae' => 'Typo'], $nothingToChange];
        yield 'SKU only' => [['sku' => 'NEW-SKU'], ['sku' => ["This field can't be changed."]] + $nothingToChange];
        yield 'SKU with a valid change' => [
            ['sku' => 'NEW-SKU', 'name' => 'Black T-shirt'],
            ['sku' => ["This field can't be changed."]],
        ];
        yield 'name null' => [['name' => null], ['name' => ['This field must not be null.']]];
        yield 'price null' => [['price' => null], ['price' => ['This field must not be null.']]];
        yield 'name empty' => [['name' => '  '], ['name' => ['This field must not be empty.']]];
        yield 'price without currency' => [['price' => ['amount' => 1499]], ['price.currency' => ['This field is required.']]];
        yield 'price amount with decimals' => [
            ['price' => ['amount' => 14.99, 'currency' => 'EUR']],
            ['price.amount' => ['This field must be a whole number.']],
        ];
        yield 'category ID not a UUID' => [['categoryId' => 'sale'], ['categoryId' => ['"sale" is not a valid category ID.']]];
    }
}
