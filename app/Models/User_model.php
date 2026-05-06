<?php
namespace App\Models;

use CodeIgniter\Model;

class User_model extends Model {
    protected $table = 'users_tbl';
    protected $primaryKey = 'user_id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';

    protected $allowedFields = [
        'first_name','middle_name','last_name','email','password',
        'phone_number','role_id','date_created','date_updated','last_entered',
        'employee_role','employee_role_other'
    ];

    protected bool $allowEmptyInserts = false;

    public function getUserWithRoleByEmail($email) {
    return $this->db->table('users_tbl u')
        ->select('
            u.user_id,
            u.email,
            u.password,
            u.first_name,
            u.middle_name,
            u.last_name,
            u.phone_number,
            u.role_id,
            rt.role_type_name
        ')
        ->join('role_type_tbl rt', 'rt.role_type_id = u.role_id', 'left')
        ->where('u.email', $email)
        ->get()
        ->getRowArray();
}

}

?>