<?php

namespace Tests\Feature;

use Tests\TestCase;

class HostedPreviewTest extends TestCase
{
    public function test_hosted_preview_requires_both_demo_flags_and_preview_environment(): void
    {
        $this->app->instance('env', 'preview');
        config(['logbook.demo' => true, 'logbook.hosted_preview' => false]);
        $this->get('/')->assertStatus(503);

        config(['logbook.hosted_preview' => true]);
        $this->get('/')->assertOk()->assertSee('Pratonton dalam talian');

        config(['logbook.demo' => false]);
        $this->get('/')->assertStatus(503);

        config(['logbook.demo' => true]);
        $this->app->instance('env', 'production');
        $this->get('/')->assertStatus(503);
    }
}
