<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function assertCurrentPublicMenu(TestResponse $response, string $label): void
    {
        $this->assertMatchesRegularExpression(
            '/class="site-nav__link"\s+aria-current="page"\s*>'.preg_quote($label, '/').'<\/a>/u',
            $response->getContent(),
        );
    }
}
