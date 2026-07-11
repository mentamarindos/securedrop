<?php

/*
 * SecretDrop test bootstrap (Slice 7).
 *
 * Wires every Feature/Unit test to Tests\TestCase so the Laravel application is
 * booted (DB, factories, fakes). This makes the WHOLE suite runnable once the
 * PHP/Composer toolchain exists — see SETUP.md §7.4 for the run command:
 *
 *     php artisan migrate:fresh --seed && ./vendor/bin/pest
 *
 * Prior slices wrote RED tests that are not executed until the toolchain is
 * available; they all rely on this bootstrapping to resolve $this->get(),
 * factories, Storage::fake(), Notification::fake(), etc.
 */
uses(Tests\TestCase::class)->in('Feature', 'Unit');
