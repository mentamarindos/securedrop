<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/*
 * Slice 7 — base test case.
 *
 * Standard Laravel 11 + Pest bootstrap. Every test in tests/Feature and
 * tests/Unit extends this so the application (migrations, factories, Storage
 * fake, Notification fake) is booted. The framework's own TestCase boots the
 * Laravel app from the resolved base path.
 *
 * This file is part of the SDD delta set: when composer create-project
 * generates a skeleton, MERGE this abstract class into the generated
 * tests/TestCase.php rather than overwriting package-provided helpers.
 */
abstract class TestCase extends BaseTestCase
{
}
