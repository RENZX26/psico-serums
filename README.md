# PSICO SERUMS

Plataforma web para preparar el examen SERUMS de Psicología.
**Banco de preguntas, exámenes anteriores, simulacros, flashcards, cuaderno de errores, analítica, plan de estudio y un espacio personal «Para ti» 💗.**

Hecha como regalo: una herramienta para que ella estudie y sienta que la acompañas aunque no estés ahí. Laravel 12 + MySQL + Blade + Tailwind CSS 4.

> **Para publicarla en internet** sigue [`DESPLIEGUE.md`](DESPLIEGUE.md).

## Qué incluye esta versión

**Estudiante**
- Registro, inicio y cierre de sesión, recuperación de contraseña, perfil y meta semanal.
- **Modo claro u oscuro** con el botón de luna/sol (se recuerda en cada navegador; la primera vez sigue la configuración del dispositivo).
- Cartas «Ábrela cuando…» con **foto o GIF animado** opcional, y mensaje personalizado cuando ella pide ánimos.
- Dashboard: pregunta del día, aciertos (en total y al primer intento), banco cubierto, preguntas por revisar, rendimiento por área, meta semanal, recomendación con su motivo y últimas respuestas.
- Banco de preguntas con filtros por área, tema, subtema, dificultad, fuente y estado (no resuelta, correcta, incorrecta o favorita, según tu último intento).
- Resolución de preguntas: la clave y la explicación aparecen **después** de responder. Hay atajos de teclado (A–E y Enter).
- Favoritas e historial de respuestas.

**Administrador** (`/admin`)
- CRUD de preguntas con 2 a 5 alternativas, la clave, la explicación, la justificación de las alternativas incorrectas, la fuente, la procedencia, la verificación y el estado editorial.
- Reglas de publicación: la pregunta debe estar aprobada, tener exactamente una respuesta correcta, una explicación, un área y un tema. Una pregunta marcada como «oficial» necesita además una fuente.
- Detección de posibles duplicados (mismo enunciado, sin contar tildes, mayúsculas ni signos).
- Importación desde CSV: primero valida el archivo y muestra un reporte, y luego importa todo o nada. Las preguntas importadas entran «En revisión».
- Áreas, temas y subtemas; fuentes con sus condiciones de uso; usuarios (rol y suspensión); historial de auditoría.

**Fase 2: exámenes y simulacros**
- **Simulacros** generales o por áreas: eliges cantidad, duración, dificultad y si se mezclan las alternativas.
  - Una pregunta a la vez, con navegación, marcas «para revisar» y guardado automático de cada respuesta.
  - Temporizador validado en el servidor y entrega automática al terminar el tiempo (también si el estudiante cerró el navegador).
  - Confirmación antes de entregar con el resumen de respondidas, sin responder y marcadas.
  - Resultados con puntaje, correctas, incorrectas, sin responder, tiempo usado, resultado por área, recomendaciones de repaso y revisión con claves y explicaciones.
  - Historial de simulacros y gráfico de evolución. Las respuestas también cuentan en las estadísticas del dashboard.
- **Archivo de exámenes anteriores**: filtros por año, tipo y verificación. Indica con claridad si una evaluación es oficial verificada, reconstruida o recopilada. Se puede resolver completa con tiempo o practicar pregunta por pregunta.
- **Panel de exámenes**: crea convocatorias y colecciones, asocia y ordena preguntas, define la verificación (una evaluación oficial exige fuente), y publica o retira.
  - El documento PDF original solo se carga si confirmas que tienes autorización. Se guarda en almacenamiento privado, sin enlaces públicos.

**Reglas de puntuación** (`config/serums.php` o `.env`): `SIMULACRO_PUNTOS_CORRECTA`, `SIMULACRO_PUNTOS_INCORRECTA`, `SIMULACRO_MINUTOS_POR_PREGUNTA`, etc.
Cada intento guarda las reglas y la copia de las preguntas con que se calificó, así que su resultado es reproducible aunque luego cambies las reglas o edites una pregunta.
La plataforma no afirma que el simulacro reproduce el examen oficial: contrasta estas reglas con las vigentes.

