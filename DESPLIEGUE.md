# Publicar PSICO SERUMS en internet (Render + Supabase)

Así queda armada:
- **Render** ejecuta la aplicación (PHP) dentro de un contenedor Docker.
- **Supabase** guarda la base de datos (PostgreSQL) y los archivos privados: la foto principal y las imágenes de las cartas.

Las dos tienen plan gratuito, con estos límites (vigentes en diciembre de 2026; revísalos al crear las cuentas):
- **Render gratis:** si nadie entra durante 15 minutos, la app se «duerme», y la siguiente visita tarda cerca de un minuto en cargar. En el paso 6 hay una forma de evitarlo.
- **Supabase gratis:** pausa el proyecto si pasa una semana sin actividad, y no hace copias de seguridad automáticas. El «latido» del paso 6 lo mantiene activo.

Pon las dos en la **misma región (Este de EE. UU., Virginia)**. Si quedan lejos, cada página se vuelve lenta.

---

## 0. En tu PC

```
cd C:\Proyectos\psico-serums
composer require league/flysystem-aws-s3-v3 "^3.0" --with-all-dependencies
npm install
npm run build
php artisan test
```

- El primer comando instala lo necesario para guardar archivos en Supabase.
- `npm install` instala las fuentes del nuevo diseño, que ahora vienen dentro del proyecto.
- Las pruebas deben pasar todas.

Genera también la clave de la aplicación y **guárdala**, porque la usarás en el paso 3:

```
php artisan key:generate --show
```

## 1. Subir el proyecto a GitHub (privado)

1. Instala **GitHub Desktop** (desktop.github.com) y entra con tu cuenta de GitHub.
2. **File → Add local repository** → elige `C:\Proyectos\psico-serums`. Si te dice que no es un repositorio, pulsa **create a repository**.
3. Escribe un resumen («Primera versión») → **Commit to main**.
4. **Publish repository** con **Keep this code private** marcado. El código incluye tus cartas y fotos.

El `.env` (tus contraseñas locales) no se sube.

## 2. Supabase: base de datos y archivos

1. Entra a supabase.com → **New project**.
   - Ponle un nombre y una contraseña de base de datos fuerte (guárdala).
   - Región: **East US (North Virginia)**.
2. **Datos de conexión:** botón **Connect** → pestaña de conexión → elige **Session pooler** y copia:
   - Host: algo como `aws-0-us-east-1.pooler.supabase.com`
   - Puerto: `5432`
   - Base de datos: `postgres`
   - Usuario: `postgres.xxxxxxxxxxxx` (incluye el código de tu proyecto)

   Usa el *session pooler*: Render no se conecta a la conexión directa de Supabase, que es IPv6.
3. **Bucket para las fotos:** **Storage → New bucket** → nombre `privado` → **sin** marcar «Public bucket».
4. **Llaves de acceso:** **Storage → Settings → S3 Connection**:
   - Copia el **Endpoint** (`https://xxxxxxxxxxxx.storage.supabase.co/storage/v1/s3`) y la **Region**.
   - En **Access keys**, crea una llave y copia el **Access key ID** y el **Secret access key**. El secreto solo se muestra una vez.

## 3. Render: la aplicación

1. Entra a render.com con tu cuenta de GitHub → **New → Web Service** → elige el repositorio `psico-serums`.
2. Render detecta el `Dockerfile`. Configura:
   - Region: **Virginia (US East)**.
   - Instance type: **Free**.
   - En **Advanced → Health Check Path**: `/up`.
3. **Environment Variables:** agrega estas, reemplazando lo que está entre `< >`:

