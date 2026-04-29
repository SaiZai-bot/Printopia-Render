<?php

namespace App\Controllers\employee_employee_function;

use App\Controllers\BaseController;

class notification1_function extends BaseController
{
    public function notification1_function()
    {
        return view('employee_tab/notification_tab');
    }

    // Compatibility aliases.
    public function notifaction_Function()
    {
        return $this->notification1_function();
    }

    public function employee_notifactionFC()
    {
        return $this->notification1_function();
    }

    public function employee_notificationFC()
    {
        return $this->notification1_function();
    }
}
