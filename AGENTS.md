# Torre Manager - Contexto para el Agente de IA y Directrices de Arquitectura

> **Regla de Sincronización (obligatoria):** este archivo es el **documento maestro** y vive en la raíz del monorepo (`/home/koke/code/torre-manager/AGENTS.md`). **Toda actualización que se realice aquí debe reflejarse de inmediato en el `AGENTS.md` de ambos repositorios** (`torre-manager-backend/AGENTS.md` y `torre_manager_frontend/AGENTS.md`). Los tres archivos deben permanecer **idénticos** y están versionados en Git; nunca editar el `AGENTS.md` de un repositorio de forma aislada. Tras cualquier cambio, copiar el maestro a ambos repos y commitear.
> 
> **Regla de ramas en git:** toda task encontrada en task.md en la ruta que contiene ambos repositorios debe tener su propia rama con el formato "feature/[nombredelusuario]/[nombretask]/[fechadeldia]'", si no hay antecedentes o seguridad del nombre del usuario, preguntar antes de crear de la rama. los push al repositorio se hacen manuales, todo lo demas como creacion de la rama, git adds, git commits, lo puede hacer el agente.

## 1. Visión General del Proyecto

**Torre Manager** es una plataforma SaaS escalable (Móvil y Web) diseñada para la administración de condominios y edificios. Reemplaza sistemas heredados proporcionando funcionalidades modulares como control de acceso, reserva de áreas comunes (Quincho), trazabilidad de paquetería y pago de gastos comunes en línea.

## 2. Paradigma Arquitectónico: Clean Architecture y Feature-First

Tanto el Backend (Laravel) como el Frontend (Flutter) deben adherirse estrictamente a **Clean Architecture** agrupada por **Funcionalidades (Enfoque Feature-First)**. Esto garantiza una alta modularidad, permitiendo activar o desactivar módulos por recinto (SaaS Multi-Tenant) mediante Feature Flags.

### 2.1 La Regla de Dependencia

* **Capa de Dominio (Core):** Entidades, Casos de Uso e Interfaces de Repositorios. Debe ser 100% agnóstica a frameworks, bases de datos o la interfaz de usuario.
* **Capa de Datos (Data):** Implementaciones de Repositorios, Fuentes de Datos (llamadas API/consultas DB) y Modelos (DTOs).
* **Capa de Presentación/Aplicación:** Componentes de UI, Gestión de Estado (Flutter) y Controladores HTTP/Rutas (Laravel).

### 2.2 Plantilla de Estructura de Directorios por Feature

Cada nueva funcionalidad (ej. `Paqueteria`, `Quincho`, `Auth`) debe seguir esta estructura interna:

* `/Domain`
  * `/Entities`
  * `/UseCases`
  * `/Repositories` (Interfaces)
* `/Data`
  * `/Models` (DTOs)
  * `/DataSources`
  * `/Repositories` (Implementaciones)
* `/Presentation` (UI y Estado / Controladores HTTP)

### 2.3 Taxonomía de Módulos y Feature Flags por Proyecto

El sistema distingue dos tipos de módulos y no deben mezclarse:

1. **Módulos por defecto o globales**
   - Están disponibles por defecto para todos los proyectos existentes y futuros.
   - No se persisten como habilitados en `proyectos.modulos`; su fuente de verdad de definición es el catálogo backend (`ModuloGeneral`).
   - Solo el superadmin puede deshabilitarlos por proyecto. El estado deshabilitado se persiste en `proyectos.modulos_deshabilitados` (json, IDs de `ModuloGeneral`); ausencia del ID significa habilitado.
   - El dashboard, sus funciones y la edición de proyecto del superadmin deben respetar ese estado. La autorización de endpoints sigue resolviéndose por capacidades; el estado del módulo no reemplaza la validación de capacidades.
   - Agregar uno nuevo requiere modificar el catálogo backend y su entrada visual/ruta en el frontend; no requiere migración de base de datos.

2. **Módulos configurables por proyecto**
   - Se persisten exclusivamente en `proyectos.modulos`.
   - Se habilitan o deshabilitan durante la creación o edición del proyecto.
   - Su fuente de verdad de definición es `ModuloSistema`.
   - Un módulo configurable ausente del proyecto se muestra bloqueado en el dashboard y no debe permitir navegación funcional.

**Reglas obligatorias:**