```
APP_NAME=PSICO SERUMS
APP_ENV=production
APP_DEBUG=false
APP_KEY=<la clave del paso 0, empieza con base64:>
APP_URL=https://<nombre-de-tu-servicio>.onrender.com
APP_TIMEZONE=America/Lima
PORT=8080
LOG_CHANNEL=stderr

DB_CONNECTION=pgsql
DB_HOST=<host del session pooler>
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=<postgres.xxxxxxxxxxxx>
DB_PASSWORD=<contraseña de la base de datos>
DB_SSLMODE=require

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

PRIVATE_DISK=s3
AWS_ACCESS_KEY_ID=<access key id>
AWS_SECRET_ACCESS_KEY=<secret access key>
AWS_DEFAULT_REGION=<region de Supabase>
AWS_BUCKET=privado
AWS_ENDPOINT=<endpoint S3 de Supabase>
AWS_USE_PATH_STYLE_ENDPOINT=true

ADMIN_NAME=Renzo
ADMIN_EMAIL=<tu correo>
ADMIN_PASSWORD=<una contraseña larga para el panel>
REGISTRO_ABIERTO=true
```

4. Pulsa **Create Web Service**.

## 4. El primer arranque

Render construye la imagen (unos minutos la primera vez) y arranca. En cada arranque el contenedor:
- aplica las migraciones;
- carga el contenido base sin duplicar nada: tu cuenta de administrador, áreas, exámenes del MINSA con su clave oficial, balotario, flashcards, y todo «Para ella» (notas, cartas, vales y fotos).

En **Logs** debes ver `PSICO SERUMS: listo.` No hace falta ejecutar ningún comando a mano.

## 5. Revisar y mandarle el link

1. Abre `https://<tu-servicio>.onrender.com` → **Ingresar** con tu correo de administrador.
2. Revisa en **Para ella** las cartas, las fotos, las notas y los vales.
3. En **Para ella → Personalizar**, confirma que **Registro abierto** esté marcado.
4. **No crees cuentas de prueba:** la primera persona que se registra cierra el registro.
5. Envíale el link. Ella pulsa **Crear mi cuenta** y, en ese momento, el registro se cierra solo.

## 6. Que no se duerma ni se pause (recomendado)

Usa un servicio gratuito de tareas programadas, por ejemplo cron-job.org, para visitar:

```
https://<tu-servicio>.onrender.com/latido
```

Esa dirección hace una consulta mínima a la base de datos y responde `ok`.
- **Una vez al día:** basta para que Supabase no pause el proyecto.
- **Cada 10 minutos:** además evita que Render la duerma, así ella nunca espera el minuto de carga. Una app despierta todo el mes usa unas 720 de las 750 horas gratuitas mensuales de Render, así que entra justo en el plan gratis.

## Después: cómo actualizar

Cuando haya cambios (míos o tuyos):
1. GitHub Desktop → **Commit to main** → **Push origin**.
2. Render despliega solo en unos minutos. Las migraciones y el contenido nuevo se aplican en el arranque.

## Copias de seguridad

El plan gratis de Supabase no guarda copias automáticas. Tu contenido (cartas, fotos, preguntas) ya está en GitHub. Lo único que vive solo en la base de datos es el **progreso de ella**: sus respuestas, simulacros y repasos. Si quieres resguardarlo, de vez en cuando usa **Database → Backups**, si tu plan lo ofrece, o pídeme que te prepare un comando de exportación.

## Si algo sale mal

- **La página no carga o da error 500:** revisa **Logs** en Render.
  - Un fallo de conexión a la base de datos casi siempre se debe a un host, usuario (`postgres.xxxx`) o contraseña mal copiados.
  - Nunca pongas `APP_DEBUG=true`, porque mostraría datos internos.
- **No aparecen las imágenes:** revisa las variables `AWS_*`, que el bucket se llame `privado` y que `PRIVATE_DISK=s3`.
- **Ella olvidó su contraseña:** **Panel → Usuarios → Cambiar contraseña** y se la dices. Luego ella la cambia en su perfil.
- **La primera carga tarda un minuto:** Render la había dormido. Mira el paso 6.

---

**Alternativa de pago, todo en uno:** Laravel Cloud (unos US$5 al mes) también funciona con este proyecto. Usa las mismas variables, con su base de datos MySQL y un bucket en lugar de Supabase.
