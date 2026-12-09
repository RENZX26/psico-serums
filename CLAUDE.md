# CLAUDE.md — Memoria del proyecto PSICO SERUMS

Este archivo resume el estado del proyecto para quien lo continúe (una persona o Claude).
**Actualízalo cada vez que se agregue o cambie algo importante.**

Última actualización: 6 de diciembre de 2026.

---

## 1. Qué es y para quién

Plataforma web para preparar el examen **SERUMS de Psicología (Perú)**. Es un **regalo personal**: el autor la hizo para que su enamorada estudie y sienta que él la acompaña aunque no esté presente.

- **Usuarios:**
  - **Ella:** la estudiante, con rol `student`.
  - **Él:** el administrador, con rol `admin`. Carga el contenido y escribe las notas, cartas y vales.
- **No es un producto comercial.** Se descartó la fase de planes gratuito y premium y de pagos que proponía el documento de inicio. **No la reintroduzcas** salvo que el usuario lo pida.
- **Documento de inicio:** el documento original de requisitos (fases 1 a 5) guió las fases 1 a 4. La fase 5 se reemplazó por el espacio «Para ti».
- **Identidad visual:** diseño «Cozy Editorial Study» (ver §5). Los toques románticos (rosado `rose-*`, corazones, letra manuscrita Caveat) se usan **solo** en las partes de amor.
- **Logo (6/12/2026):** lo trajo el usuario (botella verde con Ψ). Está en `public/img/`: `logo-psico-serums.webp` (completo, en la pantalla de ingreso), `logo-icono.webp` (botella, en la cabecera), `favicon.png` y `apple-touch-icon.png`. Se usa con `<x-logo />` y `<x-logo full />`.
- **Publicada (6/12/2026)** en https://psico-serums.onrender.com (Render + Supabase), con despliegue automático desde GitHub `RENZX26/psico-serums` (rama main). Latidos (8/12/2026): cron-job.org visita `/latido` cada 10 min (cuenta del usuario; evita el sueño de Render) y `.github/workflows/latido.yml` cada 6 h (respaldo contra la pausa de Supabase).
- **Idioma de la interfaz:** español (Perú), con trato de «tú».

## 2. Stack y entorno

- **Backend:** Laravel 12 (PHP 8.2 o superior).
- **Base de datos:** MySQL (en Windows con XAMPP o Laragon). Las pruebas usan SQLite en memoria.
- **Frontend:** Blade, Tailwind CSS 4 (con `@tailwindcss/vite`) y JavaScript sin frameworks (`resources/js/app.js`). Los gráficos son SVG hechos a mano en componentes Blade.
- **Entorno del usuario:** Windows, carpeta `C:\Proyectos\psico-serums`, VS Code, PHP 8.2.12, servidor con `php artisan serve` en http://127.0.0.1:8000.
- **Correo:** `MAIL_MAILER=log`. Los correos (por ejemplo, recuperar contraseña) se escriben en `storage/logs/laravel.log`.

### Comandos

```bash
composer install && npm install
copy .env.example .env && php artisan key:generate   # primera vez
php artisan migrate --seed       # crea tablas, admin, catálogo y contenido de ejemplo
npm run build                    # o «npm run dev» mientras se programa
php artisan serve
php artisan test                 # 85 pruebas (también pasan con PostgreSQL) (deben pasar todas)
php artisan simulacros:cerrar-vencidos   # también programado cada 5 min (schedule:run)
php artisan db:seed --class=MaterialSerumsSeeder   # exámenes MINSA 2025 + balotario IA (no duplica)
php artisan serums:clave 2025-I "CBDA…" --revisar  # compara con la clave oficial sin guardar
php artisan serums:clave 2025-I "CBDA…"            # aplica la clave oficial del MINSA
```

- **Al actualizar una instalación existente:** `php artisan migrate`, los seeders nuevos con `--class=…` (no duplican contenido) y `npm run build`.
- **Cuenta de administrador:** sale de `ADMIN_EMAIL` y `ADMIN_PASSWORD` en `.env` al ejecutar `db:seed`.

## 3. Estado: qué está hecho

