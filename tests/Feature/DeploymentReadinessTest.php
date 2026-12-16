<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_deployment_check_passes_with_a_migrated_database(): void
    {
        $this->artisan('kings:deploy-check')
            ->expectsOutputToContain('All critical checks passed')
            ->assertSuccessful();
    }

    public function test_deployment_check_fails_when_app_key_is_missing(): void
    {
        config(['app.key' => '']);

        $this->artisan('kings:deploy-check')
            ->expectsOutputToContain('APP_KEY')
            ->assertFailed();
    }
}
