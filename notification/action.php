<?php
@require_once __DIR__ . '/../common/include/db.php';

function ensureNotificationTable(Database $db): void
{
    $sql = "
        CREATE TABLE IF NOT EXISTS notification_tasks (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            notification_type ENUM('SMS','EMAIL') NOT NULL,
            recipient VARCHAR(255) NOT NULL,
            payload JSON NULL,
            status ENUM('PENDING','SENT','FAILED') DEFAULT 'PENDING',
            retry_count INT DEFAULT 0,
            last_error TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sent_at TIMESTAMP NULL,
            INDEX idx_status (status),
            INDEX idx_type (notification_type)
        )
    ";

    $db->get_query($sql);
}


