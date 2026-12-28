<?php
/**
 * bookMaker-specific test identities. Roles are app-side: each book's
 * localData/admins.json lists BARE netIDs, and sourceFiles/api/isAdmin.php
 * compares them against $_SERVER['mail'] — so in this app's data model the
 * "mail" attribute carries the netID. The admin persona mirrors that so the
 * admin/superUser gates are exercisable locally. Local-dev only.
 */
return [
    'admin:adminpass' => [
        'cn' => ['pstdenis'],
        'eppn' => ['pstdenis@stonybrook.edu'],
        'mail' => ['pstdenis'],
        'givenName' => ['Paul'],
        'nickname' => ['Paul'],
        'sn' => ['St. Denis'],
        'displayName' => ['Paul St. Denis'],
        'affiliation' => ['faculty@stonybrook.edu'],
    ],
];
