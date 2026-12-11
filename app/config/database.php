<?php
declare(strict_types=1);

function database(array $config): PDO
{
    static $connection;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $dsn = $config['database']['dsn'];

    // Hosts that require MySQL over TLS (e.g. InfinityFree): set
    // DB_SSL_MODE=REQUIRED, or ?ssl-mode=REQUIRED in DB_URL. The
    // ssl-mode DSN attribute is understood by mysqlnd builds; drivers
    // without TLS support ignore it and connect as before.
    $sslMode = $config['database']['ssl_mode'] ?? '';
    if ($sslMode !== '' && !str_contains($dsn, 'ssl-mode=')) {
        $dsn .= ';ssl-mode=' . $sslMode;
    }

    $connection = new PDO(
        $dsn,
        $config['database']['username'],
        $config['database']['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Avoid silent truncation of aggregated author lists in catalog queries.
    $connection->exec('SET SESSION group_concat_max_len = 10000');

    // One clock for the whole application: all DATETIME values are UTC.
    // TIMESTAMP columns convert to this zone on read/write consistently.
    $connection->exec("SET time_zone = '+00:00'");

    return $connection;
}
