<?php

namespace App\Modules\School\Http\Controllers;

use Illuminate\Http\Request;

class SchoolController
{

    /**
     * Display the module welcome screen
     *
     * @return \Illuminate\Http\Response
     */
    public function welcome()
    {
        return view("School::welcome");
    }
}
