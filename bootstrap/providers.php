<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    App\Modules\Communication\Providers\CommunicationServiceProvider::class,
    Barryvdh\DomPDF\ServiceProvider::class,
];
