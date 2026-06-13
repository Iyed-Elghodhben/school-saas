<?php

namespace App\Modules\Enrollment\Http\Controllers;

use Illuminate\Http\Request;

class EnrollmentController
{

    /**
     * Display the module welcome screen
     *
     * @return \Illuminate\Http\Response
     */
    public function welcome()
    {
        return view("Enrollment::welcome");
    }
}