**Fase 3: memoria y refuerzo**
- **Flashcards con repetición espaciada.**
  - Se presenta una tarjeta a la vez: el estudiante intenta recordar, revela la respuesta y la valora con «No lo sé», «Me costó» o «Lo sé» (atajos: espacio, 1, 2 y 3). Cada botón muestra cuándo volverá la tarjeta.
  - Algoritmo (variante de SM-2): «No lo sé» vuelve en 10 minutos; «Lo sé» programa 2 días, luego 5 y después crece según la facilidad de la tarjeta; «Me costó» crece poco.
  - Límite de tarjetas nuevas por día (`FLASHCARDS_NUEVAS_POR_DIA`). Modos: pendientes de hoy, tarjetas difíciles y repaso libre.
  - Progreso guardado por usuario, con historial de cada repaso y nivel de dominio (aprendiendo o dominada).
- **Cuaderno de errores.**
  - Cada respuesta incorrecta, en práctica o en simulacro, entra sola al cuaderno con la cantidad de veces que se falló.
  - Filtros por área y tema, «resolver de nuevo» y «marcar como reforzada». Si se vuelve a fallar, la pregunta regresa a pendientes.
  - Muestra las flashcards relacionadas con cada pregunta y permite practicar todo el cuaderno desde el banco de preguntas.
  - La migración incorpora al cuaderno los errores que los estudiantes ya tenían registrados.
- **Panel de flashcards.**
  - Mazos por área o tema, y tarjetas con fuente, dificultad, etiquetas y pregunta vinculada.
  - Estados publicada, no publicada y archivada. Las tarjetas con repasos se archivan en lugar de borrarse.
  - Importación desde CSV con validación previa y publicación en bloque tras revisar.

**Fase 4: analítica y planificación**
- **Mi progreso** (`/progreso`), con selector de período (7, 30 o 90 días, o desde el inicio):
  - Indicadores: preguntas respondidas (separando nuevas y repasos), aciertos (también al primer intento), errores, tiempo de práctica, simulacros y repasos de flashcards, con su variación respecto del período anterior.
  - Evolución temporal: respuestas correctas e incorrectas por día o semana, y porcentaje de aciertos, en dos gráficos separados con tooltips y vista en tabla.
  - Rendimiento por área: aciertos, aciertos al primer intento, tendencia, cobertura del banco y marca de «débil» (al menos 8 respuestas y menos de 60 % de aciertos).
  - Temas con más dificultad, cumplimiento de la meta semanal de las últimas 8 semanas (con racha), evolución en simulacros y retención de flashcards.
- **Plan de estudio** (`/plan`): recomendaciones basadas en reglas, cada una con su motivo («Por qué: …») y su avance de la semana. Las reglas cubren:
  - áreas y temas débiles;
  - errores sin reforzar;
  - flashcards pendientes;
  - una semana sin simulacro;
  - áreas sin practicar;
  - exceso de repasos frente a preguntas nuevas;
  - ritmo atrasado respecto de la meta semanal.
- **Meta semanal sugerida** a partir del promedio de las últimas 4 semanas, más un 10 %.
- **Fecha de examen y días de estudio** en el perfil: calculan cuántas preguntas por semana y por día se necesitan para cubrir el banco a tiempo.
- **Dashboard**: muestra «Tu plan para esta semana» y la evolución de aciertos de las últimas 8 semanas.
- **Panel administrativo**: rendimiento de todos los estudiantes por área en los últimos 30 días.

Los umbrales están en `app/Support/ProgressAnalytics.php` (`WEAK_THRESHOLD`, `MIN_AREA_ANSWERS`, `MIN_TOPIC_ANSWERS`).

**Espacio «Para ti» 💗** (reemplaza la fase de planes y pagos)
- **Notas de amor automáticas.** Las escribes tú y aparecen según el momento:
  - al entrar cada día, como «tu nota de hoy»;
  - tras 3 respuestas incorrectas seguidas o un simulacro difícil (ánimo);
  - al lograr algo o sacar 70 % o más en un simulacro;
  - si estudia entre las 11 p. m. y las 5 a. m. (para que descanse);
  - en fechas especiales que se repiten cada año (aniversario, cumpleaños);
  - y notas sueltas.

  Se firman con tu firma y quedan guardadas en «Notas guardadas».
