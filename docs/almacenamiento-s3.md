# Almacenamiento de imágenes en Amazon S3

## Alcance

Este cambio mueve a S3 únicamente los archivos de estas carpetas:

- `paquetes/` — fotos de paquetes.
- `servicios/` — fotos de trabajadores de servicios.
- `marketplace/` — fotos de publicaciones.
- `comunicados/` — adjuntos de comunicados.

Los PDFs del asistente (`proyectos/`) **no** se mueven a S3. El asistente necesita una ruta física local para extraer el texto con `PdfTextExtractor`; por eso `AsistenteAdminController` y `DocumentoRepository` reciben un `AlmacenArchivos` local mediante bindings contextuales en `AppServiceProvider`.

El cliente Flutter no requiere cambios: sigue recibiendo URLs absolutas en `foto_url` y `archivo_url`.

## Arquitectura

- El puerto `Features\Archivos\Domain\Contracts\AlmacenArchivos` sigue siendo el único punto de lectura/escritura para controladores, repositorios y modelos.
- `FabricaAlmacenes` construye `AlmacenS3Compatible` cuando `ARCHIVOS_DRIVER=s3`; en caso contrario usa `AlmacenEnDisco`.
- `AlmacenS3Compatible` delega en `AlmacenEnDisco` sobre el disco `s3` de Laravel (Flysystem + `league/flysystem-aws-s3-v3`). No expone `rutaFisica()`.
- La base de datos guarda solo rutas relativas (`paquetes/{proyecto_id}/{uuid}.jpg`). Las URLs se generan con `url()`.
- La limpieza nocturna (`archivos:limpiar-huerfanos`) revisa las cuatro carpetas y las referencias de paquetes, trabajadores, marketplace y comunicados. No escanea `proyectos/`.

## Variables de entorno

En el `.env` del servidor (nunca en Git):

```dotenv
ARCHIVOS_DRIVER=s3
ARCHIVOS_DISCO=s3
ARCHIVOS_DOCUMENTOS_DISCO=public
ARCHIVOS_MAX_KB=5120

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_URL=https://<distribucion-cloudfront>
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=false
```

- `AWS_URL` debe apuntar a CloudFront (sin barra final). Si se deja vacío, Laravel genera URLs directas al bucket privado y las imágenes devolverán 403.
- `AWS_ENDPOINT` se deja vacío para AWS. Solo se usa con S3 compatible (Garage, MinIO, Wasabi) y normalmente junto con `AWS_USE_PATH_STYLE_ENDPOINT=true`.
- `ARCHIVOS_DOCUMENTOS_DISCO=public` mantiene los PDFs del asistente en `storage/app/public`. Si se cambia a `local`, quedan en `storage/app/private` y dejan de ser accesibles por URL pública; no se expone esa URL en la API.
- Después de cambiar el `.env`: `php artisan config:cache`.

## Preparación de AWS (CloudFront + OAC)

La estrategia elegida es bucket privado + CloudFront con Origin Access Control. El bucket no se hace público.

### 1. Bucket

- Crear el bucket en la región configurada en `AWS_DEFAULT_REGION`.
- Bloquear todo el acceso público (Block Public Access: las cuatro opciones activas).
- Object Ownership: `Bucket owner enforced` (ACLs deshabilitadas); usar solo políticas de bucket.
- El disco `s3` envía `ACL: bucket-owner-full-control`, que S3 acepta en buckets con ACLs deshabilitadas. CloudFront + OAC no necesita ACLs públicas.

### 2. Distribución CloudFront

- Origen: endpoint REST del bucket (`<bucket>.s3.<region>.amazonaws.com`).
- Origin access: **Origin Access Control (OAC)**, firmando las peticiones a S3.
- Viewer protocol policy: redirect HTTP a HTTPS.
- Cache policy: `CachingOptimized`.
- Response headers policy: CORS para los orígenes del frontend (`https://torremanager.online`, `https://dev.torremanager.online` y los orígenes locales de desarrollo). Para recursos públicos también se puede usar `Access-Control-Allow-Origin: *`.
- Anotar el dominio de la distribución; ese valor va en `AWS_URL`.

### 3. Política del bucket

Reemplazar `<BUCKET>`, `<ACCOUNT_ID>` y `<DISTRIBUTION_ID>`:

```json
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Sid": "AllowCloudFrontReadOnly",
      "Effect": "Allow",
      "Principal": {
        "Service": "cloudfront.amazonaws.com"
      },
      "Action": "s3:GetObject",
      "Resource": "arn:aws:s3:::<BUCKET>/*",
      "Condition": {
        "StringEquals": {
          "AWS:SourceArn": "arn:aws:cloudfront::<ACCOUNT_ID>:distribution/<DISTRIBUTION_ID>"
        }
      }
    }
  ]
}
```

### 4. Usuario/rol de la aplicación

La aplicación necesita leer, escribir, borrar y listar solo las cuatro carpetas:

```json
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Effect": "Allow",
      "Action": [
        "s3:PutObject",
        "s3:PutObjectAcl",
        "s3:GetObject",
        "s3:DeleteObject"
      ],
      "Resource": [
        "arn:aws:s3:::<BUCKET>/paquetes/*",
        "arn:aws:s3:::<BUCKET>/servicios/*",
        "arn:aws:s3:::<BUCKET>/marketplace/*",
        "arn:aws:s3:::<BUCKET>/comunicados/*"
      ]
    },
    {
      "Effect": "Allow",
      "Action": "s3:ListBucket",
      "Resource": "arn:aws:s3:::<BUCKET>",
      "Condition": {
        "StringLike": {
          "s3:prefix": [
            "paquetes/*",
            "servicios/*",
            "marketplace/*",
            "comunicados/*"
          ]
        }
      }
    }
  ]
}
```

