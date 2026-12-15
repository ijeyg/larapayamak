<?php

// Pest 2 and 3 can return zero for a risky or empty suite even when PHPUnit fails it.
$path = __DIR__.'/../build/phpunit-events.log';
if (($argv[1] ?? '') === '--prepare') {
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }

    // A previous run's exit code must never count for this run.
    exit(file_put_contents($path, '') === false ? 1 : 0);
}

$events = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
$last = $events ? end($events) : '';
if ($last !== 'PHPUnit Finished (Shell Exit Code: 0)') {
    fwrite(STDERR, "PHPUnit did not finish successfully. Check build/phpunit-events.log.\n");
    exit(1);
}
