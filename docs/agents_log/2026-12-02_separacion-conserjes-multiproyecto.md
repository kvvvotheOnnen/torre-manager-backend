# 2026-12-02 - Separación de staff y conserjes multi-proyecto

- Fecha: 2026-12-02
- Branch: feature/koke/separacion-conserjes-multiproyecto/2026-12-02 (stacked sobre la rama del ajuste de capacidades del administrador)
- Contexto: se necesitaba que el administrador pudiera crear conserjes solo en el proyecto activo, que un conserje pudiera pertenecer a más de un proyecto y que staff y residentes/propietarios no se mezclaran. Se optó por reutilizar `usuarios` y `proyecto_usuario`, sin migraciones para la fase base.

## Cambios realizados

- Se agregaron las capacidades `conserjes.ver` y `conserjes.gestionar` al rol administrador y se mapearon al módulo global `registro_conserjes`.
- Se agregó la función `registro_conserjes` al catálogo del dashboard.
- Se creó la feature `Conserjes`:
  - entidad de dominio, repositorio e implementación sobre `User` y `ProyectoUsuario`;
  - casos de uso para listar, crear, vincular existente y cambiar estado;
  - controlador `ConserjesController` y FormRequests.
- Endpoints nuevos:
  - `GET /api/admin/conserjes` (capacidad `conserjes.ver`);
  - `POST /api/admin/conserjes` (crea una cuenta nueva con membresía en el proyecto activo);
  - `POST /api/admin/conserjes/vincular` (agrega o reactiva una cuenta de conserje existente);
  - `PATCH /api/admin/conserjes/{usuario}/estado` (activa o desactiva solo la membresía del proyecto activo).
- Se agregó `PoliticaSeparacionRoles` en `Acceso` y consultas de apoyo en los repositorios de membresías y vínculos.
- Se aplicaron guardias para que:
  - un conserje solo se reutilice si su cuenta es conserje y no tiene ocupación;
  - un administrador no se asigne si tiene ocupación o membresía de conserje;
  - el staff no pueda recibir vínculos de unidad.
- Se adaptó la aprobación de solicitudes para traducir el rechazo de separación de roles a un error de solicitud inválida.
- Se agregó el comando de solo lectura `staff:auditar-mezclas`, que reporta cuentas de staff con vínculos de unidad, membresías de ocupación o `residente_id` legacy. No modifica datos.
- Se actualizó la prueba de vínculos que antes permitía asignar un administrador como ocupante; ahora se espera 422.

## Decisiones

- Una identidad puede tener varias membresías; el tipo de cuenta se controla con el rol global y las reglas de creación.
- Un conserje existente se reutiliza solo si ya es conserje; emails de residentes, propietarios o administradores se rechazan.
- El alta de un conserje en un segundo proyecto la realiza el administrador del proyecto destino usando el email existente.
- No se modifican datos históricos: solo se bloquean nuevas mezclas y se ofrece auditoría.
- El contrato laboral y el correo con Resend quedan para la fase de task 10.

## Verificación

- `php artisan test --filter=ConserjesTest`: 11 tests, 35 aserciones.
- `php artisan test --filter='ReservasTest|ControlAccesoTest|GastosComunesPagosTest|FuncionesDashboardTest|CapacidadesTest|AdministradorSinCapacidadesResidenteTest|ConserjesTest|VinculosUnidadTest'`: suite dirigida aprobada.
- Suite completa: 288 de 289 tests. La única falla es `AsistenteTest::test_admin_puede_subir_un_pdf_a_su_proyecto` por permisos del directorio local `storage/app/public/proyectos` (root), sin relación con estos cambios.
- Pint: sin observaciones en los archivos modificados.

## Pendientes

- Ejecutar `php artisan staff:auditar-mezclas` en cada entorno con datos reales y revisar el reporte.
- Implementar contrato y correo de task 10 en una fase posterior.
- Push manual de la rama.
