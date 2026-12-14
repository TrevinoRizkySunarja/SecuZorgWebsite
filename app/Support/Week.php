<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * ISO-week helper. Leest '?week=2026-W51' veilig in (ongeldige invoer = huidige week).
 */
final class Week
{
    private function __construct(public readonly CarbonImmutable $start) {}

    public static function fromRequest(?string $value): self
    {
        if (is_string($value) && preg_match('/^(\d{4})-W(\d{2})$/', $value, $m)) {
            $year = (int) $m[1];
            $week = (int) $m[2];

            if ($year >= 2020 && $year <= 2100 && $week >= 1 && $week <= 53) {
                return new self(CarbonImmutable::now()->setISODate($year, $week)->startOfWeek());
            }
        }

        return self::current();
    }

    public static function current(): self
    {
        return new self(CarbonImmutable::now()->startOfWeek());
    }

    public static function containing(\DateTimeInterface $date): self
    {
        return new self(CarbonImmutable::instance($date)->startOfWeek());
    }

    public function end(): CarbonImmutable
    {
        return $this->start->addWeek();
    }

    public function key(): string
    {
        return $this->start->format('o-\WW');
    }

    public function number(): int
    {
        return (int) $this->start->isoWeek();
    }

    public function previous(): self
    {
        return new self($this->start->subWeek());
    }

    public function next(): self
    {
        return new self($this->start->addWeek());
    }

    public function isCurrent(): bool
    {
        return $this->start->equalTo(CarbonImmutable::now()->startOfWeek());
    }

    /** @return list<CarbonImmutable> */
    public function days(): array
    {
        return array_map(fn (int $i) => $this->start->addDays($i), range(0, 6));
    }

    public function label(): string
    {
        $end = $this->start->addDays(6);
        $from = $this->start->month === $end->month
            ? $this->start->format('j')
            : $this->start->translatedFormat('j M');

        return 'Week '.$this->number().' · '.$from.' – '.$end->translatedFormat('j M Y');
    }
}
