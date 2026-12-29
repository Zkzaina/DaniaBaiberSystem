<?php

/*
 * QA 29-12-2026: «تنزيل PDF» failed on every page under «php artisan serve» («Devtools could not start»): the web server's $_SERVER
 * holds no Windows variables, so the programs we start got none. The test runs the real printer behind PHP's own web server.
 */

use App\Support\SystemEnvironment;
use Symfony\Component\Process\Process;

it('QA: a PDF is made behind the web server of «artisan serve», as in the command line', function () {
    $port = random_int(20_000, 40_000);
    $server = new Process([PHP_BINARY, '-S', '127.0.0.1:'.$port, __DIR__.'/pdf-router.php']);
    $server->start();
    try {
        $answer = false;
        for ($i = 0; $i < 40 && $answer === false; $i++) {
            usleep(250_000);
            $answer = @file_get_contents('http://127.0.0.1:'.$port.'/', false, stream_context_create(['http' => ['timeout' => 60, 'ignore_errors' => true]]));
        }
    } finally {
        $server->stop(1);
    }

    expect(substr((string) $answer, 0, 5))->toBe('%PDF-');
});

it('QA: a program we start gets what Windows needs', function () {
    expect(SystemEnvironment::variables())->toHaveKey('SystemRoot');
})->skip(PHP_OS_FAMILY !== 'Windows', 'Windows only');
