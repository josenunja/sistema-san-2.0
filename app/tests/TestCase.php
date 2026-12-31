<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $connection = $app->make('db')->connection();
        if (! $app->environment('testing') || $connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'sas_san_test') {
            throw new \RuntimeException('Las pruebas requieren APP_ENV=testing y PostgreSQL sas_san_test.');
        }
        $role = $connection->selectOne('SELECT current_database() AS database, current_user AS role, rolsuper, rolbypassrls FROM pg_roles WHERE rolname=current_user');
        if ($role->database !== 'sas_san_test' || $role->role !== 'sas_runtime' || $role->rolsuper || $role->rolbypassrls) {
            throw new \RuntimeException('Las pruebas requieren sas_runtime sin superusuario ni BYPASSRLS.');
        }
        // El esquema se prepara previamente como sas_owner; ninguna prueba puede recrearlo.
        DB::prohibitDestructiveCommands();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Las pruebas parten siempre de la política segura, aunque .env.native desactive MFA.
        config(['security.require_mfa' => true]);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
