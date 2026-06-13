<?php

namespace App\Modules\Attendance\Http\Controllers;

use Illuminate\Http\Request;

class AttendanceController
{

    /**
     * Display the module welcome screen
     *
     * @return \Illuminate\Http\Response
     */
    public function welcome()
    {
        return view("Attendance::welcome");
    }
}
