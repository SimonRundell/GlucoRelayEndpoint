<?php
/**
 * Shared glucose summary-statistics calculation (average, min, max,
 * time-in-range %). Used by api/mcp.php (per-device, API-key scoped) and
 * api/readings/stats.php (per-user across all their devices, JWT scoped) -
 * the two differ only in how they fetch and scope the underlying rows.
 */

/**
 * @param array<array{value: float|string, unit: string}> $rows Newest-first.
 */
function gr_compute_reading_stats(array $rows, float $rangeLow, float $rangeHigh): array
{
    if (empty($rows)) {
        return ['count' => 0, 'unit' => null, 'average' => null, 'min' => null, 'max' => null, 'time_in_range_percent' => null];
    }

    // Stats only make sense within one unit - use whichever unit the most recent reading is in.
    $unit = $rows[0]['unit'];
    $values = array_map('floatval', array_column(array_filter($rows, fn ($r) => $r['unit'] === $unit), 'value'));
    $count = count($values);
    $inRange = count(array_filter($values, fn ($v) => $v >= $rangeLow && $v <= $rangeHigh));

    return [
        'count' => $count,
        'unit' => $unit,
        'average' => round(array_sum($values) / $count, 1),
        'min' => min($values),
        'max' => max($values),
        'time_in_range_percent' => round(($inRange / $count) * 100, 1),
        'range' => ['low' => $rangeLow, 'high' => $rangeHigh],
    ];
}
