<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user === null) {
    redirect('auth/login.php');
}

redirect(dashboard_path_for_role($user['role']));
