<?php

return [

    /*
    | The role that may do everything (granted through Gate::before). It cannot
    | be edited or deleted from the panel.
    */
    'super_admin' => 'Super Admin',

    /*
    | Built-in permissions, grouped by module. The seeder creates them, the
    | routes check them, and the panel will not delete or rename them.
    | Format: "<module>.<action>".
    */
    'modules' => [
        'access' => ['label' => 'Access', 'actions' => ['view', 'create', 'update', 'delete']],
        'branches' => ['label' => 'Branches', 'actions' => ['view', 'create', 'update', 'delete']],
        'roles' => ['label' => 'Roles', 'actions' => ['view', 'create', 'update', 'delete']],
        'permissions' => ['label' => 'Permissions', 'actions' => ['view', 'create', 'delete']],
        'logs' => ['label' => 'Logs', 'actions' => ['whatsapp', 'application']],
    ],

];