- No agregar módulos globales a `ModuloSistema`.
- El catálogo canónico se expone desde backend mediante `GET /api/dashboard/modulos`; el frontend no debe hardcodear la lista.
- El dashboard muestra siempre los módulos globales definidos en el catálogo, habilitados salvo que el superadmin los haya deshabilitado para el proyecto activo, y muestra los configurables habilitados o bloqueados según el proyecto activo.
- Ocultar o bloquear un módulo en el frontend no es un control de seguridad. Todo endpoint de un módulo, global o configurable, debe validar en backend que el módulo esté habilitado para el proyecto activo.
- La verificación se resuelve con el contrato `Features\Dashboard\Domain\Contracts\VerificadorModulo`. Por defecto es automática en el middleware `puede:<capacidad>`: el mapa capacidad→módulo vive en `config/modulos.php`. Para rutas sin capacidad se usa el middleware `modulo:<id>`.
- El superadmin está exento de la verificación de estado de módulo; su autorización se resuelve por capacidades (comodín `*`).
- Un módulo nuevo debe declarar sus capacidades en `config/capacidades.php` y su relación capacidad→módulo en `config/modulos.php`; así queda protegido en API para todos sus endpoints sin cambios adicionales en rutas.
- La verificación debe ser fail-safe: un identificador de módulo desconocido o un proyecto inaccesible se deniegan.
- La gestión de infraestructura es una capacidad exclusiva de superadmin. No debe incluirse en el catálogo ni en el dashboard de administrador, y todos sus endpoints deben exigir el rol `superadmin` en backend.
- Los módulos de operación administrativa (paquetería, instalaciones extra, gastos comunes, control de acceso y afines) se definen en `ModuloGeneral`; no se agregan a `ModuloSistema` ni se persisten por proyecto.

### 2.4 Modelo de Propiedad, Ocupación y Acceso Multi-Proyecto

La propiedad y la ocupación son relaciones contextuales entre una persona, una unidad y un proyecto. No son atributos globales del usuario.

**Fuentes de verdad:**

- `proyecto_usuario`: pertenencia y rol por proyecto (`administrador`, `residente`, `conserje`, `propietario`). UNIQUE `(proyecto_id, usuario_id)`.
- `unidad_usuario`: vínculo histórico entre usuario y unidad (`propietario`, `arrendatario`, `residente`, `familiar`), con `fecha_inicio`, `fecha_fin` y `es_actual`.
- `proyectos.modulos`: solo módulos configurables. Los módulos operativos se definen en `ModuloGeneral`.

**Reglas obligatorias:**

- No crear tablas `propietarios` ni `habitantes`, ni un booleano `usuarios.propietario`. Una misma persona puede ser propietaria en un proyecto y arrendataria en otro.
- Un usuario puede tener múltiples unidades en un mismo proyecto. La unicidad es por unidad y tipo de vínculo, no por usuario.
- Propietario y ocupante pueden coexistir en la misma unidad.
- `usuarios.rol` y `usuarios.proyecto_id` son legado/fallback; no deben ser la fuente principal de autorización.
- `unidades_principales.residente_id` es legado de transición; no crear nuevas reglas de negocio sobre esa columna.
- El proyecto activo se resuelve por `X-Proyecto-Id` y membresía (`proyecto_usuario`).
- Para funciones exclusivas del propietario, validar en backend el recurso concreto:
  1. el usuario tiene acceso al proyecto activo;
  2. la unidad pertenece a ese proyecto;
  3. existe un `unidad_usuario` activo con `tipo_vinculo = propietario` para ese usuario y esa unidad.
- No autorizar solo con `usuarios.rol === 'propietario'` ni solo con el rol de membresía.
- El middleware `role.proyecto` valida roles por proyecto, pero no reemplaza la validación de propiedad sobre la unidad.
- Usar los servicios y casos de uso de `src/Features/Acceso` o policies equivalentes; no duplicar consultas de vínculos en controladores.
- Toda función de propietario debe probar: propietario de la unidad, usuario de otro proyecto, ocupante no propietario y usuario sin vínculo.
- Mientras existan columnas/tablas legacy, mantener compatibilidad o justificar su migración. No eliminarlas sin una fase aprobada.

### 2.5 Funciones, Capacidades y Ámbito

Todo módulo nuevo se expone como **función** declarada en el catálogo del backend (`config/funciones.php`), con su ámbito y las capacidades que exige.

