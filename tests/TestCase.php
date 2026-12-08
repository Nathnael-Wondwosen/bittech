<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\View\DynamicComponent;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // <x-dynamic-component> caches the Blade compiler statically. A real request always starts
        // fresh, but in tests the compiler from a previous test's app (e.g. an admin request where
        // Filament disabled icon components) would leak into the next test. Reset it.
        (fn () => [static::$compiler = null, static::$componentClasses = []])->bindTo(null, DynamicComponent::class)();
    }
}