| Fase | Contenido | Estado |
|---|---|---|
| 1 | Auth, roles, banco de preguntas, práctica con explicación, historial, panel admin de preguntas, importación CSV, auditoría | ✅ |
| 2 | Exámenes anteriores (archivo, verificación, PDF privado) y simulacros (temporizador validado en servidor, autoentrega, resultados por área) | ✅ |
| 3 | Flashcards con repetición espaciada (SM-2 simplificado), mazos, importación CSV; cuaderno de errores automático | ✅ |
| 4 | «Mi progreso» (estadísticas por período, gráficos), plan de estudio por reglas, meta semanal sugerida, fecha de examen y ritmo | ✅ |
| «Para ti» | Notas de amor automáticas, cartas «Ábrela cuando…», logros con vales, «Necesito ánimos», foto, panel «Para ella» | ✅ |
| Material real | Exámenes MINSA 2025-I y 2025-II (200 preguntas) y balotario IA (200) cargados con `MaterialSerumsSeeder`; comando `serums:clave` | ✅ con clave oficial |
| Modo oscuro y fotos en cartas | Botón claro/oscuro en todas las vistas; foto o GIF en cada carta; mensaje propio cuando ella pide ánimos | ✅ |
| 5 (original) | Planes gratuito y premium y pagos | ❌ Descartada por decisión del usuario |

## 4. Contenido académico (IMPORTANTE)

- **Las 15 preguntas, el «Simulacro de demostración» y las 15 flashcards** (`DemoQuestionSeeder`, `DemoFlashcardSeeder`) fueron **redactados por Claude a partir de conocimiento general**: **no se buscaron en internet ni son preguntas oficiales del SERUMS**. Están marcados como «elaboración propia» y deben revisarse antes de usarlos.
- **Las 10 áreas y sus temas** (`CatalogSeeder`) son una propuesta de trabajo. Hay que **contrastarlas con el temario oficial vigente** del SERUMS para Psicología.
- **Material real cargado (5/12/2026)** con `MaterialSerumsSeeder`, desde `database/data/serums/*.json`:
  - **Exámenes SERUMS Psicología 2025-I (06/04/2025) y 2025-II (24/08/2025)**, que el usuario descargó del MINSA en PDF. Enunciados y alternativas son los **oficiales** (extraídos con `scripts/serums/parse_exam.py` y revisados).
  - **Clave oficial aplicada (5/12/2026).** El usuario trajo los PDF de claves del MINSA, donde la respuesta correcta está resaltada en amarillo. `scripts/serums/extract_keys.py` las leyó: 100 respuestas por examen, una por pregunta, contrastadas visualmente. El JSON guarda `clave_oficial` y también la `clave_propuesta` inicial de Claude, que acertó 92/100 (2025-I) y 95/100 (2025-II). Las explicaciones de las 13 que no coincidían se reescribieron según la clave oficial (2025-I: 1, 31, 51, 52, 58, 85, 86, 87; 2025-II: 44, 86, 91, 92, 100).
  - Exámenes y preguntas MINSA están en `oficial_verificada`, con fuente. El seeder actualiza a la clave oficial las instalaciones que tenían la propuesta, pero no toca las preguntas ya verificadas (pudieron editarse en el panel).
  - `php artisan serums:clave` (`App\Support\OfficialKey`) queda para exámenes futuros que se carguen sin clave.
  - **Balotario de 200 preguntas generado con ChatGPT** por el usuario según el temario (`balotario_ia.json`, fuente «Balotario … generado con IA»). El usuario pidió darlo por verificado: tiene el estado `verificada` («Verificada», badge verde azulado), que se agregó para contenido **no oficial** avalado por el administrador. No usar `oficial_verificada` para él: ese estado es solo para material del MINSA con fuente.
  - Las preguntas de estos tres conjuntos se publican directamente (aprobadas) porque las entregó el administrador para estudiar; la fuente y la etiqueta de verificación dejan clara su procedencia.
- **Más contenido lo aporta el usuario.** El formato principal es CSV: hay plantillas descargables en el panel (Importar CSV en Preguntas y en Flashcards). Las columnas están en el README.
- **Reglas de integridad que hay que respetar siempre:**
  - Ninguna pregunta se presenta como «oficial» sin una fuente que lo compruebe (`verification_status = oficial_verificada` exige `source_id`).
  - Solo se publican preguntas aprobadas, con exactamente una respuesta correcta, con explicación, área y tema (`Question::publicationBlockers()`).
  - Las preguntas importadas entran «En revisión» y sin publicar.
  - El material de terceros se usa solo con permiso; los PDF se cargan únicamente si el administrador confirma que tiene autorización.
  - No se afirma que un simulacro reproduce el examen oficial. Las reglas de puntuación son configurables (`config/serums.php`, variables `SIMULACRO_*`).

## 5. Arquitectura (dónde está cada cosa)

