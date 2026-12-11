<?php
declare(strict_types=1);

use App\Repositories\ReservationRepository;
use App\Services\ReservationService;

/**
 * Scheduled maintenance tick: expire ready reservations whose pickup
 * window has passed and promote pending reservations onto copies that
 * became available. Run from cron every few minutes, e.g.:
 *
 *   * /5 * * * * php /path/to/project/scripts/tick.php
 *
 * Returns and reservation cancellations also trigger the same refresh
 * inline; page views no longer write (PERF-003).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    (new ReservationService(new ReservationRepository(database($config))))->refresh();
} catch (Throwable $exception) {
    fwrite(STDERR, 'Reservation maintenance failed: ' . $exception->getMessage() . "\n");
    exit(1);
}

echo "Reservation maintenance complete.\n";
