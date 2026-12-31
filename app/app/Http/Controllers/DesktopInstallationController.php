<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DesktopInstallationController extends Controller
{
    public function __invoke(): JsonResponse
    {
        abort_unless(config('desktop.installed') && config('business.retail_only'), 404);
        $role = DB::selectOne('SELECT current_database() AS database, current_user AS role, rolsuper, rolbypassrls FROM pg_roles WHERE rolname=current_user');
        abort_unless($role->role === 'sas_runtime' && ! $role->rolsuper && ! $role->rolbypassrls, 503);
        $demo = (bool) config('desktop.installation_demo');
        abort_unless(! $demo || ($role->database === 'sas_san_test' && app()->environment('testing')), 503);

        return response()->json(['ready' => true, 'instance' => config('desktop.instance'), 'demo' => $demo, 'terminals' => 3, 'version' => '2.0.0', 'setupRequired' => ! DB::table('users')->exists(), 'serverTime' => now()->toIso8601String()]);
    }
}