```
app/Enums/          Role, Difficulty, EditorialStatus, PublicationStatus, VerificationStatus,
                    SourceType, ExamDocumentType, Rating (flashcards)
app/Models/         User, Area, Topic (parent_id = subtema), Source, Question, Alternative,
                    UserAnswer, Exam, SimulationAttempt, SimulationItem, FlashcardDeck,
                    Flashcard, FlashcardProgress, FlashcardReview, ErrorNotebookEntry,
                    AuditLog, Setting, LoveNote, LoveNoteView, Letter, Reward,
                    RewardRedemption, UserMilestone, CheerMessage
app/Support/        StudentStats, ProgressAnalytics (estadísticas por período),
                    StudyPlanner (recomendaciones), SimulationService, SpacedRepetition,
                    QuestionImporter, FlashcardImporter, Audit,
                    Love (ajustes personales), Milestones (logros), Companion (notas y celebraciones)
app/Http/Controllers/        Estudiante: Dashboard, Practice, History, Profile, Simulation,
                             Exam, Flashcard, ErrorNotebook, Stats, StudyPlan, ForYou
app/Http/Controllers/Admin/  Admin, Question, Import, Catalog, Source, User, Exam,
                             FlashcardDeck, Flashcard, FlashcardImport, Love
config/serums.php   Reglas de simulacros, flashcards y registro abierto
resources/views/    components/layouts/{app,admin,guest}, components/chart/*,
                    partials/{love-note,celebration,flash,head}, foryou/*, admin/love/*
routes/web.php      Rutas en español (/preguntas, /simulacros, /para-ti, /admin/para-ella…)
routes/console.php  Comandos simulacros:cerrar-vencidos (programado) y serums:clave
database/data/serums/  JSON del material real (exámenes MINSA y balotario IA)
scripts/serums/     parse_exam.py (texto de un examen MINSA → JSON) y extract_keys.py (claves resaltadas → letras)
tests/Feature/      Una prueba por módulo; tests/TestCase.php trae makeCatalog() y makeQuestion()
```

### Decisiones de diseño clave

- **Historial inmutable.**
  - Cada `UserAnswer` y cada `SimulationItem` guarda `question_snapshot` (una copia JSON de la pregunta y sus alternativas, con sus ids) y `question_version`.
  - Editar una pregunta incrementa su `version`, pero no cambia los resultados anteriores.
  - Las preguntas en uso no se borran: se archivan.
- **Simulacros.**
  - El reloj es del servidor (`expires_at`); se dan 20 s de tolerancia.
  - Solo puede haber un simulacro en curso por usuario.
  - Se califica con la copia guardada al iniciar el simulacro.
  - Las respuestas del simulacro también se registran como `UserAnswer` con `mode = simulacro`.
- **Cuaderno de errores.** Se alimenta solo a través del evento `UserAnswer::created`, que llama a `ErrorNotebookEntry::track()`. Si una pregunta reforzada se vuelve a fallar, regresa a pendientes.
- **Flashcards.** Su estado por usuario vive en `flashcard_progress` y el historial en `flashcard_reviews`. Hay un límite diario de tarjetas nuevas (`FLASHCARDS_NUEVAS_POR_DIA`).
- **Estadísticas.** Distinguen preguntas nuevas (`attempt_number = 1`) de repasos. Los umbrales de «débil» están en `ProgressAnalytics` (`WEAK_THRESHOLD = 60`, mínimo de 8 respuestas por área y 4 por tema).
- **Espacio «Para ti».**
  - Solo lo ven las cuentas que no son de administrador (`Love::enabledFor()`).
  - `Companion` se invoca tras cada actividad: práctica, simulacro, repaso de flashcards y refuerzo de errores. Muestra notas mediante `session('love_note')` y celebraciones mediante `session('celebration')`; en las peticiones GET usa `immediate()`.
  - Los logros (`Milestones::ALL`, 14 en total) nunca se pierden.
  - Las cartas sin `unlock_milestone` se pueden abrir cuando ella quiera.
  - Los ajustes personales (apodo, firma, foto, promesa, «juntos desde», registro abierto) están en la tabla `settings`, con caché, y se leen con `Setting::get()` y `Setting::put()`.
  - La foto se guarda en `storage/app/private/love/`.