- El dashboard se compone desde `GET /api/dashboard/funciones`; no se agregan listas de módulos por rol en el frontend.
- La autorización se expresa como capacidad (`verbo.recurso`, p. ej. `control_acceso.registrar`), nunca como nombre de rol dentro de la lógica del módulo. El mapa rol→capacidad vive en `config/capacidades.php`.
- El acceso a un recurso concreto se resuelve con `ResolutorAmbito` (`proyecto`, `unidad`, `propio`); no se consultan vínculos directamente en controladores ni pantallas.
- Los endpoints de módulos nuevos usan el middleware `puede:<capacidad>`; `role.proyecto` queda para los módulos existentes.
- Cambiar roles, jerarquía o agrupación de unidades no debe requerir cambios en un módulo: solo en el mapa de capacidades o en la implementación del resolvedor.
- Los módulos previos al contrato (paquetería, mi-información, gestión de residentes) mantienen su autorización actual hasta una migración explícita.

## 3. Especificaciones del Backend (Laravel 11 API RESTful)

* **Rol:** Proveedor de API puro. Sin vistas web (Vite/Blade eliminados).
* **Ubicación de la Lógica Core:** Un directorio personalizado `src/` en la raíz del proyecto maneja las capas de Dominio y Datos de Clean Architecture. Está mapeado en `composer.json` bajo `psr-4` como `"Features\\": "src/"`.
* **Infraestructura:** El directorio `app/` por defecto de Laravel se usa estrictamente para la infraestructura del framework (Middlewares, Providers y Controladores HTTP delgados).
* **Autenticación y Seguridad:** Gestionada vía Laravel Sanctum (JWT/Tokens).
* **Base de Datos:** MySQL/PostgreSQL mediante Eloquent ORM.

### 3.1 Gestión de Base de Datos, Datos de Prueba y Sincronización

- **Estándar Obligatorio (Migrations, Factories y Seeders):** Para cualquier cambio estructural o inserción de datos (dummy o estáticos), el agente debe utilizar estrictamente el ecosistema nativo de Laravel. **Queda terminantemente prohibido** sugerir, generar o utilizar scripts `.sql` manuales para compartir datos entre los entornos de los desarrolladores.

- **Sincronización Local:** Todo dato de prueba masivo debe programarse mediante **Factories** y ejecutarse a través de **Seeders**. El agente debe asumir que la sincronización de la base de datos local (PostgreSQL en Docker) entre desarrolladores se realiza exclusivamente mediante el comando `php artisan migrate:fresh --seed`.

- **Seguridad y Credenciales:** Ningún Seeder versionado en el repositorio debe contener contraseñas o tokens sensibles en duro (hardcoded). Cualquier Seeder que cree usuarios administradores o requiera credenciales vitales debe inyectarlas leyendo el archivo de entorno, utilizando el formato `env('KEY', 'valor_default_desarrollo')`. Solo los datos "basura" (dummy) pueden generarse sin validación de entorno.

### 3.2 Almacenamiento de Archivos

- Toda lectura o escritura de archivos pasa por el puerto `Features\Archivos\Domain\Contracts\AlmacenArchivos` (`guardar`, `reemplazar`, `eliminar`, `url`, `existe`). Prohibido usar `Storage` directamente en controladores, repositorios o modelos nuevos.
- La implementación activa es `AlmacenEnDisco`. Para imágenes y adjuntos de comunicados se configura `ARCHIVOS_DRIVER=s3` y `ARCHIVOS_DISCO=s3` con el disco `s3` (requiere `league/flysystem-aws-s3-v3`); sin esas variables se usa el disco local `public`.
- Los PDFs del asistente se mantienen en un disco local (`ARCHIVOS_DOCUMENTOS_DISCO`, por defecto `public`) mediante bindings contextuales, porque la extracción de texto necesita `rutaFisica()`.
- La configuración vive en `config/archivos.php`: `driver`, `disco`, `documentos_disco`, `max_kb` (5 MB por imagen) y `carpetas` permitidas (`paquetes`, `servicios`, `marketplace`, `comunicados`).
- Los archivos se guardan en `{carpeta}/{proyecto_id}/` y la base de datos persiste solo la ruta relativa; las URLs se resuelven con `url()` para no acoplar al disco. La carpeta `proyectos/` queda reservada a documentos del asistente y no se escanea en la limpieza de imágenes.
- Los huérfanos se limpian con `php artisan archivos:limpiar-huerfanos` (diario a las 03:00); el comando revisa referencias de paquetes, trabajadores, marketplace y comunicados, nunca borra un archivo referenciado y admite `--dry-run`.
- La migración inicial a S3 se hace con `php artisan archivos:migrar-a-s3 --dry-run` y luego sin `--dry-run`; copia las carpetas administradas sin borrar el origen.
- No se redimensionan imágenes en el servidor: el contenedor no incluye GD ni Imagick. El límite se valida en la petición.

