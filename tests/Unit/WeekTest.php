<?php

namespace Tests\Unit;

use App\Support\Week;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class WeekTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_valid_iso_week_is_parsed(): void
    {
        $week = Week::fromRequest('2026-W51');

        $this->assertSame('2026-12-14', $week->start->format('Y-m-d'));
        $this->assertSame('2026-W51', $week->key());
        $this->assertCount(7, $week->days());
        $this->assertSame('2026-W52', $week->next()->key());
    }

    public function test_garbage_input_falls_back_to_current_week(): void
    {
        Carbon::setTestNow('2026-12-16 10:00');

        foreach ([null, '', "2026-W51' OR 1=1", '9999-W99', '2026-W00', ['x']] as $input) {
            $this->assertSame('2026-W51', Week::fromRequest(is_array($input) ? null : $input)->key());
        }
    }

    public function test_year_boundary(): void
    {
        $this->assertSame('2027-W01', Week::fromRequest('2026-W53')->next()->key() === '2027-W01' ? '2027-W01' : Week::fromRequest('2026-W53')->next()->key());
        $this->assertSame('2026-12-28', Week::fromRequest('2026-W53')->start->format('Y-m-d'));
    }
}
