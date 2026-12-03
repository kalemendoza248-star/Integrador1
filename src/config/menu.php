<?php

/*
| Menú de la aplicación.
|
| Los perfiles de gestión (SUPER_ADMIN, ADMIN y GERENTE) solo ven Dashboard, Empresa contratada
| y Locales (más Trabajadores, necesario para crear usuarios de caja, cocina y despacho).
| Los perfiles operativos (CAJA, COCINA y DESPACHO) ven únicamente su propia pantalla.
|
| Para volver a mostrar un formulario basta quitarlo de 'ocultos_gestion'.
*/
return [
    'perfiles_gestion' => ['SUPER_ADMIN', 'ADMIN', 'GERENTE'],

    'ocultos_gestion' => ['Clientes', 'Reporte', 'POS', 'Pedidos Caja', 'Pedidos Cocina', 'Pedidos Despacho'],

    // El super admin llega al personal desde cada local (Locales -> Personal).
    'ocultos_por_rol' => ['SUPER_ADMIN' => ['Trabajadores']],

    'orden' => ['Dashboard', 'Empresa Contrata', 'Locales', 'Trabajadores'],

    'etiquetas' => [
        'Empresa Contrata' => 'Empresa contratada',
    ],
];
