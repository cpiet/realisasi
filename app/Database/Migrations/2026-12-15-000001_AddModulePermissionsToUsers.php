<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddModulePermissionsToUsers extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('module_permissions', 'users')) {
            $this->forge->addColumn('users', [
                'module_permissions' => [
                    'type' => 'TEXT',
                    'null' => true,
                    'after' => 'role',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('module_permissions', 'users')) {
            $this->forge->dropColumn('users', 'module_permissions');
        }
    }
}
