<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Pagination\Cursor;
use Makamay\StockFlow\Http\Api\Request\ListProductsRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ListProductsRequestTest extends TestCase
{
    private const string CATEGORY_ID = '0195f3a2-7c1e-7b3a-9d4e-1a2b3c4d5e6f';

    #[Test]
    public function without_parameters_nothing_is_filtered(): void
    {
        $filter = ListProductsRequest::fromQueryParams(['page' => '2'])->filter;

        self::assertNull($filter->categoryId);
        self::assertNull($filter->active);
    }

    #[Test]
    public function without_limit_and_cursor_it_reads_the_first_page_of_20(): void
    {
        $request = ListProductsRequest::fromQueryParams([]);

        self::assertSame(ListProductsRequest::DEFAULT_LIMIT, $request->limit);
        self::assertNull($request->after);
    }

    #[Test]
    public function it_reads_the_limit_and_the_position_in_the_cursor(): void
    {
        $productId = '0195f3a2-7c1e-7b3a-9d4e-1a2b3c4d5e6f';

        $request = ListProductsRequest::fromQueryParams(['limit' => '100', 'cursor' => Cursor::encode($productId)]);

        self::assertSame(100, $request->limit);
        self::assertSame($productId, $request->after?->value);
    }

    #[Test]
    public function it_reads_both_filters(): void
    {
        $filter = ListProductsRequest::fromQueryParams(['categoryId' => strtoupper(self::CATEGORY_ID), 'active' => 'false'])->filter;

        self::assertSame(self::CATEGORY_ID, $filter->categoryId?->value);
        self::assertFalse($filter->active);
    }

    #[Test]
    public function active_true_is_read_as_true(): void
    {
        self::assertTrue(ListProductsRequest::fromQueryParams(['active' => 'true'])->filter->active);
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, list<string>> $expectedErrors
     */
    #[Test]
    #[DataProvider('invalidQueries')]
    public function it_reports_invalid_values(array $query, array $expectedErrors): void
    {
        try {
            ListProductsRequest::fromQueryParams($query);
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
        $notTrueOrFalse = ['active' => ['This field must be "true" or "false".']];

        yield 'active=maybe' => [['active' => 'maybe'], $notTrueOrFalse];
        yield 'active=1' => [['active' => '1'], $notTrueOrFalse];
        yield 'active=TRUE' => [['active' => 'TRUE'], $notTrueOrFalse];
        yield 'active empty' => [['active' => ''], $notTrueOrFalse];
        yield 'active given twice as active[]' => [['active' => ['true']], ['active' => ['This field must be a string.']]];
        yield 'category ID not a UUID' => [['categoryId' => 'abc'], ['categoryId' => ['"abc" is not a valid category ID.']]];
        $limitRange = ['limit' => ['This field must be between 1 and 100.']];
        $limitNotWhole = ['limit' => ['This field must be a whole number.']];
        $badCursor = ['cursor' => ['This cursor is invalid.']];

        yield 'limit=0' => [['limit' => '0'], $limitRange];
        yield 'limit=101' => [['limit' => '101'], $limitRange];
        yield 'limit with 20 digits' => [['limit' => '99999999999999999999'], $limitRange];
        yield 'limit=-5' => [['limit' => '-5'], $limitNotWhole];
        yield 'limit=abc' => [['limit' => 'abc'], $limitNotWhole];
        yield 'limit=1.5' => [['limit' => '1.5'], $limitNotWhole];
        yield 'limit empty' => [['limit' => ''], $limitNotWhole];
        yield 'cursor not base64url' => [['cursor' => '!!!'], $badCursor];
        yield 'cursor with padding' => [['cursor' => base64_encode('0195f3a2-7c1e-7b3a-9d4e-1a2b3c4d5e6f') . '='], $badCursor];
        yield 'cursor of something else' => [['cursor' => Cursor::encode('hello')], $badCursor];
        yield 'cursor empty' => [['cursor' => ''], $badCursor];
        yield 'both invalid' => [
            ['categoryId' => 'abc', 'active' => 'maybe'],
            ['categoryId' => ['"abc" is not a valid category ID.'], 'active' => ['This field must be "true" or "false".']],
        ];
    }
}
