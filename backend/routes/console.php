<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('gourmet:oracle-check', function (): void {
    $result = Illuminate\Support\Facades\DB::connection('oracle_lecture')->selectOne('SELECT 1 AS OK FROM DUAL');
    $values = array_values((array) $result);
    $this->info('Connexion Oracle valide, test='.(string) ($values[0] ?? ''));
})->purpose('Verifie la connexion Oracle 21c XE');
