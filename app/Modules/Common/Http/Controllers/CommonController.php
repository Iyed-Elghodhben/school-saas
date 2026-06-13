<?php

namespace App\Modules\Common\Http\Controllers;

use Illuminate\Http\Request;

class CommonController
{

    /**
     * Display the module welcome screen
     *
     * @return \Illuminate\Http\Response
     */
    public function welcome()
    {
        return view("Common::welcome");
    }
}
