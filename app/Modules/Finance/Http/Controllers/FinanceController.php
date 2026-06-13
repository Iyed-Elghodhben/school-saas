<?php

namespace App\Modules\Finance\Http\Controllers;

use Illuminate\Http\Request;

class FinanceController
{

    /**
     * Display the module welcome screen
     *
     * @return \Illuminate\Http\Response
     */
    public function welcome()
    {
        return view("Finance::welcome");
    }
}
