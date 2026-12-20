<?php
/**
 * Server-side trend classification. GlucoRelay's Android app has no reliable
 * trend-arrow source from CamAPS FX's notification, so trend is computed here
 * instead of trusted from the client - see api/glucose-readings.php.
 *
 * Uses the standard CGM mg/dL-per-minute bands, computed from the actual time
 * gap between consecutive readings for a device rather than assuming a fixed
 * posting cadence.
 */

/**
 * @param array{value: float|string, unit: string, captured_at: string}|null $previous
 *   Most recent prior reading for the same device, or null if this is the first.
 */
function gr_calculate_trend(?array $previous, float $value, string $unit, DateTime $capturedAt): ?string
{
    if ($previous === null || $previous['unit'] !== $unit) {
        return null;
    }

    $previousCapturedAt = new DateTime($previous['captured_at'], new DateTimeZone('UTC'));
    $minutesElapsed = ($capturedAt->getTimestamp() - $previousCapturedAt->getTimestamp()) / 60;

    // A non-positive or overly large gap (missed readings) isn't a meaningful rate.
    if ($minutesElapsed <= 0 || $minutesElapsed > 20) {
        return null;
    }

    $deltaValue = $value - (float) $previous['value'];
    $deltaMgDl = $unit === 'mmol/L' ? $deltaValue * 18 : $deltaValue;
    $ratePerMinute = $deltaMgDl / $minutesElapsed;

    return match (true) {
        $ratePerMinute >= 3 => 'rising_quickly',
        $ratePerMinute >= 1 => 'rising',
        $ratePerMinute <= -3 => 'falling_quickly',
        $ratePerMinute <= -1 => 'falling',
        default => 'stable',
    };
}
