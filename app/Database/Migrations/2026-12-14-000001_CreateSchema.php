<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateSchema extends Migration
{
    private function make(string $table, array $fields, array $keys = [], array $unique = [], array $fks = []): void
    {
        $this->forge->addField(['id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true]] + $fields);
        $this->forge->addPrimaryKey('id');
        foreach ($keys as $k) {
            $this->forge->addKey($k);
        }
        foreach ($unique as $u) {
            $this->forge->addUniqueKey($u);
        }
        foreach ($fks as $f) {
            $this->forge->addForeignKey(...$f);
        }
        $this->forge->createTable($table, true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function up(): void
    {
        $str  = static fn (int $n, bool $null = false) => ['type' => 'VARCHAR', 'constraint' => $n, 'null' => $null];
        $int  = static fn (bool $null = false) => ['type' => 'INT', 'unsigned' => true, 'null' => $null];
        $bool = static fn (int $d) => ['type' => 'TINYINT', 'constraint' => 1, 'default' => $d];
        $dt   = ['type' => 'DATETIME', 'null' => true];
        $now  = ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')];

        $this->make('roles', ['slug' => $str(50), 'name' => $str(80), 'description' => $str(200, true), 'is_system' => $bool(0)], [], ['slug']);
        $this->make('role_permissions', ['role_id' => $int(), 'permission' => $str(60)], [], [['role_id', 'permission']],
            [['role_id', 'roles', 'id', 'CASCADE', 'CASCADE']]);
        $this->make('users', [
            'role_id' => $int(), 'name' => $str(120), 'username' => $str(50), 'email' => $str(150), 'password' => $str(255),
            'active' => $bool(1), 'must_change_password' => $bool(0), 'last_login_at' => $dt, 'created_at' => $now,
        ], [], ['username', 'email'], [['role_id', 'roles', 'id', 'CASCADE', 'RESTRICT']]);
        $this->make('password_resets', ['user_id' => $int(), 'token_hash' => $str(64), 'expires_at' => $dt, 'used_at' => $dt, 'created_at' => $now],
            ['token_hash'], [], [['user_id', 'users', 'id', 'CASCADE', 'CASCADE']]);
        $this->make('members', [
            'member_code' => $str(50), 'name' => $str(150), 'type' => $str(60, true), 'gender' => $str(1, true),
            'institution' => $str(150, true), 'active' => $bool(1), 'created_at' => $now,
        ], ['name'], ['member_code']);
        $this->make('data_sources', [
            'name' => $str(100), 'type' => $str(10), 'active' => $bool(1), 'config' => ['type' => 'TEXT', 'null' => true],
            'cursor_time' => $dt, 'last_run_at' => $dt, 'last_success_at' => $dt, 'last_status' => $str(10, true),
            'last_message' => $str(500, true), 'created_at' => $now,
        ]);
        // source_id: NULL = input manual, 0 = import berkas, >0 = sumber sinkronisasi
        $this->make('visits', [
            'member_id' => $int(true), 'member_code' => $str(50, true), 'name' => $str(150), 'visitor_type' => $str(60, true),
            'gender' => $str(1, true), 'institution' => $str(150, true), 'purpose' => $str(150, true),
            'visited_at' => ['type' => 'DATETIME'], 'source' => $str(10), 'source_id' => $int(true),
            'external_id' => $str(100, true), 'created_by' => $int(true), 'created_at' => $now, 'deleted_at' => $dt,
        ], ['visited_at', ['deleted_at', 'visited_at'], 'member_code'], [['source_id', 'external_id']],
            [['member_id', 'members', 'id', 'CASCADE', 'SET NULL']]);
        $this->make('sync_logs', [
            'source_id' => $int(), 'run_by' => $str(20), 'started_at' => $dt, 'finished_at' => $dt, 'status' => $str(10),
            'fetched' => ['type' => 'INT', 'default' => 0], 'inserted' => ['type' => 'INT', 'default' => 0],
            'skipped' => ['type' => 'INT', 'default' => 0], 'message' => $str(500, true),
        ], ['started_at'], [], [['source_id', 'data_sources', 'id', 'CASCADE', 'CASCADE']]);
        $this->forge->addField(['key' => $str(60), 'value' => ['type' => 'TEXT', 'null' => true]]);
        $this->forge->addPrimaryKey('key');
        $this->forge->createTable('settings', true);
        $this->make('report_templates', ['name' => $str(100), 'is_default' => $bool(0), 'config' => ['type' => 'TEXT'], 'created_at' => $now]);
    }

    public function down(): void
    {
        foreach (['report_templates', 'settings', 'sync_logs', 'visits', 'data_sources', 'members', 'password_resets', 'users', 'role_permissions', 'roles'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