- **Cartas «Ábrela cuando…».** Unas las abre cuando quiera («cuando estés cansada», «cuando dudes de ti») y otras quedan selladas hasta que consigue un logro, con una barra que muestra cuánto le falta.
- **Logros y vales.** 14 logros de estudio (primera pregunta, 100 preguntas, 7 días seguidos, simulacro con 70 % o más, área dominada, el día del examen…). Al conseguirlos aparece una celebración con corazones y se desbloquean cartas y vales que tú defines (un helado, una cena…). Ella los canjea y tú los marcas como cumplidos.
- **Acompañarla a distancia.**
  - Su inicio muestra un saludo con su apodo, la foto de ustedes, los días juntos y la cuenta regresiva a su examen con tu promesa para después.
  - El botón «Necesito ánimos» te llega a tu panel (con aviso en el menú); tu respuesta aparece en su inicio.
  - En «Cómo va ella» ves su actividad de hoy, su semana, su racha, sus logros y lo que su plan le sugiere.
- **Panel «Para ella 💗»** (`/admin/para-ella`): Cómo va ella · Notas de amor · Cartas · Vales · Personalizar (apodo, tu nombre, firma, juntos desde, promesa, foto privada y registro abierto o cerrado).
- **Registro cerrable.** Cuando ella ya tenga su cuenta, desmarca «Registro abierto» en Personalizar para que nadie más pueda registrarse.
- `php artisan db:seed --class=LoveSeeder` carga notas, cartas y vales de ejemplo **para que los edites con tus palabras**. Solo se cargan si aún no hay contenido.

**Integridad de los datos**
- Cada respuesta guarda una copia de la pregunta tal como se respondió (con su versión), así que el historial no cambia si luego se edita la pregunta.
- Las preguntas que ya tienen respuestas no se borran: se archivan.
- Los permisos se validan en el servidor, y el inicio de sesión tiene un límite de intentos.

## Instalación (Windows con XAMPP o Laragon)

Necesitas PHP 8.2 o superior, Composer, MySQL y Node.js 18 o superior.

1. Crea una base de datos vacía llamada `psico_serums`, en phpMyAdmin o en HeidiSQL (`utf8mb4_unicode_ci`).
2. Abre una terminal en `C:\Proyectos\psico-serums` y ejecuta:

```bash
composer install
copy .env.example .env
php artisan key:generate
```

3. Abre `.env` y revisa `DB_USERNAME` y `DB_PASSWORD`; en XAMPP, por defecto son `root` y una contraseña vacía. Cambia también `ADMIN_EMAIL` y `ADMIN_PASSWORD`.
4. Crea las tablas y carga los datos iniciales:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

5. Abre http://localhost:8000.
   - Para entrar como administrador, usa el correo y la contraseña de `ADMIN_EMAIL` y `ADMIN_PASSWORD`.
   - Para probar como estudiante, crea una cuenta desde «Crear cuenta».

> Mientras programas, usa `npm run dev` en otra terminal en vez de `npm run build`: los cambios de estilos se verán al instante.

### Actualizar una instalación anterior

```bash
php artisan migrate
php artisan db:seed --class=LoveSeeder            # ejemplos de notas, cartas y vales (no duplica)
php artisan db:seed --class=DemoQuestionSeeder    # «Simulacro de demostración» (Fase 2; no duplica)
php artisan db:seed --class=DemoFlashcardSeeder   # mazo «Conceptos clave (demostración)» (Fase 3; no duplica)
php artisan db:seed --class=MaterialSerumsSeeder  # exámenes MINSA 2025-I/II y balotario IA (no duplica)
php artisan migrate                               # (si aún no) columna de imagen en las cartas
npm run build
```

En producción, programa `php artisan schedule:run` cada minuto (cron o Programador de tareas de Windows). Así se ejecuta `simulacros:cerrar-vencidos`, que entrega los simulacros abandonados. Sin ese comando, los simulacros vencidos igual se cierran cuando el estudiante vuelve a entrar.

### Pruebas automáticas

```bash
php artisan test
```

