<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // No test may reach a real service (Stripe, Anthropic…): an HTTP call without a fake fails the test.
        Http::preventStrayRequests();
    }
}
