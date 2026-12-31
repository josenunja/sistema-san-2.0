<?php

namespace App\Services;

class DesktopBackupStatus
{
    /** @return array{result:string,message:string,time:string}|null */
    public function read(): ?array
    {
        if (! config('desktop.installed')) {
            return null;
        }
        $file = base_path('../backup-status.json');
        if (! is_file($file)) {
            return ['result' => 'pending', 'message' => 'Todavía no hay un respaldo comprobado de esta central.', 'time' => ''];
        }
        $value = json_decode((string) file_get_contents($file), true);
        if (! is_array($value)) {
            return ['result' => 'error', 'message' => 'No se pudo leer el estado del respaldo. Revisa la central.', 'time' => ''];
        }

        return ['result' => (string) ($value['result'] ?? 'error'), 'message' => (string) ($value['message'] ?? $value['notice'] ?? 'Revisa el respaldo de la central.'), 'time' => (string) ($value['lastSuccessUtc'] ?? $value['timeUtc'] ?? '')];
    }
}
