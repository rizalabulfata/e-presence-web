<?php

declare(strict_types=1);

return [
    'roles' => [
        'super_admin' => 'Super Administrator (Platform)',
        'foundation' => 'Foundation Board',
        'school_admin' => 'School Administrator',
        'staff' => 'Staff / Educational Personnel',
        'homeroom_teacher' => 'Homeroom Teacher / Educator',
        'guardian' => 'Parent / Guardian',
    ],
    'descriptions' => [
        'super_admin' => 'Full access across all systems, global platform governance, and school tenant management.',
        'foundation' => 'Foundation board member with monitoring access across all schools, aggregate dashboards, and anomalies.',
        'school_admin' => 'Primary school manager for school data, scanner settings, and user access at the school level.',
        'staff' => 'Administrative personnel and gate operators with access to RFID card operations, enrollment, and daily attendance.',
        'homeroom_teacher' => 'Class educators with verification access to class attendance and student leave requests.',
        'guardian' => 'Parent or guardian with student attendance monitoring access and leave request submissions.',
    ],
    'fields' => [
        'order' => 'Order / Hierarchy Level',
        'order_help' => 'Lower numbers indicate higher privilege hierarchy (1 = Super Admin, 2 = School Admin).',
    ],
    'actions' => [
        'view_matrix' => 'View Permission Matrix',
        'reset_default' => 'Reset to Default',
        'reset_modal_heading' => 'Reset System Role to Default Permissions',
        'reset_desc_intro' => "Role ':name' will be reverted to the default system permission matrix.\n\n",
        'reset_desc_added' => 'Custom permissions to be removed: :perms',
        'reset_desc_missing' => 'Default permissions to be restored: :perms',
        'reset_desc_match' => 'This role already matches the system defaults.',
        'reset_success_title' => 'Role Reset',
        'reset_success_body' => 'Role :name has been restored to default permissions.',
        'forbidden_higher_role' => 'You do not have permission to edit a role with higher hierarchy privilege.',
    ],
];