- **Registro de una sola persona.** Al registrarse la primera estudiante, `AuthController@register` pone `registration_open=0` y `partner_user_id` = su id (queda en auditoría). El admin puede reabrirlo en Para ella → Personalizar, y ponerle una contraseña nueva desde Usuarios (por si la olvida y no hay correo configurado).
- **Producción.** Guía completa en `DESPLIEGUE.md`: **Render (Docker, plan gratis) + Supabase** (PostgreSQL por *session pooler* y Storage S3 en el bucket privado `privado`), con GitHub privado. El `Dockerfile` usa `serversideup/php:8.3-fpm-nginx` (puerto 8080) y compila los recursos en una etapa Node; `docker/entrypoint.d/60-psico-serums.sh` ejecuta `migrate`, `db:seed` y `optimize` en cada arranque (todo idempotente, probado sembrando dos veces en Postgres). La imagen no se pudo construir en el entorno de Claude (sin servicio Docker): si falla, revisar primero ahí. `/latido` hace una consulta mínima para que un cron externo evite la pausa de Supabase y el sueño de Render. `trustProxies(at: '*')` en `bootstrap/app.php` para generar URLs https detrás del proxy. Laravel Cloud queda como alternativa de pago.
- **Portabilidad de base de datos.** Nada de SQL propio de MySQL: booleanos como `= TRUE`, búsquedas con `whereLike` (sin distinguir mayúsculas también en Postgres), rutas `{question:uuid}` con `whereUuid`. Para probar con Postgres: `DB_CONNECTION=pgsql DB_HOST=… php artisan test`.
- **Producción (detalles previos).** Los archivos privados usan el disco `config('serums.private_disk')` (`PRIVATE_DISK`): `local` en desarrollo, el bucket en producción, porque el disco de Cloud se borra en cada despliegue. Requiere `league/flysystem-aws-s3-v3` (el usuario debe instalarlo con composer). En producción `DatabaseSeeder` no carga las preguntas de demostración.
- **Diseño «Cozy Editorial Study» (5/12/2026).** Pedido explícito del usuario: papel cálido `#FAF8F5`, tinta `#1E1D1B`, terracota `#C86D51` para acciones y salvia `#5B8A72` para lo logrado; oscuro con carbón `#141312`, grafito `#1E1C1A`/`#262320`, líneas `#2E2A26`, terracota `#E58A6B` y salvia `#73A88E`.
  - Se implementó **redefiniendo las paletas** en `@theme` de `app.css`, sin renombrar clases en las vistas: `slate` = neutros cálidos, `navy` = tinta, `turq` = terracota, `emerald` = salvia, `rose` = rosa empolvado (espacio «Para ti» y errores). Al leer una vista, «turq» significa terracota.
  - Tipografía empaquetada con Fontsource (sin CDN): Fraunces Variable (títulos, `--font-display`), Plus Jakarta Sans (texto), IBM Plex Mono con `tabular-nums` (clase `.num` para cifras, contadores y tiempos) y Caveat (notas a mano).
  - Las etiquetas `uppercase tracking-wide` de las vistas se muestran en minúsculas normales (regla al final de `app.css`).
  - El elemento destacado es el «escritorio» del inicio: foto tipo polaroid y la nota del día como papel con cinta. Todo lo demás es sobrio.
  - Colores de gráficos validados para daltonismo con el validador de la skill dataviz: correcto `#14805F` / incorrecto `#E99D74` en claro, `#45A883` / `#B5583D` en oscuro (clases `.chart-good`, `.chart-bad`, `.chart-neutral` y selectores por atributo en `dark-base.css`).
- **Modo claro / oscuro.**
  - Se activa con la clase `dark` en `<html>`. `partials/head` la pone antes de pintar (preferencia en `localStorage['tema']`; si no hay, la del sistema) y `app.js` la cambia con cualquier `[data-theme-toggle]` (componente `x-theme-toggle`).
  - `resources/css/dark-base.css` (a mano) define las superficies (`--dark-page`, `--dark-surface`, `--dark-raised`, `--dark-line`), los componentes compartidos y los colores fijos de los gráficos SVG.
  - `resources/css/dark.css` **se genera** con `scripts/dark-css.mjs` (corre solo en `npm run build`/`npm run dev`): para cada clase de color usada en las vistas crea su versión oscura (fondos y bordes claros → oscuros, textos oscuros → claros; los rellenos intensos no cambian). No se edita a mano. Clases nuevas quedan cubiertas al volver a compilar.
  - Lo que deba verse siempre claro (papel de las cartas, sobres) lleva la clase `keep-light`. `@import 'tailwindcss' theme(static)` emite todas las variables de color que usa el modo oscuro.
