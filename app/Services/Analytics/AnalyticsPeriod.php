<?php

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class AnalyticsPeriod
{
    public const PRESETS = [
        'today',
        'yesterday',
        'last_7_days',
        'last_30_days',
        'last_90_days',
        'last_365_days',
        'this_month',
        'last_month',
        'this_year',
        'last_year',
        'custom',
    ];

    private function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly string $preset,
        public readonly string $label,
        public readonly ?int $legacyRange = null,
    ) {
    }

    public static function fromRequest(array $input, ?int $legacyRange = null): self
    {
        if ($legacyRange !== null) {
            return self::lastDays($legacyRange, $legacyRange);
        }

        $preset = (string) ($input['preset'] ?? 'last_30_days');

        if (! in_array($preset, self::PRESETS, true)) {
            $preset = 'last_30_days';
        }

        $today = CarbonImmutable::now()->startOfDay();

        return match ($preset) {
            'today' => new self($today, $today->endOfDay(), 'today', 'Today'),
            'yesterday' => new self($today->subDay(), $today->subDay()->endOfDay(), 'yesterday', 'Yesterday'),
            'last_7_days' => self::lastDays(7),
            'last_30_days' => self::lastDays(30),
            'last_90_days' => self::lastDays(90),
            'last_365_days' => self::lastDays(365),
            'this_month' => new self($today->startOfMonth(), $today->endOfMonth(), 'this_month', $today->format('F Y')),
            'last_month' => new self(
                $today->subMonthNoOverflow()->startOfMonth(),
                $today->subMonthNoOverflow()->endOfMonth(),
                'last_month',
                $today->subMonthNoOverflow()->format('F Y'),
            ),
            'this_year' => new self($today->startOfYear(), $today->endOfYear(), 'this_year', $today->format('Y')),
            'last_year' => new self(
                $today->subYearNoOverflow()->startOfYear(),
                $today->subYearNoOverflow()->endOfYear(),
                'last_year',
                $today->subYearNoOverflow()->format('Y'),
            ),
            'custom' => self::custom($input),
            default => self::lastDays(30),
        };
    }

    public static function lastDays(int $days, ?int $legacyRange = null): self
    {
        $days = max(1, $days);
        $end = CarbonImmutable::now()->endOfDay();
        $start = $end->subDays($days - 1)->startOfDay();

        return new self(
            $start,
            $end,
            $legacyRange !== null ? "last_{$days}_days" : 'last_'.$days.'_days',
            $days === 1 ? 'Today' : "Last {$days} days",
            $legacyRange,
        );
    }

    private static function custom(array $input): self
    {
        if (empty($input['from']) || empty($input['to'])) {
            throw new InvalidArgumentException('A custom analytics range requires both a start and end date.');
        }

        $start = CarbonImmutable::parse($input['from'])->startOfDay();
        $end = CarbonImmutable::parse($input['to'])->endOfDay();

        if ($start->greaterThan($end)) {
            throw new InvalidArgumentException('The analytics start date must be before the end date.');
        }

        return new self(
            $start,
            $end,
            'custom',
            $start->format('M j, Y').' – '.$end->format('M j, Y'),
        );
    }

    public function previousStart(): CarbonImmutable
    {
        return $this->start->subDays($this->days());
    }

    public function previousEnd(): CarbonImmutable
    {
        return $this->start->subSecond();
    }

    public function days(): int
    {
        return max(1, (int) $this->start->diffInDays($this->end) + 1);
    }

    public function grouping(): string
    {
        $hours = (int) $this->start->diffInHours($this->end);

        if ($hours <= 48) {
            return 'hour';
        }

        if ($this->days() <= 92) {
            return 'day';
        }

        if ($this->days() <= 366) {
            return 'week';
        }

        return 'month';
    }

    /**
     * @return array<int, array{key:string,label:string,start:CarbonImmutable,end:CarbonImmutable}>
     */
    public function buckets(): array
    {
        return $this->bucketsFor($this->start, $this->end, $this->grouping());
    }

    /**
     * Buckets for the immediately preceding, equal-length period. The caller
     * aligns the resulting arrays by index once the values have been fetched.
     *
     * @return array<int, array{key:string,label:string,start:CarbonImmutable,end:CarbonImmutable}>
     */
    public function previousBuckets(): array
    {
        return $this->bucketsFor($this->previousStart(), $this->previousEnd(), $this->grouping());
    }

    /**
     * @return array<int, array{key:string,label:string,start:CarbonImmutable,end:CarbonImmutable}>
     */
    private function bucketsFor(CarbonImmutable $start, CarbonImmutable $end, string $grouping): array
    {
        $buckets = [];

        if ($grouping === 'hour') {
            $cursor = $start->startOfHour();

            while ($cursor->lessThanOrEqualTo($end)) {
                $buckets[] = [
                    'key' => $cursor->format('Y-m-d H:00'),
                    'label' => $start->isSameDay($end)
                        ? $cursor->format('H:00')
                        : $cursor->format('M j H:00'),
                    'start' => $cursor,
                    'end' => $cursor->endOfHour(),
                ];
                $cursor = $cursor->addHour();
            }

            return $buckets;
        }

        if ($grouping === 'day') {
            $cursor = $start->startOfDay();

            while ($cursor->lessThanOrEqualTo($end)) {
                $buckets[] = [
                    'key' => $cursor->format('Y-m-d'),
                    'label' => $cursor->format('M j'),
                    'start' => $cursor,
                    'end' => $cursor->endOfDay(),
                ];
                $cursor = $cursor->addDay();
            }

            return $buckets;
        }

        if ($grouping === 'week') {
            $cursor = $start->startOfDay();

            while ($cursor->lessThanOrEqualTo($end)) {
                $bucketEnd = $cursor->addDays(6)->endOfDay();

                if ($bucketEnd->greaterThan($end)) {
                    $bucketEnd = $end;
                }

                $buckets[] = [
                    'key' => $cursor->format('Y-m-d'),
                    'label' => $cursor->format('M j'),
                    'start' => $cursor,
                    'end' => $bucketEnd,
                ];
                $cursor = $cursor->addDays(7);
            }

            return $buckets;
        }

        $cursor = $start->startOfMonth();

        while ($cursor->lessThanOrEqualTo($end)) {
            $bucketStart = $cursor->lessThan($start) ? $start : $cursor;
            $bucketEnd = $cursor->endOfMonth()->greaterThan($end) ? $end : $cursor->endOfMonth();

            $buckets[] = [
                'key' => $cursor->format('Y-m'),
                'label' => $cursor->format('M Y'),
                'start' => $bucketStart,
                'end' => $bucketEnd,
            ];
            $cursor = $cursor->addMonthNoOverflow()->startOfMonth();
        }

        return $buckets;
    }
}