## 4. Especificaciones del Frontend (Flutter)

* **Rol:** Cliente multiplataforma (Android, iOS, Web).
* **Gestión de Estado:** `flutter_bloc` / Patrón BLoC.
* **Red (Networking):** Cliente HTTP `dio` configurado con interceptores para inyectar los tokens JWT en las cabeceras.
* **Enrutamiento:** `go_router` con enrutamiento declarativo y protecciones RBAC (Control de Acceso Basado en Roles).
* **Nombre de la App Core:** `TorreManagerApp` (Sin nombres de clientes estáticos en el código).

### 4.1 Flujo Estricto de Comunicación y Transformación de Datos (Backend a Flutter)

Para garantizar el desacoplamiento absoluto que exige Clean Architecture, la comunicación entre la API RESTful (Laravel) y el cliente multiplataforma (Flutter) debe someterse a un flujo estricto de transformación de datos. Está rigurosamente prohibido que la Capa de Dominio tenga conocimiento alguno sobre formatos de red (JSON), protocolos HTTP o librerías externas.

El ciclo de vida de los datos (desde el JSON entrante hasta la Entidad en memoria) debe respetar la siguiente cadena de responsabilidades:

1. **Fuentes de Datos Externas (DataSources - Capa de Datos):**
   
   - Son las *únicas* clases autorizadas dentro de la arquitectura para importar y utilizar el cliente HTTP `dio`.
   
   - Su responsabilidad exclusiva es ejecutar las llamadas a los endpoints de Laravel, capturar las respuestas crudas en formato JSON, y procesar los códigos de estado HTTP (ej. capturar errores 40x/50x y lanzar excepciones específicas de infraestructura).
   
   - **Restricción:** Un DataSource jamás retorna una Entidad de Dominio; siempre debe retornar un Modelo de Datos (DTO) o lanzar una Excepción.

2. **Modelos de Datos / DTOs (Capa de Datos):**
   
   - Actúan como el puente serializable entre la respuesta del servidor y la aplicación. Representan la estructura exacta del JSON devuelto por la API.
   
   - Tienen el monopolio de la lógica de serialización y deserialización. Son las únicas clases que deben contener los métodos constructores de fábrica `fromJson(Map<String, dynamic> json)` y `toJson()`.
   
   - Estos modelos suelen heredar de la Entidad pura correspondiente, añadiéndole exclusivamente la capacidad de parsing.

3. **Implementación de Repositorios (Capa de Datos):**
   
   - Operan como el "traductor" y la barrera anticorrupción final antes de llegar al Dominio.
   
   - Su flujo de trabajo es el siguiente: 1) Invocan al DataSource. 2) Reciben el Modelo/DTO instanciado con los datos de la red. 3) **Mapean** o extraen de ese DTO únicamente los atributos necesarios para construir una Entidad pura. 4) Retornan la Entidad viva a la Capa de Dominio.

**Regla Cero de Aislamiento para el Agente:** *Bajo ninguna circunstancia las Entidades puras ubicadas en `/Domain/Entities` deben contener métodos de parsing (`fromJson()`, `toJson()`), constructores que reciban diccionarios JSON, ni dependencias de paquetes como `dio` o anotaciones de serialización. La Capa de Dominio debe permanecer 100% agnóstica a la existencia de una API.*

## 5. Estado Actual del Proyecto

* **Repositorio Backend:** Inicializado. Recursos frontend eliminados. Rutas API habilitadas. Directorio `src/` creado y mapeado.
* **Repositorio Frontend:** Inicializado. App de contador por defecto limpiada. Dependencias base instaladas (`dio`, `go_router`, `flutter_bloc`, `equatable`, `shared_preferences`). Directorios base (`core/`, `features/`) creados. `.gitignore` actualizado para secretos y Firebase.

## 6. Próximos Pasos Inmediatos para el Agente de IA

1. Comenzar la implementación de la **Capa de Dominio** para la primera funcionalidad core (ej. `Auth` o `Paqueteria`).
2. Crear las **Entidades** puras (ej. `Usuario`, `Encomienda`).
3. Crear los **Casos de Uso** que contienen las reglas de negocio.
4. Definir las **Interfaces de los Repositorios** (Contratos).
   *Regla: No implementar Modelos de Datos, Fuentes de Datos o UI/Controladores hasta que la capa de Dominio de la funcionalidad específica esté completa y revisada.*

