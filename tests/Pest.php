<?php

use Tests\TestCase;

/*
 * Pest setup. Feature and Browser tests boot the Laravel app (tests run on dania_test, see phpunit.xml).
 * Test names follow the criterion: "<STORY> AC-n <short title>".
 */

pest()->extend(TestCase::class)->in('Feature', 'Browser');

require_once __DIR__.'/Browser/Fixtures/routes.php';