Entregar las credenciales al responsable de infraestructura para que las cargue en el `.env` del servidor. No pegarlas en el chat, en issues ni en commits.

### 5. CORS

Si se usa CloudFront, configurar CORS en la response headers policy de la distribución. Si se opta por S3 directo, aplicar CORS al bucket:

```json
[
  {
    "AllowedOrigins": [
      "https://torremanager.online",
      "https://dev.torremanager.online",
      "http://localhost:3000"
    ],
    "AllowedMethods": ["GET", "HEAD"],
    "AllowedHeaders": ["*"],
    "ExposeHeaders": ["ETag"],
    "MaxAgeSeconds": 3600
  }
]
```

Las subidas las hace el backend con el SDK, no el navegador; no se necesita permitir `PUT` desde el frontend.

## Migración de archivos existentes

El comando copia las cuatro carpetas desde el disco local `public` al disco `s3`. **No borra el origen.**

1. Respaldar la base de datos y `storage/app/public` (o al menos las cuatro carpetas).
2. Configurar las credenciales AWS en el `.env`, pero mantener `ARCHIVOS_DRIVER=local` y `ARCHIVOS_DISCO=public`.
3. Ejecutar `php artisan config:clear`.
4. Ensayar:

   ```bash
   php artisan archivos:migrar-a-s3 --dry-run
   ```

5. Copiar:

   ```bash
   php artisan archivos:migrar-a-s3
   ```

   Opciones útiles:
   - `--origen=public` (por defecto)
   - `--destino=s3` (por defecto)
   - `--sobrescribir` para reemplazar objetos existentes
6. Verificar conteos en origen y destino. Ejemplo con AWS CLI:

   ```bash
   aws s3 ls s3://<BUCKET>/paquetes/ --recursive --summarize
   aws s3 ls s3://<BUCKET>/servicios/ --recursive --summarize
   aws s3 ls s3://<BUCKET>/marketplace/ --recursive --summarize
   aws s3 ls s3://<BUCKET>/comunicados/ --recursive --summarize
   ```

7. Revisar que la base de datos siga guardando rutas relativas, sin URLs absolutas.
8. Cambiar en el `.env`:

   ```dotenv
   ARCHIVOS_DRIVER=s3
   ARCHIVOS_DISCO=s3
   AWS_URL=https://<distribucion-cloudfront>
   ```

9. Ejecutar `php artisan config:cache` y reiniciar los workers de PHP.
10. Probar una subida nueva y una imagen existente.

La copia local se conserva como respaldo hasta validar staging y producción.

## Rollback

1. Volver a `ARCHIVOS_DRIVER=local` y `ARCHIVOS_DISCO=public`.
2. Ejecutar `php artisan config:cache` y reiniciar los workers.
3. Las imágenes anteriores siguen en `storage/app/public`.

Importante: si durante el período en S3 se subieron archivos nuevos, esos objetos solo existen en S3. Para volver atrás sin perderlos hay que copiarlos de S3 al disco local antes de cambiar el driver, por ejemplo con `aws s3 sync` por cada carpeta. La copia local no se actualiza automáticamente.

## Limpieza de huérfanos

```bash
php artisan archivos:limpiar-huerfanos --dry-run
php artisan archivos:limpiar-huerfanos
```

Con S3 activo, el comando requiere `s3:ListBucket` sobre las cuatro carpetas y `s3:DeleteObject`. Nunca borra archivos referenciados por paquetes, trabajadores, marketplace o comunicados. No toca los PDFs del asistente.

## Verificación

```bash
php artisan test --filter=ArchivosTest
php artisan test
composer validate --no-check-publish
vendor/bin/pint --test <archivos-modificados>
```

Pruebas manuales mínimas:

- Subir una foto de paquete y abrir la URL devuelta: debe empezar por el dominio de CloudFront y cargar.
- Reemplazar una foto: la URL anterior deja de existir y la nueva carga.
- Subir un adjunto de comunicado y abrirlo.
- Subir un PDF del asistente: debe seguir funcionando y guardarse en el disco local configurado.
- Ejecutar la limpieza con `--dry-run` y confirmar que no marca archivos referenciados.

## Despliegue

- Staging se despliega desde la rama `dev` en `https://dev.torremanager.online` mediante `.github/workflows/deploy-staging.yml`.
- La rama de feature no despliega sola: hay que integrarla en `dev` y hacer push para que el workflow corra.
- Configurar primero el bucket, IAM, CloudFront y el `.env` de staging. Mantener `ARCHIVOS_DRIVER=local` hasta completar la migración y las pruebas.
- Repetir el mismo procedimiento en producción solo después de validar staging.

## Limitaciones conocidas

- No se redimensionan imágenes: el contenedor no incluye GD ni Imagick. El límite de 5 MB se valida en la petición.
- Los PDFs del asistente no se limpian con el comando de huérfanos y no se migran a S3.
- El comando de limpieza usa `Storage` directamente porque el puerto no expone listado; es deuda técnica conocida y está limitado a la capa de infraestructura.
- Las URLs de CloudFront no se invalidan: al reemplazar una imagen se genera un UUID nuevo, por lo que la URL anterior deja de usarse.
