<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DesktopDemo
{
    /** @return array{database:string,role:string,superuser:bool,bypassrls:bool,environment:string,nonce:string} */
    public function status(): array
    {
        abort_unless(config('desktop.demo') && app()->environment('testing'), 404);
        $connection = DB::connection();
        abort_unless($connection->getDriverName() === 'pgsql' && $connection->getDatabaseName() === 'sas_san_test', 503);
        $role = $connection->selectOne('SELECT current_database() AS database, current_user AS role, rolsuper, rolbypassrls FROM pg_roles WHERE rolname = current_user');
        abort_unless($role->database === 'sas_san_test' && $role->role === 'sas_runtime' && ! $role->rolsuper && ! $role->rolbypassrls, 503);

        return ['database' => $role->database, 'role' => $role->role, 'superuser' => (bool) $role->rolsuper,
            'bypassrls' => (bool) $role->rolbypassrls, 'environment' => app()->environment(), 'nonce' => (string) config('desktop.nonce')];
    }
}
