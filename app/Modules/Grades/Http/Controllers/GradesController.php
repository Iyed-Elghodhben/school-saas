<?php

namespace App\Modules\Grades\Http\Controllers;

use Illuminate\Http\Request;

class GradesController
{

    /**
     * Display the module welcome screen
     *
     * @return \Illuminate\Http\Response
     */
    public function welcome()
    {
        return view("Grades::welcome");
    }
}
