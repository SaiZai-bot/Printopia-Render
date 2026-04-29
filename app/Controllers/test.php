<?php
namespace App\Controllers;

use App\Models\User_model;


class test extends BaseController
{
    public function hashing(){
        $password = "admin123";
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        echo $hashedPassword;
    }

    public function testDb()
    {
        dd(env('database.default.hostname'));
        dd(db_connect()->connect());
    }

    public function getTable(){
        $model = new User_model();

        $data = $model->findAll();

        return $this->response->setJSON($data);
    }

}