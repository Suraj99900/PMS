<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

try {
    // Add bank_details to pms_vendors if not exists
    $cols = PmsDB::fetchAll("SHOW COLUMNS FROM pms_vendors LIKE 'bank_details'");
    if (empty($cols)) {
        PmsDB::query("ALTER TABLE pms_vendors ADD COLUMN bank_details TEXT NULL AFTER dl_no");
        echo "Added bank_details to pms_vendors.\n";
    }

    // Create pms_settings if not exists
    PmsDB::query("CREATE TABLE IF NOT EXISTS `pms_settings` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `setting_key` VARCHAR(100) NOT NULL UNIQUE,
        `setting_value` TEXT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB;");
    echo "Ensured pms_settings table exists.\n";

    // Insert default values
    $defaults = [
        'print_header_line1' => 'Jeevan medical',
        'print_header_line2' => 'Shop no 4 jijau market sus pashan road sus,',
        'print_header_line3' => 'goan, opposite Bus stop, Pune, Maharashtra 411021',
        'print_header_line4' => 'Phone: 098505 55063'
    ];

    foreach ($defaults as $k => $v) {
        $vEscaped = PmsDB::escape($v);
        PmsDB::query("INSERT IGNORE INTO pms_settings (setting_key, setting_value) VALUES ('{$k}', '{$vEscaped}')");
    }
    echo "Inserted default settings.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
