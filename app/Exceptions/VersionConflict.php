<?php

namespace App\Exceptions;

use RuntimeException;

/** Someone else saved the record after it was opened (FSD §7.4, A-23): nothing is saved, E-905 shows. */
class VersionConflict extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(msg('E-905'));
    }
}
