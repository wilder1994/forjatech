<?php

declare(strict_types=1);

return [
    /*
     * Host del taller que se vende como Forjatech.
     * Una marca blanca queda en {subdominio}.{host}.
     */
    'host' => env('WORKSHOP_HOST', 'forjatech.test'),

    'product_tenant' => 'forjatech',
];