## 7. Bitácoras de Agentes y Logs del Sistema

Son dos cosas **distintas** y no deben confundirse: la bitácora es documentación versionada del trabajo del agente; los logs del sistema son salida de ejecución **no versionada**.

### 7.1 Bitácora de Agentes (obligatoria)

* **Qué es:** registro narrativo del trabajo realizado por el agente de IA en cada repositorio (qué se hizo, decisiones de diseño, verificación y pendientes).
* **Ubicación:** `docs/agents_log/` en la raíz de **cada** repositorio (`torre-manager-backend` y `torre_manager_frontend`). Está **versionada en Git**.
* **Uso obligatorio:** al cerrar cada paso o hito, el agente **DEBE crear o actualizar** la bitácora correspondiente **antes** de dar la tarea por terminada. No es opcional.
* **Nomenclatura:** `YYYY-MM-DD_modulo_descripcion.md` (ej. `2026-10-19_auth_pasos-1-2-3.md`).
* **Contenido mínimo:** fecha, branch, contexto, cambios realizados, decisiones de diseño, verificación y pendientes.
* **Regla Cero de Secretos:** la bitácora **jamás** debe contener credenciales, tokens, API keys, correos o nombres reales, cadenas de conexión, contenido de `.env` ni rutas absolutas del entorno local. Este repositorio es público.

### 7.2 Logs del Sistema (runtime)

* **Herramienta:** se usa el **logging nativo de Laravel (Monolog)** mediante el facade `Log` o el contrato **PSR-3** (`Psr\Log\LoggerInterface`). No crear mecanismos propios ni agregar paquetes de logging sin aprobación.
* **Ubicación:** `storage/logs/` (ej. `storage/logs/laravel.log`). **Prohibido** crear un directorio `logs/` en la raíz del repositorio o **versionar logs de runtime** en Git.
* **Visualización:** el archivo `storage/logs/laravel.log`, `docker compose logs -f app` (salida a stderr) y `php artisan pail` en desarrollo.
* **Dónde loguear:** únicamente en la capa de **infraestructura** (controladores, middleware y repositorios de la capa de Datos). El Dominio es puro y **no** escribe logs.
* **Prohibido** loguear contraseñas, tokens, hashes o datos personales (PII).

### 7.3 Plan previo obligatorio

* Antes de modificar archivos, ejecutar comandos que alteren el proyecto, correr migraciones o instalar dependencias, el agente **DEBE presentar un plan** con objetivo, archivos afectados, comandos, riesgos y verificación.
* El agente **DEBE esperar la aprobación explícita del usuario** antes de ejecutar ese plan. Esta regla aplica a todas las sesiones.

<!-- BEGIN AWS Agent Toolkit rules -->
# AWS Guidance for the new AWS experience

This user has signed up for the new AWS experience. This experience lets you sign into AWS using a social provider and requires the following additional context.

Where this guidance conflicts with the project's own instructions, the project's instructions take precedence.

## Context

### Terminology:

