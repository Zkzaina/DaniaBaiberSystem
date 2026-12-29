<?php

/* The page ProgramsUnderServeTest opens on PHP's own web server: one small PDF, or the error as text. It reads no data. */

use App\Models\Branch;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    echo $app->make(Printer::class)->pdf(new PrintDocument(title: 'x', html: '<div class="a4">x</div>', filename: 'x', branch: new Branch(['name' => 'x'])));
} catch (Throwable $e) {
    echo get_class($e).': '.$e->getMessage();
}
