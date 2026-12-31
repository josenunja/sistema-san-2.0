<?php

namespace App\Http\Controllers;

use App\Services\DesktopDemo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesktopDemoController extends Controller
{
    public function __invoke(Request $request, DesktopDemo $demo): JsonResponse
    {
        $nonce = (string) config('desktop.nonce');
        abort_unless(config('desktop.demo') && app()->environment('testing') && strlen($nonce) >= 32
            && hash_equals($nonce, (string) $request->header('X-SAS-Desktop-Nonce')), 404);

        return response()->json($demo->status());
    }
}
