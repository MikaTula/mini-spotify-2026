<?php

    use App\Http\ByteRange;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class ByteRangeTest extends TestCase
    {
        public function test_parses_a_single_range(): void
        {
            $closed = ByteRange::parse('bytes=1-3', 6);
            $this->assertSame(1, $closed->start);
            $this->assertSame(3, $closed->length);

            $open = ByteRange::parse('bytes=4-', 6);
            $this->assertSame(4, $open->start);
            $this->assertSame(2, $open->length);

            $suffix = ByteRange::parse('bytes=-2', 6);
            $this->assertSame(4, $suffix->start);
            $this->assertSame(2, $suffix->length);

            $clamped = ByteRange::parse('bytes=1-99', 6);
            $this->assertSame(1, $clamped->start);
            $this->assertSame(5, $clamped->length);
        }

        public function test_rejects_bad_ranges(): void
        {
            $this->assertNull(ByteRange::parse('bytes=0-1,2-3', 6));
            $this->assertNull(ByteRange::parse('bytes=9-10', 6));
            $this->assertNull(ByteRange::parse('bytes=3-1', 6));
            $this->assertNull(ByteRange::parse('items=0-1', 6));
            $this->assertNull(ByteRange::parse('bytes=0-1', 0));
        }
    }
