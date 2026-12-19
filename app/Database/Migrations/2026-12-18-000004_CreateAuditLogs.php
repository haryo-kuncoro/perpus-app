<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Audit log: catatan append-only semua aksi penting (tanpa foreign key agar riwayat tetap ada bila pengguna dihapus) */
class CreateAuditLogs extends Migration
{
    public function up(): void
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS audit_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL,
            user_id INT UNSIGNED NULL,
            username VARCHAR(100) NULL,
            category VARCHAR(30) NOT NULL,
            action VARCHAR(60) NOT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'ok',
            entity VARCHAR(40) NULL,
            entity_id VARCHAR(60) NULL,
            summary VARCHAR(500) NOT NULL,
            details MEDIUMTEXT NULL,
            ip VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            PRIMARY KEY (id),
            KEY idx_created (created_at),
            KEY idx_user (user_id, created_at),
            KEY idx_category (category, created_at),
            KEY idx_action (action),
            KEY idx_entity (entity, entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->forge->dropTable('audit_logs', true);
    }
}
