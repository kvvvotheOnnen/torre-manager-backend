<?php

/*
|--------------------------------------------------------------------------
| Mapa de capacidades por rol
|--------------------------------------------------------------------------
|
| Único lugar donde se relaciona un rol con lo que puede hacer. Los módulos
| y el middleware preguntan por capacidad, nunca por nombre de rol.
|
| Si mañana cambian los roles, solo se edita este archivo.
| El comodín '*' concede todas las capacidades.
|
*/

return [
    'roles' => [
        'superadmin' => ['*'],

        'administrador' => [
            'control_acceso.bitacora',
            'control_acceso.registrar',
            'control_acceso.configurar',
            'alertas.leer',
            'alertas.publicar',
            'reservas.gestionar',
            'reservas.configurar_precio',
            'reservas.bloquear',
            'reservas.ver_historial',
            'reservas.ver_recaudacion',
            'gastos.emitir',
            'gastos.configurar',
            'gastos.generar',
            'gastos.ver_historial',
            'gastos.ver_metricas',
            'gastos.ver_pagos',
            'gastos.gestionar_multas',
            'reportes.ver_diario',
            'reportes.generar',
            'reportes.gastos_comunes',
            'residentes.gestionar',
            'residentes.cambiar_unidad',
            'residentes.liberar_unidad',
            'residentes.ver_historial_unidad',
            'residentes.anexar',
            'conserjes.ver',
            'conserjes.gestionar',
            'empleados.ver',
            'empleados.gestionar',
            'asistente.gestionar',
            'paqueteria.ver',
            'paqueteria.gestionar',
            'paqueteria.ver_historial',
            'servicios.ver',
            'servicios.gestionar',
            'marketplace.ver',
            'marketplace.publicar',
            'marketplace.gestionar',
            'marketplace.moderar',
            'marketplace.aprobar',
            'votaciones.ver',
            'votaciones.gestionar',
            'notificaciones.ver',
        ],

        'conserje' => [
            'control_acceso.bitacora',
            'control_acceso.registrar',
            'alertas.leer',
            'reservas.gestionar',
            'reservas.bloquear',
            'reservas.ver_historial',
            'residentes.gestionar',
            'paqueteria.ver',
            'paqueteria.gestionar',
            'paqueteria.ver_historial',
            'servicios.ver',
            'marketplace.ver',
            'marketplace.moderar',
            'marketplace.aprobar',
            'notificaciones.ver',
        ],

        'propietario' => [
            'unidades.solicitar_adicional',
            'control_acceso.mis_visitas',
            'alertas.leer',
            'reservas.solicitar',
            'gastos.ver_propio',
            'gastos.pagar',
            'mi_informacion.ver',
            'asistente.consultar',
            'paqueteria.ver',
            'servicios.ver',
            'marketplace.ver',
            'marketplace.publicar',
            'marketplace.favoritos',
            'votaciones.ver',
            'votaciones.votar',
            'notificaciones.ver',
        ],

        'residente' => [
            'control_acceso.mis_visitas',
            'alertas.leer',
            'reservas.solicitar',
            'gastos.ver_propio',
            'gastos.pagar',
            'mi_informacion.ver',
            'asistente.consultar',
            'paqueteria.ver',
            'servicios.ver',
            'marketplace.ver',
            'marketplace.publicar',
            'marketplace.favoritos',
            'votaciones.ver',
            'votaciones.votar',
            'notificaciones.ver',
        ],
    ],
];
