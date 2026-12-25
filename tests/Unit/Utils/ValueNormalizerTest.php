<?php

declare(strict_types=1);

namespace Tests\Unit\Utils;

use App\Utils\ValueNormalizer;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ValueNormalizerTest extends TestCase
{
    public function test_normalizes_strings_and_defaults(): void
    {
        $this->assertSame('hello', ValueNormalizer::string('hello'));
        $this->assertSame('', ValueNormalizer::string('', 'fallback'));
        $this->assertSame('42', ValueNormalizer::string(42));
        $this->assertSame('3.5', ValueNormalizer::string(3.5));
        $this->assertSame('fallback', ValueNormalizer::string(null, 'fallback'));
        $this->assertSame('', ValueNormalizer::string(['invalid']));
    }

    public function test_normalizes_nullable_strings(): void
    {
        $this->assertSame('hello', ValueNormalizer::nullableString('hello'));
        $this->assertSame('  padded  ', ValueNormalizer::nullableString('  padded  '));
        $this->assertSame('padded', ValueNormalizer::nullableString('  padded  ', trim: true));
        $this->assertSame('42', ValueNormalizer::nullableString(42));
        $this->assertNull(ValueNormalizer::nullableString(''));
        $this->assertNull(ValueNormalizer::nullableString('   ', trim: true));
        $this->assertNull(ValueNormalizer::nullableString(null));
        $this->assertNull(ValueNormalizer::nullableString(['invalid']));
    }

    public function test_requires_non_empty_string_or_throws(): void
    {
        $this->assertSame('host.test', ValueNormalizer::requireString('host.test', 'Host'));
        $this->assertSame('123', ValueNormalizer::requireString(123, 'Host'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Host is missing or invalid.');

        ValueNormalizer::requireString('', 'Host');
    }

    public function test_normalizes_string_lists(): void
    {
        $this->assertSame(['mods', 'config'], ValueNormalizer::stringList(['mods', '', 123, null, 'config']));
        $this->assertSame([], ValueNormalizer::stringList('not-an-array'));
    }

    public function test_normalizes_and_requires_numbers(): void
    {
        $this->assertSame(10, ValueNormalizer::nullableInt(10));
        $this->assertSame(25, ValueNormalizer::nullableInt('25'));
        $this->assertNull(ValueNormalizer::nullableInt('abc'));

        $this->assertSame(25, ValueNormalizer::int('25'));
        $this->assertSame(7, ValueNormalizer::int('abc', 7));

        $this->assertSame(22, ValueNormalizer::requireInt('22', 'Port'));
        $this->assertSame(2.5, ValueNormalizer::requireFloat('2.5', 'Timeout'));
        $this->assertSame(3.0, ValueNormalizer::requireFloat(3, 'Timeout'));

        $this->assertSame(99, ValueNormalizer::requireIntOrString(99, 'Id'));
        $this->assertSame('abc', ValueNormalizer::requireIntOrString('abc', 'Id'));
        $this->assertSame(4, ValueNormalizer::requireIntOrString(4.9, 'Id'));
    }

    public function test_require_int_throws_on_invalid_value(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Port is missing or invalid.');

        ValueNormalizer::requireInt('invalid', 'Port');
    }

    public function test_normalizes_booleans(): void
    {
        $this->assertTrue(ValueNormalizer::bool(true));
        $this->assertFalse(ValueNormalizer::bool(false));
        $this->assertTrue(ValueNormalizer::bool('true'));
        $this->assertFalse(ValueNormalizer::bool('false'));
        $this->assertTrue(ValueNormalizer::bool(1));
        $this->assertFalse(ValueNormalizer::bool(0));
    }

    public function test_normalizes_arrays_records_and_record_lists(): void
    {
        $this->assertSame(['a', 'b'], ValueNormalizer::array(['a', 'b']));
        $this->assertSame([], ValueNormalizer::array('nope'));

        $this->assertSame(['id' => 1], ValueNormalizer::record(['id' => 1]));
        $this->assertSame([], ValueNormalizer::record(null));

        $this->assertSame([['id' => 1], ['id' => 2]], ValueNormalizer::recordList([['id' => 1], 'skip', null, ['id' => 2]]));
        $this->assertSame([], ValueNormalizer::recordList('nope'));
    }
}
