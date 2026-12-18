<?php

return [

    // Servidores intermedios en los que se confía para saber la dirección del
    // visitante y si usa HTTPS. Sin valor, no se confía en ninguno.
    'proxies' => env('TRUSTED_PROXIES'),

];
