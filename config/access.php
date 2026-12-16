<?php

/*
| Module / permission catalogue. The seeder (and Admin > Module Permissions > "Sync") copies this into the
| `permissions` table; from then on everything (matrix UI, roles, overrides, enforcement) reads MySQL.
| Permission name = "<module>.<action>". Only actions listed for a module exist for it.
*/
$actions = [
    'view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'archive' => 'Archive',
    'approve' => 'Approve', 'reject' => 'Reject', 'confirm' => 'Confirm', 'cancel' => 'Cancel', 'verify' => 'Verify',
    'download' => 'Download', 'print' => 'Print', 'export' => 'Export', 'manage' => 'Manage',
    'view_sensitive' => 'View Sensitive Info', 'generate' => 'Generate', 'deactivate' => 'Deactivate',
    'reset_password' => 'Reset Password', 'assign' => 'Assign Records',
];

return [
    'actions' => $actions,

    'modules' => [
        'dashboard' => ['label' => 'Dashboard', 'actions' => ['view']],
        'bookings' => ['label' => 'Yatra Bookings', 'actions' => ['view', 'create', 'edit', 'delete', 'archive', 'confirm', 'cancel']],
        'passengers' => ['label' => 'Passenger Management', 'actions' => ['view', 'edit', 'view_sensitive']],
        'booking_status' => ['label' => 'Booking Status Management', 'actions' => ['view', 'manage']],
        'tickets' => ['label' => 'Ticket Generation', 'actions' => ['download', 'print']],
        'documents' => ['label' => 'Passenger Documents', 'actions' => ['view', 'create', 'edit', 'download', 'delete', 'view_sensitive']],
        'doc_verification' => ['label' => 'Document Verification', 'actions' => ['view', 'verify', 'approve', 'reject']],
        'payments' => ['label' => 'Payment Management', 'actions' => ['view', 'create', 'edit', 'approve']],
        'receipts' => ['label' => 'Payment Receipts', 'actions' => ['view', 'generate', 'download', 'print']],
        'refunds' => ['label' => 'Refund Management', 'actions' => ['view', 'create', 'approve']],
        'schedule' => ['label' => 'Yatra Schedule', 'actions' => ['view', 'create', 'edit', 'delete']],
        'destinations' => ['label' => 'Destination Management', 'actions' => ['view', 'create', 'edit', 'delete']],
        'gallery' => ['label' => 'Photo Gallery', 'actions' => ['view', 'create', 'edit', 'delete']],
        'content' => ['label' => 'Website Content', 'actions' => ['view', 'edit']],
        'reports' => ['label' => 'Reports and Exports', 'actions' => ['view', 'print', 'export']],
        'settings' => ['label' => 'Website Settings', 'actions' => ['manage']],
        'staff' => ['label' => 'Staff Management', 'actions' => ['view', 'create', 'edit', 'deactivate', 'archive', 'reset_password', 'assign']],
        'roles' => ['label' => 'Role Management', 'actions' => ['view', 'manage']],
        'permissions' => ['label' => 'Permission Management', 'actions' => ['view', 'manage']],
        'audit' => ['label' => 'Audit Logs', 'actions' => ['view', 'export']],
    ],

    // Protected role: bypasses every check, cannot be edited/deleted/assigned through the UI.
    'super_role' => 'Super Admin',

    /*
    | Initial role templates (editable by the Super Admin afterwards). '*' = every action of a module.
    */
    'role_templates' => [
        'Admin' => [
            'scope' => 'all',
            'grants' => [
                'dashboard' => '*', 'bookings' => '*', 'passengers' => '*', 'booking_status' => '*', 'tickets' => '*', 'documents' => '*',
                'doc_verification' => '*', 'payments' => ['view', 'create', 'edit'], 'receipts' => '*', 'refunds' => ['view', 'create'],
                'schedule' => '*', 'destinations' => '*', 'gallery' => '*', 'content' => '*', 'reports' => '*',
                'staff' => ['view'], 'roles' => ['view'], 'permissions' => ['view'], 'audit' => ['view'],
            ],
        ],
        'Booking Manager' => [
            'scope' => 'all',
            'grants' => ['dashboard' => '*', 'bookings' => '*', 'passengers' => '*', 'booking_status' => '*', 'tickets' => '*', 'reports' => ['view']],
        ],
        'Booking Staff' => [
            'scope' => 'own',
            'grants' => ['dashboard' => ['view'], 'bookings' => ['view', 'create'], 'passengers' => ['view', 'edit', 'view_sensitive'], 'tickets' => ['download', 'print']],
        ],
        'Payment Manager' => [
            'scope' => 'all',
            'grants' => ['dashboard' => ['view'], 'bookings' => ['view'], 'passengers' => ['view', 'view_sensitive'], 'payments' => ['view', 'create', 'edit'],
                'receipts' => '*', 'refunds' => ['view', 'create'], 'reports' => ['view', 'print']],
        ],
        'Accountant' => [
            'scope' => 'all',
            'grants' => ['dashboard' => ['view'], 'bookings' => ['view'], 'payments' => ['view'], 'receipts' => ['view', 'download', 'print'],
                'refunds' => ['view'], 'reports' => '*'],
        ],
        'Document Verification Staff' => [
            'scope' => 'assigned',
            'grants' => ['dashboard' => ['view'], 'passengers' => ['view'], 'documents' => ['view'], 'doc_verification' => '*'],
        ],
        'Report Manager' => [
            'scope' => 'all',
            'grants' => ['dashboard' => ['view'], 'reports' => '*'],
        ],
        'Custom Staff' => [
            'scope' => 'own',
            'grants' => ['dashboard' => ['view']],
        ],
    ],
];
