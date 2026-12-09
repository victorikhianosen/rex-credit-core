<?php

namespace Tests\Unit;

use App\Jobs\ProcessMifosMigrationJob;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Mifos mobile_no → the 11-digit local form stored on the borrower.
 */
class MifosMigrationMobileNoTest extends TestCase
{
    private function normalize(?string $mobile): ?string
    {
        $class = new ReflectionClass(ProcessMifosMigrationJob::class);
        $method = $class->getMethod('normalizeMobileNo');
        $method->setAccessible(true);

        return $method->invoke($class->newInstanceWithoutConstructor(), $mobile);
    }

    public function test_international_formats_become_11_digits(): void
    {
        $this->assertSame('08031234567', $this->normalize('2348031234567'));
        $this->assertSame('08031234567', $this->normalize('+2348031234567'));
        $this->assertSame('08031234567', $this->normalize('+234 803 123 4567'));
        $this->assertSame('08031234567', $this->normalize('+234(0)8031234567'));
    }

    public function test_local_formats_are_kept_or_restored(): void
    {
        $this->assertSame('08031234567', $this->normalize('08031234567'));
        $this->assertSame('08031234567', $this->normalize('0803-123-4567'));
        $this->assertSame('08031234567', $this->normalize('8031234567'));
    }

    public function test_numbers_that_cannot_be_11_digits_are_null(): void
    {
        $this->assertNull($this->normalize(null));
        $this->assertNull($this->normalize(''));
        $this->assertNull($this->normalize('080312345'));
        $this->assertNull($this->normalize('080312345678'));
        $this->assertNull($this->normalize('2.34803E+12'));
        $this->assertNull($this->normalize('18031234567'));
    }
}
