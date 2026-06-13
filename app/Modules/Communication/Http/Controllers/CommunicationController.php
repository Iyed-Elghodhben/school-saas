<?php

namespace App\Modules\Communication\Http\Controllers;

use Illuminate\Http\Request;

class CommunicationController
{

    /**
     * Display the module welcome screen
     *
     * @return \Illuminate\Http\Response
     */
    public function welcome()
    {
        return view("Communication::welcome");
    }
}
