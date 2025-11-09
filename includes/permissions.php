<?php
// includes/permissions.php
// Role -> permissions map
$ROLE_PERMISSIONS = [
    'admin' => [
        'manage_users','assign_roles','create_report','edit_report','delete_report',
        'view_all_reports','approve_report','upload_files','access_dashboard',
        'manage_projects','send_notifications','delete_notifications'
    ],
    'manager' => [
        'create_report','edit_report','view_all_reports','approve_report',
        'access_dashboard','manage_projects','send_notifications'
    ],
    'supervisor' => [
        'create_report','edit_report','view_all_reports','upload_files','send_notifications'
    ],
    'worker' => [
        'create_report','view_own_reports','upload_files'
    ],
];

function role_has($role, $permission) {
    global $ROLE_PERMISSIONS;
    if (!isset($ROLE_PERMISSIONS[$role])) return false;
    return in_array($permission, $ROLE_PERMISSIONS[$role]);
}

function can($permission) {
    if (empty($_SESSION['user_role'])) return false;
    return role_has($_SESSION['user_role'], $permission);
}
