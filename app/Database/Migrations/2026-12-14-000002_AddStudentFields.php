<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStudentFields extends Migration
{
    private const COLUMNS = [
        'semester'      => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
        'study_program' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        'class_name'    => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
    ];

    public function up(): void
    {
        foreach (['members', 'visits'] as $table) {
            $this->forge->addColumn($table, self::COLUMNS);
        }
    }

    public function down(): void
    {
        foreach (['members', 'visits'] as $table) {
            $this->forge->dropColumn($table, array_keys(self::COLUMNS));
        }
    }
}
