<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesktopDemoTest extends TestCase
{
    public function test_status_is_hidden_when_desktop_mode_is_disabled(): void
    {
        config(['desktop.demo' => false]);
        $this->getJson('/escritorio/estado')->assertNotFound();
    }

    public function test_status_requires_the_private_process_nonce(): void
    {
        config(['desktop.demo' => true, 'desktop.nonce' => str_repeat('a', 36)]);
        $this->getJson('/escritorio/estado')->assertNotFound();
        $this->withHeader('X-SAS-Desktop-Nonce', str_repeat('b', 36))->getJson('/escritorio/estado')->assertNotFound();
    }

    public function test_status_attests_real_postgresql_and_restricted_role(): void
    {
        $nonce = str_repeat('c', 36);
        config(['desktop.demo' => true, 'desktop.nonce' => $nonce]);
        $this->withHeader('X-SAS-Desktop-Nonce', $nonce)->getJson('/escritorio/estado')
            ->assertOk()->assertExactJson(['database' => 'sas_san_test', 'role' => 'sas_runtime', 'superuser' => false,
                'bypassrls' => false, 'environment' => 'testing', 'nonce' => $nonce]);
    }
}