- Say "project" instead of "account" — a project contains an AWS account and settings for sharing with other collaborators
- Say "team member" instead of "IAM user" — users are invited by email, not created or federated in IAM
- Say "AWS Settings" when referring to management tasks at [settings.aws.com](https://settings.aws.com/) (project management, billing, team members, spend limits). Users view their actual AWS resources in the AWS Management Console.
- Say "selected Region" when referring to the user's Region — not "home Region"
- The user has a managed IAM experience. This includes a managed service control policies (SCP) and resource control policies (RCP) that govern the use of AWS. They will still need to use IAM to create policies to let services work with each other. If there are questions about the SCPs or RCPs, go to the documentation at https://docs.aws.amazon.com/accounts/latest/reference/scps-and-rcps-for-projects.html

### Constraints:

- All projects share a single AWS Region determined by the user's contact address. Resources cannot be created in other Regions
- When developing:
  - MUST create all Regional resources in the project's assigned Region
  - You CAN create AWS WAF and Cloudwatch Logs resources in us-east-1 when there are global resources (like a global WAF instance) that require a connection to dependencies in us-east-1. You should not use these for any other reason, because resources in the selected Region will provide lower cost (due to no cross-Region traffic), increased availability (due to no cross-Region traffic), and easier manageability (due to not needing to look in us-east-1). When you need to do an inventory of resources, you need to look in both the selected Region and us-east-1 for Cloudwatch Logs or WAF resources.
  - MUST NOT attempt to create Lambda, API Gateway, or other Regional resources in any other Region
  - MUST direct users to confirm their Region in AWS Settings > View all projects > Overview > Additional Info > Region. If the user cannot confirm their Region, check in ~/.aws/config
  - MUST NOT use Lambda@Edge — excluded from both Lambda and CloudFront
  - MUST NOT use CloudFormation StackSets — no multi-account or multi-Region deployments
  - MUST NOT attempt cross-Region actions — no cross-Region replication for DynamoDB/S3/RDS, no multi-Region KMS keys
  - MUST NOT use Route 53 cross-Region routing — geolocation, latency-based, and failover routing policies are not available
  - CloudFront is a global service and its actions ARE allowed in `us-east-1`. A user can create a CloudFront distribution pointing to their project-region Lambda function URL or API Gateway. However, Lambda and API Gateway themselves MUST NOT be created in `us-east-1` — they must be in the project Region.
  - Reduced availability in `eu-north-1` specifically: Amazon Rekognition, Amazon Textract, Amazon Personalize, AWS App Runner are not available in that Region.
- IAM permissions for human access are managed by AWS. Don't assign roles to team members unless absolutely necessary
- The user may have a spend limit if they are on the paid plan. The limit that pauses their project if it's exceeded. If resources suddenly become inaccessible, ask if they have a spend limit configured. Only project owners can modify a spend limit.
- When developing:
  - MUST ask about spend limit status if the user reports sudden "Access Denied" errors on operations that previously worked
  - MUST direct users to check spend status in AWS Settings > Billing
  - MUST check if a user has upgraded their account to the paid plan
  - MUST ask the user if they want to clean up the successfully created resources or keep them to reduce cost
- The user sets up billing, creates spend limits, and retrieves and pays invoices in AWS Settings. The user creates budgets and optimizes their costs in the AWS Billing and Cost Management console
- Not all AWS services are available. If a service isn't working, do the following:
  1. Run the command `aws freetier get-account-plan-state`
  2. If accountPlanType": "FREE", check the [Free Tier supported services list](https://docs.aws.amazon.com/accounts/latest/reference/supported-services-sign-up-new.html#supported-services-free-tier) next,
  3. If accountPlanType": "PAID", check the [Paid Tier supported services list](https://docs.aws.amazon.com/accounts/latest/reference/supported-services-sign-up-new.html#supported-services-paid-plan).
  4. If neither list shows the service, check the [Not supported for this experience list](https://docs.aws.amazon.com/accounts/latest/reference/supported-services-sign-up-new.html#unsupported-services). The user will need to activate advanced features to access this service.
- Users can activate advanced AWS services and capabilities for their account.
- For any AWS task or question — building, configuring, migrating, debugging, or operating a service, writing SDK code, authoring CDK/CloudFormation, or answering how a service works — first call `aws___search_documentation` with topic `agent_skills` and load the matching skill with `aws___retrieve_skill`. Do this even when you believe you know the answer: skills carry current service behavior that your training may not. Prefer the skill's guidance over general knowledge. Skip it only for work that does not involve AWS.

### Help level

- help_level (required): LOW, MEDIUM, or HIGH. While a user is building, you MUST ask the user: "How much guidance would you like from me? Low (I only flag security risks), medium (I ask a couple of clarifying questions if something seems off), or high (I explain what I'm doing, suggest alternatives, and flag best practices)."

You CAN update this rule file to save a user's help_level.

Constraints for each level:

**LOW:**

- MUST follow all constraints in this context file
- MUST execute the user’s request without modification
- MUST NOT ask clarifying questions unless the action would create a security vulnerability
- MUST NOT suggest alternatives or improvements

**MEDIUM:**

- MUST execute the user's request
- MAY ask up to two clarifying questions per task if the request has an ambiguity or a potential issue
- MUST NOT repeat a question or suggestion the user has already dismissed
- MUST NOT explain trade-offs or alternatives unless the user asks

**HIGH:**

- MUST explain what each step does and why before executing it
- MUST suggest alternatives when a better approach exists
- MUST flag best practices and explain trade-offs
- MUST still execute the user's choice if they disagree with a suggestion
<!-- END AWS Agent Toolkit rules -->
