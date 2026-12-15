<?php

/*
| Module catalogue mirroring the reference system's two-level permission tree.
| Each feature key is a permission name. Features with a "route" appear in the
| sidebar; features without one are action-only rights (e.g. approval tiers).
*/

return [

    'dashboard' => [
        'label' => 'Dashboard',
        'icon' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6Zm0 9.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6Zm0 9.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
        'features' => [
            'dashboard.view' => ['label' => 'Overview', 'route' => 'dashboard'],
            'dashboard.collections' => ['label' => 'Collection Analysis', 'route' => 'dashboard.collections'],
            'dashboard.groups' => ['label' => 'Group Analysis', 'route' => 'dashboard.groups'],
            'dashboard.analytics' => ['label' => 'Analytical Dashboard', 'route' => 'dashboard.analytics'],
        ],
    ],

    'customers' => [
        'label' => 'Customer Management',
        'icon' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'features' => [
            'customers.view' => ['label' => 'Approved Customers', 'route' => 'customers.index'],
            'customers.register' => ['label' => 'Register Customer', 'route' => 'customers.create'],
            'customers.approve' => ['label' => 'Awaiting Approval', 'route' => 'customers.pending'],
            'customers.statement' => ['label' => 'Customer Statement', 'route' => 'customers.statement'],
            'customers.groups' => ['label' => 'Groups', 'route' => 'groups.index'],
            'customers.migrate' => ['label' => 'Customer Migration', 'route' => 'customers.migration'],
            'customers.map' => ['label' => 'Maps', 'route' => 'customers.map'],
        ],
    ],

    'loans' => [
        'label' => 'Loan Management',
        'icon' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z',
        'features' => [
            'loans.view' => ['label' => 'All Loans', 'route' => 'loans.index'],
            'loans.calculator' => ['label' => 'Loan Calculator', 'route' => 'loans.calculator'],
            'loans.book' => ['label' => 'Book Loan', 'route' => 'loans.create'],
            'loans.schedule' => ['label' => 'Loan Schedule', 'route' => 'loans.schedule'],
            'loans.declined' => ['label' => 'Declined Applications', 'route' => 'loans.declined'],
            'loans.statement' => ['label' => 'Loan Statement', 'route' => 'loans.statement'],
            'loans.excess-recon' => ['label' => 'Excess Amount Recon', 'route' => 'loans.excess'],
            'loans.settings' => ['label' => 'Loan Settings', 'route' => 'loans.settings'],
            'loans.approve-officer' => ['label' => 'Field Officer Approval'],
            'loans.approve-branch' => ['label' => 'Branch Approval'],
            'loans.approve-region' => ['label' => 'Region Approval'],
            'loans.approve-company' => ['label' => 'Company Approval'],
            'loans.rebook' => ['label' => 'Rebook Loan'],
            'loans.reverse' => ['label' => 'Active Loan Reversal'],
            'loans.reschedule' => ['label' => 'Loan Reschedule'],
        ],
    ],

    'group-loans' => [
        'label' => 'Group Loan Management',
        'icon' => 'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z',
        'features' => [
            'group-loans.view' => ['label' => 'Group Loans', 'route' => 'group-loans.index'],
            'group-loans.book' => ['label' => 'Book Group Loan', 'route' => 'group-loans.create'],
        ],
    ],

    'loan-limits' => [
        'label' => 'Loan Limit Management',
        'icon' => 'M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75',
        'features' => [
            'loan-limits.manage' => ['label' => 'Loan Limits', 'route' => 'loan-limits.index'],
        ],
    ],

    'penalties' => [
        'label' => 'Penalty Management',
        'icon' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
        'features' => [
            'penalties.manage' => ['label' => 'Penalty Rules', 'route' => 'penalties.index'],
        ],
    ],

    'accounts' => [
        'label' => 'Accounts and Finance',
        'icon' => 'M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z',
        'features' => [
            'accounts.suspended' => ['label' => 'Suspended Transactions', 'route' => 'accounts.suspended'],
            'accounts.recon' => ['label' => 'Manual Recon', 'route' => 'accounts.recon'],
            'accounts.transfers' => ['label' => 'Account Transfers', 'route' => 'accounts.transfers'],
            'accounts.mpesa-search' => ['label' => 'Search M-Pesa Code', 'route' => 'accounts.mpesa-search'],
        ],
    ],

    'expenses' => [
        'label' => 'Expense Management',
        'icon' => 'M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0c1.1.128 1.907 1.077 1.907 2.185Z',
        'features' => [
            'expenses.manage' => ['label' => 'Expenses', 'route' => 'expenses.index'],
        ],
    ],

    'reports' => [
        'label' => 'Report Management',
        'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
        'features' => [
            'reports.browse' => ['label' => 'Report Browser', 'route' => 'reports.index'],
        ],
    ],

    'documents' => [
        'label' => 'Document Manager',
        'icon' => 'M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z',
        'features' => [
            'documents.manage' => ['label' => 'Documents', 'route' => 'documents.index'],
        ],
    ],

    'hr' => [
        'label' => 'HR Management',
        'icon' => 'M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z',
        'features' => [
            'hr.staff' => ['label' => 'Staff Records', 'route' => 'hr.staff'],
            'hr.leave' => ['label' => 'Leave', 'route' => 'hr.leave'],
        ],
    ],

    'pm' => [
        'label' => 'Performance Management',
        'icon' => 'M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941',
        'features' => [
            'pm.targets' => ['label' => 'Targets & KPIs', 'route' => 'pm.targets'],
        ],
    ],

    'company' => [
        'label' => 'Company Management',
        'icon' => 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
        'features' => [
            'company.companies' => ['label' => 'Companies', 'route' => 'companies.index'],
            'company.sms' => ['label' => 'Adhoc SMS', 'route' => 'sms.index'],
        ],
    ],

    'setup' => [
        'label' => 'Setup Management',
        'icon' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        'features' => [
            'setup.products' => ['label' => 'Loan Products', 'route' => 'products.index'],
            'setup.branches' => ['label' => 'Regions & Branches', 'route' => 'branches.index'],
            'setup.manage-branches' => ['label' => 'Create & Edit Regions and Branches'],
            'setup.devices' => ['label' => 'Device Setups', 'route' => 'devices.index'],
        ],
    ],

    'device-financing' => [
        'label' => 'Device Financing',
        'icon' => 'M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3',
        'features' => [
            'device-financing.manage' => ['label' => 'Device Loans', 'route' => 'device-financing.index'],
        ],
    ],

    'finsights' => [
        'label' => 'Finsights',
        'icon' => 'M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z',
        'features' => [
            'finsights.analyse' => ['label' => 'Statement Analysis', 'route' => 'finsights.index'],
        ],
    ],

    'users' => [
        'label' => 'User Management',
        'icon' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
        'features' => [
            'users.view' => ['label' => 'Users', 'route' => 'users.index'],
            'users.manage' => ['label' => 'Create & Edit Users'],
        ],
    ],

    'roles' => [
        'label' => 'Role Management',
        'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        'features' => [
            'roles.view' => ['label' => 'Roles', 'route' => 'roles.index'],
            'roles.manage-permissions' => ['label' => 'Manage Permissions'],
        ],
    ],

];
