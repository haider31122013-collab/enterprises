<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    require_admin($pdo);
}

require_once __DIR__ . '/includes/schema_upgrade.php';
$log = run_enterprise_upgrade($pdo);

if (PHP_SAPI === 'cli') {
    echo "=== Resources Enterprises Upgrade Migration ===\n";
    foreach ($log as $line) {
        echo " - {$line}\n";
    }
    echo "Migration complete.\n";
} else {
    set_flash('success', 'Enterprise database upgrade completed: ' . implode(', ', $log));
    redirect('admin/dashboard.php');
}
