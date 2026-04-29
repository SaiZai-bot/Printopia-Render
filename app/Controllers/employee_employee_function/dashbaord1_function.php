<?php

namespace App\Controllers\employee_employee_function;

use App\Controllers\BaseController;

class dashbaord1_function extends BaseController
{
    public function dashbaord1_function()
    {
        return view('employee_tab/dashboard_tab');
    }

    public function task1_function()
    {
        return view('employee_tab/task_tab');
    }

    public function notifaction_Function()
    {
        return view('employee_tab/notification_tab');
    }

    // Compatibility aliases for existing routes/calls.
    public function employee_DashboardFC()
    {
        return $this->dashbaord1_function();
    }

    public function employee_taskFC()
    {
        return $this->task1_function();
    }

    public function employee_notifactionFC()
    {
        return $this->notifaction_Function();
    }

    public function employee_notificationFC()
    {
        return $this->notifaction_Function();
    }
}
