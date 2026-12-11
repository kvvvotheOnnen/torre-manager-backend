<?php

/*
|--------------------------------------------------------------------------
| Enforcement de módulos por capacidad
|--------------------------------------------------------------------------
|
| Relaciona cada capacidad con el módulo que la contiene. El middleware
| `puede:<capacidad>` exige, además de la capacidad, que ese módulo esté
| habilitado para el proyecto activo.
|
| Un módulo nuevo queda protegido por API en cuanto declara aquí sus
| capacidades. Las capacidades sin entrada no dependen del estado de módulos
| (p. ej. `mi_informacion.ver` o `asistente.consultar`).
|
| El superadmin está exento de esta verificación (ver VerificadorModuloProyecto).
|
*/

return [
    'capacidades' => [
        'paqueteria' => [
            'paqueteria.ver',
            'paqueteria.gestionar',
            'paqueteria.ver_historial',
        ],
        'servicios_recomendados' => [
            'servicios.ver',
            'servicios.gestionar',
        ],
        'marketplace' => [
            'marketplace.ver',
            'marketplace.publicar',
            'marketplace.gestionar',
            'marketplace.moderar',
            'marketplace.favoritos',
        ],
        'votaciones' => [
            'votaciones.ver',
            'votaciones.votar',
            'votaciones.gestionar',
        ],
        'solicitudes_residente' => [
            'residentes.gestionar',
        ],
        'cambio_unidad_residente' => [
            'residentes.cambiar_unidad',
            'residentes.liberar_unidad',
            'residentes.ver_historial_unidad',
            'residentes.anexar',
        ],
        'registro_conserjes' => [
            'conserjes.ver',
            'conserjes.gestionar',
        ],
        'registro_empleados' => [
            'empleados.ver',
            'empleados.gestionar',
        ],
        'asistente_ia_admin' => [
            'asistente.gestionar',
        ],
        'instalaciones_extra' => [
            'reservas.solicitar',
            'reservas.gestionar',
            'reservas.configurar_precio',
            'reservas.bloquear',
            'reservas.ver_historial',
            'reservas.ver_recaudacion',
        ],
        'gastos_comunes' => [
            'gastos.ver_propio',
            'gastos.emitir',
            'gastos.configurar',
            'gastos.generar',
            'gastos.ver_historial',
            'gastos.ver_metricas',
            'gastos.ver_pagos',
            'gastos.pagar',
            'gastos.gestionar_multas',
        ],
        'reportes' => [
            'reportes.ver_diario',
            'reportes.generar',
            'reportes.gastos_comunes',
        ],
        'control_acceso' => [
            'control_acceso.bitacora',
            'control_acceso.registrar',
            'control_acceso.mis_visitas',
            'control_acceso.configurar',
        ],
        'alertas_noticias' => [
            'alertas.leer',
            'alertas.publicar',
        ],
    ],
];
