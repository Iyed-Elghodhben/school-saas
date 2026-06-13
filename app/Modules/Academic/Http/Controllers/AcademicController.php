<?php

namespace App\Modules\Academic\Http\Controllers;

use Illuminate\Http\Request;

class AcademicController
{

    /**
     * Display the module welcome screen
     *
     * @return \Illuminate\Http\Response
     */
    public function welcome()
    {
        return view("Academic::welcome");
    }
}
