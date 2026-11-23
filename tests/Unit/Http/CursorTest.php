<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use InvalidArgumentException;
use Makamay\StockFlow\Http\Api\Pagination\Cursor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CursorTest extends TestCase
{
    #[Test]
    public function a_token_decodes_to_the_position_it_was_made_from(): void
    {
        $position = '0195f3a2-7c1e-7b3a-9d4e-1a2b3c4d5e6f';

        self::assertSame($position, Cursor::decode(Cursor::encode($position)));
    }

    #[Test]
    public function the_token_is_safe_in_urls(): void
    {
        // Bytes whose standard base64 contains "+", "/" and "=".
        $token = Cursor::encode("\xfb\xff\xbf\x00");

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $token);
        self::assertSame("\xfb\xff\xbf\x00", Cursor::decode($token));
    }

    #[Test]
    #[DataProvider('invalidTokens')]
    public function decode_rejects_a_token_not_made_by_encode(string $token): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('This cursor is invalid.');

        Cursor::decode($token);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidTokens(): iterable
    {
        yield 'empty' => [''];
        yield 'characters outside base64url' => ['!!!'];
        yield 'standard base64 with + and /' => ['+/8='];
        yield 'padding' => [Cursor::encode('ab') . '='];
    }
}