Son 85 pruebas: registro y acceso, permisos por rol, práctica, historial inmutable, filtros, publicación, versionado, archivado, importación CSV, usuarios, simulacros (puntuación, tiempo vencido, entrega automática, reproducibilidad), exámenes, repetición espaciada, flashcards, cuaderno de errores, estadísticas, plan de estudio y el espacio «Para ti», y la carga del material real con la aplicación de la clave oficial. Usan SQLite en memoria, que viene activado en XAMPP (extensión `pdo_sqlite`).

## Datos iniciales

- **10 áreas con sus temas**: es la organización de trabajo propuesta en el documento de inicio. *Debe contrastarse con el temario oficial vigente* antes de cargar contenido definitivo.
- **15 preguntas de demostración** de elaboración propia, publicadas para poder probar la plataforma. No son preguntas oficiales: revísalas o archívalas antes de abrir la plataforma a estudiantes.
- **«Simulacro de demostración»**: una evaluación de tipo simulacro propio (no oficial) con esas 15 preguntas.
- **Mazo «Conceptos clave (demostración)»**: 15 flashcards de elaboración propia, vinculadas a las preguntas de demostración.
- **Material real** (`MaterialSerumsSeeder`, datos en `database/data/serums/`):
  - **Exámenes SERUMS Psicología 2025-I y 2025-II del MINSA** (100 preguntas cada uno): enunciados, alternativas y **clave oficial** publicada por el MINSA, con una explicación por pregunta. Aparecen en *Exámenes anteriores* como «Oficial verificada» y se pueden resolver como simulacro.
  - **Balotario de 200 preguntas** generado con ChatGPT según el temario, marcado «Verificada» (revisado por el administrador; no es oficial).

### Aplicar la clave oficial a un examen nuevo

Los exámenes 2025 ya traen su clave oficial. Si más adelante se carga un examen sin clave, descarga de gob.pe el PDF de claves de **Psicología** y escribe las 100 letras en orden:

```bash
php artisan serums:clave 2025-II "BABBBCCDDC..." --revisar   # muestra en qué preguntas difiere, sin guardar
php artisan serums:clave 2025-II "BABBBCCDDC..."             # aplica la clave oficial
```

También acepta el formato `"1-B 2-A 3-B …"`. Al aplicarla, las respuestas se corrigen donde haga falta, el examen y sus preguntas pasan a «Oficial verificada» y desaparece el aviso de clave propuesta. Las preguntas cuya respuesta cambió quedan marcadas para que se les escriba una explicación nueva.

## Importar preguntas desde Excel

1. En el panel, ve a **Importar CSV → Descargar plantilla**.
2. Llena la plantilla en Excel y guárdala con **Archivo → Guardar como → CSV UTF-8**.
3. Sube el archivo, revisa el reporte y confirma la importación.

Columnas: `area, tema, subtema, dificultad, enunciado, a, b, c, d, e, correcta, explicacion, fuente, procedencia`.
Son obligatorias `area, tema, dificultad, enunciado, a, b, correcta, explicacion`. El área tiene que existir; los temas y fuentes nuevos se crean solos.

## Estructura principal

```
app/Enums/                 Roles, dificultad y estados (editorial, publicación, verificación)
app/Models/                User, Area, Topic, Source, Question, Alternative, UserAnswer, AuditLog
app/Support/               StudentStats, QuestionImporter, SimulationService, SpacedRepetition, FlashcardImporter, ProgressAnalytics, StudyPlanner, Audit
app/Http/Controllers/      Estudiante: Dashboard, Practice, History, Profile
app/Http/Controllers/Admin Panel: Question, Catalog, Source, Import, User, Admin
database/migrations/       Esquema de base de datos
database/seeders/          Catálogo inicial, preguntas de demostración y administrador
resources/views/           Vistas Blade (diseño azul oscuro y turquesa, responsive)
tests/                     Pruebas automáticas
```

## Ideas para más adelante

- Biblioteca de materiales de consulta (normativa, guías y resúmenes).
- Notas de voz o fotos dentro de las cartas.
- Avisos por correo o WhatsApp cuando ella pida ánimos (requiere configurar un servicio de correo o mensajería).
