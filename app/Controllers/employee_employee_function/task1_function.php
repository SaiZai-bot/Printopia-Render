<?php

namespace App\Controllers\employee_employee_function;

use App\Controllers\BaseController;

class task1_function extends BaseController
{
    public function task1_function()
    {
        return view('employee_tab/task_tab');
    }

    // Compatibility alias.
    public function employee_taskFC()
    {
        return $this->task1_function();
    }
}