- **Cartas con imagen.** `letters.image_path` (migración 000008), archivo privado en `storage/app/private/love/cartas/`, servido por `foryou.letter.image` solo al admin o a ella cuando la carta ya se puede abrir. Los GIF se guardan tal cual, así que conservan la animación.
- **URLs en español.** Se usa `Route::resourceVerbs` con `crear` y `editar`.

## 6. Convenciones

- Los textos de la interfaz, los comentarios y los mensajes de validación van en español (`lang/es/*`).
- Los permisos se validan siempre en el servidor: middleware `role:admin` y comprobación de dueño en los recursos del estudiante.
- Toda operación administrativa sensible pasa por `App\Support\Audit::record()`.
- Si se agregan clases de Tailwind dentro de archivos PHP (enums, modelos), funcionan porque `app.css` incluye `@source '../../app/**/*.php'`.
- **Gráficos:** una sola serie por eje (nunca dos ejes), leyenda cuando hay dos o más series, tooltip con `data-tip` y una vista en tabla cuando corresponde.
- Las nuevas funciones deben llevar su prueba en `tests/Feature`.

## 7. Notas para quien trabaje con Claude

- **Si Claude trabaja desde la nube:** escribe los archivos ahí y los copia a la carpeta del usuario. Allí puede ejecutar las pruebas armando las dependencias desde GitHub, porque `repo.packagist.org` puede estar bloqueado.
- **Copiar archivos a la carpeta:** antes, compara el contenido con la copia del usuario. No te fíes de las fechas de modificación de esa copia en la nube, porque no son fiables. Si el usuario editó algo, no lo sobrescribas.
- **`package-lock.json`:** lo regenera el `npm install` del usuario; no lo sobrescribas.

## 8. Pendientes e ideas

- Cargar más exámenes oficiales cuando el usuario los traiga: `pdftotext -layout examen.pdf examen.txt`, luego `python3 scripts/serums/parse_exam.py examen.txt salida.json`, clasificar y explicar, y agregar la convocatoria a `OfficialKey::EXAMS`. Si traen el PDF de claves resaltadas: `python3 scripts/serums/extract_keys.py claves.pdf`.
- Posible: un mazo de flashcards a partir del balotario IA (las preguntas de concepto sirven como tarjeta).
- Revisar o retirar el contenido de demostración.
- **Contenido real «Para ella» cargado (5/12/2026).** Renzo llenó la plantilla (Sheet «Frases y fotos para PSICO SERUMS», https://claude.ai/artifact/QJWgWL3CEtJBLFNhXU8nRF) y envió 11 imágenes. Todo está en `database/data/para-ella/` (`contenido.json` + JPG reducidos a 1000 px) y lo carga `ParaEllaSeeder`, que reemplaza a `LoveSeeder` en `DatabaseSeeder` y retira sus ejemplos. Se aplica una sola vez (marca `contenido_para_ella` en settings); para recargar tras cambiar el JSON, subir `ParaEllaSeeder::VERSION`.
  - Ella se llama con varios apodos («Amor, Gordita, Mi vida»): `Love::herName()` rota uno por día.
  - Pendiente con el usuario: «juntos desde» quedó en 2026-03-01 porque solo dio «marzo 2026»; las 3 notas de fecha especial (aniversario, cumpleaños, día del examen) están inactivas hasta saber sus fechas; la fecha del examen (mediados de marzo-abril 2027) la pone ella en su perfil cuando salga el cronograma.
  - Se corrigieron solo tildes y erratas evidentes de sus textos (orgullosísimo, corazón, teniéndote, «ya llegó el tan ansiado día»…). Las dos cartas con foto (foto1, foto2) no tenían título: Claude les puso «Ábrela cuando quieras sentirte en casa» y «Ábrela cuando se te antoje una pizza».
- No se agregan imágenes de personajes con derechos (Shrek, Spider-Man, etc.): Claude no los dibuja ni los descarga. Las cartas aceptan las fotos o GIF que suba el propio usuario.
- Contrastar el catálogo con el temario oficial vigente y ajustar las reglas de puntuación de los simulacros si se confirman las oficiales.
- **Ideas:**
  - biblioteca de materiales;
  - notas de voz en las cartas;
  - aviso por correo o WhatsApp cuando ella pida ánimos (requiere configurar un servicio).
- **Si se publica en un servidor:**
  - HTTPS y `APP_DEBUG=false`;
  - un cron para `php artisan schedule:run`;
  - copias de seguridad de la base de datos y de `storage/app/private`.
