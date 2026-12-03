# Plan: SJB WP Cookies (`sjb-wp-cookies`)

Creado: 2026-12-01 · Estado: **en desarrollo, fase 1** (ver «Estado del proyecto»)

## Estado del proyecto (actualizado 2026-12-02)

| Tarea | Estado |
|---|---|
| F1-1: Composer, `Singleton`, enums, `Plugin`, `Ajustes`, `Pais`, `pais.php`, `Admin` | Hecha, probada y commiteada (`5a7611c`) |
| F1-1b: guardado por AJAX con la API REST (`Api`, `admin.js` con `PeticionesSjb` y `AvisosSjb`, `admin.css`) | Hecha, probada y commiteada (`128f60d`) |
| F1-2: `cabecera.js` + `Frontend::cabecera()` (consentimiento, país y carga de Tag Manager) | Hecha, probada y commiteada (`3c851b3`). Casos 1, 4 y 7 del plan, y cookie aceptada o rechazada escrita desde la consola |
| F1-3: banner (HTML, `banner.js`, `banner.css`, recarga y shortcode) y `Textos::todos()` sin Polylang | Hecha por Cursor y revisada el 2026-12-03 (diff e informe correctos; extras aceptados: `Frontend::boton()` y `BannerSjb.pulsar()`). Probada en wordpress.lan el 2026-12-03: las 13 pruebas, bien (banner, Aceptar, Rechazar, Configurar, Esc, Guardar, `#sjb-cookies-ajustes` al cargar, arriba y centro, shortcode, teclado, móvil y textos propios). **Pendiente de commit** |
| F1-3b: shortcode `[sjb_cookies_politica]`. El enlace a la política solo sale donde se ponga el shortcode en el mensaje (ya no se añade solo al final), con un aviso de que es obligatorio bajo el campo. Al guardar la pestaña Banner con un mensaje propio sin el shortcode, `admin.js` pide confirmación con `confirm()` (Aceptar guarda, Cancelar no) | Hecha por Cursor, revisada y probada en wordpress.lan el 2026-12-03 (las 7 pruebas, bien). **Pendiente de commit** |
| F1-4, F1-5 y fase 2 | Pendientes |

**Cómo se trabaja:** Claude analiza y prepara los prompts, el agente (Cursor) los ejecuta y Claude revisa el resultado con `git diff`. El commit lo hace siempre el usuario. Reglas completas en `~/.claude/CLAUDE.md`.

**Entorno:**
- Código en `/home/tecnico/webproyects/wp.lan/httpdocs/wp-content/plugins/sjb-wp-cookies/`, con repositorio git propio (rama `main`).
- Se puede probar en cualquiera de los dos sitios de prueba: `wp.lan` o `wordpress.lan` (WordPress 7.1.5). Las pruebas de F1-2 se hicieron en **wordpress.lan** (`/var/www/vhost/wordpress.lan/httpdocs`), con el plugin activo y sin GDPR Cookie Compliance ni sjb-rgpd-gtm. Para probar, el usuario sincroniza la carpeta del plugin con el comando de VS Code «🔄 SJBSYNC-WPLAN» (rsync; excluye `.git`, copia `vendor/`).
- Si en el sitio de pruebas están activos GDPR Cookie Compliance o sjb-rgpd-gtm, hay que desactivarlos antes de probar: si no, se mezclan dos `consent default` y Tag Manager se carga dos veces.
- Sin un `GTM-…` en los ajustes, la parte pública no imprime nada. Para probar vale uno inventado (en wordpress.lan, `GTM-123`).

**Lecciones de las pruebas:**
- `PeticionesSjb` copia el nonce al arrancar. Para probar el error de sesión no sirve cambiar `window.sjbWpCookiesAdmin.nonce` en la consola: hay que cerrar la sesión en otra pestaña y guardar sin recargar.
- En una petición REST no se carga el administrador. `Api` llama directamente a `Admin::sanear()` y carga `wp-admin/includes/template.php` para `add_settings_error()`.
- La primera vez que se guarda la opción, WordPress la sanea dos veces (`add_option`). `Admin::$saneado` lo resuelve.
- **Zona horaria:** en Chrome, DevTools → Ctrl+Shift+P → «Show Sensors» → Location. «Berlin» o «No override» para Europa; «San Francisco» para fuera. Solo vale con DevTools abierto. Antes de cada cambio, borrar `sjb_wp_cookies_pais` de Session storage: si no, se reutiliza la marca anterior.
- **Simular una decisión sin banner:** `sjbWpCookies.consentimiento.escribirCookie({analitica: 1, marketing: 0, preferencias: 1}); location.reload();` (o con 0 para rechazar). La cookie `sjb_wp_cookies` no existe hasta que hay una decisión.
- **Qué mirar:** la entrada `consent`/`default` de `dataLayer` en la consola, y `gtm.js` en Network. Con un contenedor inventado, Tag Manager se ejecuta igual (salen `gtm.dom` y `gtm.load`).

**Preferencias del usuario ya aplicadas:**
- Toasts siempre abajo a la derecha.
- Recargar la página al aceptar, rechazar o guardar en el banner.
- Singleton con trait, sin funciones globales.

## Objetivo

Plugin propio que gestiona el consentimiento de cookies y carga Google Tag Manager solo cuando toca. En la fase 2 genera también los eventos de comercio electrónico de WooCommerce para Analytics 4.

Sustituye a:

| Plugin actual | Lo sustituye |
|---|---|
| GDPR Cookie Compliance (Moove) | Fase 1 |
| sjb-rgpd-gtm | Fase 1 |
| GTM4WP (eventos de WooCommerce) | Fase 2 |

Solo para nuestras webs. No se publica.

## Decisiones tomadas

- **Alcance:** solo el consentimiento de Tag Manager. Lo que carguen otros plugins o el tema no es cosa de este plugin.
- **Solo Tag Manager:** el ID tiene que empezar por `GTM-`. Analytics se configura dentro de Tag Manager.
- **Categorías:**
  - Necesarias: siempre activas.
  - Analítica: activa.
  - Marketing y preferencias: preparadas, pero desactivadas por defecto. Se activan con un interruptor en los ajustes.
- **Señales de anuncios** (`ad_storage`, `ad_user_data`, `ad_personalization`): solo se conceden si marketing está activo en la web y el visitante lo acepta. Con marketing desactivado, siempre `denied`.
- **Recarga:** al aceptar, rechazar o guardar la configuración, se guarda la cookie y se recarga la página. Cada página decide una sola vez, al cargar, según la cookie.
- **País:** se mantiene la lógica de sjb-rgpd-gtm:
  - El país se decide en el navegador (Cloudflare, `pais.php` o zona horaria), y el resultado se guarda en `sessionStorage`.
  - Sin decisión previa, en el EEE, Reino Unido o Suiza, o si el país no se conoce, no se carga Tag Manager.
  - En el resto, se carga con retraso.
- **Idiomas:** español y gallego. Los textos del banner se traducen con Polylang si está activo.
- **Estilo:** usa las fuentes del tema y no carga fuentes externas.
- **Caché:** el HTML es el mismo para todos los visitantes. Todo lo que depende del visitante se decide en el navegador.
- **Fase 1:** sin registro de consentimientos en la base de datos.
- **WooCommerce:** solo carrito y caja clásicos (shortcode), como trabaja The7.
- **Tag Manager:** el contenedor no debe tener etiquetas de Consent Mode ni de banner. Solo la etiqueta de Google (`G-…`, todas las páginas) y, en tiendas, la regla de eventos de la tienda.

- **Carga de Tag Manager:** basta con que esté aceptada analítica **o** marketing. Tag Manager no pone cookies por sí mismo, y cada etiqueta respeta su señal. Mientras marketing esté desactivado, equivale a «solo analítica».
- **Banner en todo el mundo.** Fuera de Europa, Tag Manager se carga con permiso concedido aunque no se haya contestado, pero el visitante puede rechazar.
- **Duración de la elección:** 12 meses por defecto, ajustable. La AEPD recomienda no pasar de 24.
- **Código JS:** inline en `wp_head` el que fija el consentimiento y carga Tag Manager, porque tiene que ir antes que nada. En un fichero aparte, con `defer`, el del banner.

## Fase 1: banner, consentimiento y Tag Manager

### Cookie de consentimiento

- **Nombre:** `sjb_wp_cookies`.
- **Contenido** (JSON):
  - `v`: la versión de la política;
  - `f`: la fecha de la decisión;
  - `c`: `{ analitica: 0|1, marketing: 0|1, preferencias: 0|1 }`.
- **Atributos:** `path=/`, `SameSite=Lax`, `Secure` si la web va por https, y `max-age` según la duración elegida.
- **Se vuelve a preguntar** si cambia la versión de la política en los ajustes o si caduca la cookie.
- La escribe el JavaScript. PHP no la lee, por la caché.

### Señales de Consent Mode

| Señal | Depende de |
|---|---|
| `analytics_storage` | analítica |
| `ad_storage`, `ad_user_data`, `ad_personalization` | marketing (siempre `denied` si está desactivado) |
| `personalization_storage` | preferencias (siempre `denied` si está desactivado) |
| `functionality_storage`, `security_storage` | siempre `granted` (necesarias) |

Sin cookie:
- **zona restringida o país desconocido:** todo `denied`;
- **resto:** `granted` en las categorías activas.

### Comportamiento en cada página

1. Se lee la cookie `sjb_wp_cookies`.
2. Si no existe, pero sí `moove_gdpr_popup`, se migra: `thirdparty` pasa a analítica, `advanced` a marketing y `preference` a preferencias. Se escribe la cookie nueva, sin recargar.
3. **Si hay decisión:**
   - Se fija el `consent default` según la cookie.
   - Si están aceptadas analítica o marketing, Tag Manager se carga con retraso.
   - No se muestra el banner.
4. **Si no hay decisión:**
   - Se averigua el país.
   - Se fija el `consent default`.
   - Fuera de la zona restringida, se carga Tag Manager con retraso.
   - Se muestra el banner.
5. **Al aceptar, rechazar o guardar:** se escribe la cookie y se recarga la página.
6. **Retraso:** `idle` por defecto (tras `load`, con `requestIdleCallback` y 2 s como máximo), o `interaccion`, según los ajustes.

### Banner y configuración

- **Primera capa:**
  - título;
  - texto con enlace a la política de cookies. El enlace lo pone el shortcode `[sjb_cookies_politica]`, que hay que escribir en el mensaje donde se quiera (obligatorio: lo pide la AEPD). No se añade solo. El mensaje por defecto ya lo lleva;
  - botones **Aceptar**, **Rechazar** y **Configurar**, del mismo tamaño y con el mismo peso.
- **Configuración:**
  - una lista de las categorías activas en la web, con un interruptor y una descripción cada una;
  - necesarias, fija;
  - botones **Guardar**, **Aceptar todo** y **Rechazar todo**.
- **Volver a abrir:**
  - shortcode `[sjb_cookies_ajustes]`, que pinta un enlace;
  - y cualquier enlace a `#sjb-cookies-ajustes`, por ejemplo en un menú.
- **Accesibilidad:**
  - etiquetas `<button>`;
  - `role="dialog"` y `aria-modal` en la configuración;
  - foco en el primer botón;
  - Esc cierra la configuración;
  - se puede usar con el teclado.
- **CSS mínimo:**
  - `font-family: inherit`;
  - variables CSS para colores y radio, con un color de acento configurable;
  - sin fuentes externas.

### Pantalla de ajustes

**Ubicación:** **Ajustes → SJB WP Cookies** (`options-general.php?page=sjb-wp-cookies`), sin menú propio. Capacidad: `manage_options`.

**Funcionamiento:**
- Settings API de WordPress.
- Una sola opción, `sjb_wp_cookies`: un array con todos los valores.
- Pestañas con `?tab=`. Cada pestaña es un formulario propio. Al guardar, `sanear()` solo cambia los campos de la pestaña enviada y conserva los demás.
- Enlace «Ajustes» en la fila del plugin, en la lista de plugins.

```
Ajustes › SJB WP Cookies
[ General ] [ Categorías ] [ Banner ] [ Estado ]
```

**General**

| Campo | Tipo | Por defecto |
|---|---|---|
| ID del contenedor | texto, validado `GTM-[A-Z0-9]+` | vacío (no carga Tag Manager) |
| Página de la política de cookies | selector de páginas | ninguna |
| Versión de la política | número entero ≥ 1; subirlo vuelve a preguntar a todos | 1 |
| Duración de la elección | meses, de 1 a 24 | 12 |
| Carga diferida | `idle` / `interaccion` | `idle` |

**Categorías**

| Campo | Tipo | Por defecto |
|---|---|---|
| Necesarias | fija, solo informativa | siempre aceptada: el visitante no puede desactivarla |
| Analítica | fija, solo informativa | siempre aparece en el banner; **la acepta o la rechaza el visitante** |
| Marketing | interruptor | desactivada |
| Preferencias | interruptor | desactivada |
| Descripción de cada categoría | área de texto | texto por defecto traducible |

**Banner**

| Campo | Tipo | Por defecto |
|---|---|---|
| Título | texto | por defecto traducible |
| Mensaje | área de texto (HTML básico: enlaces, negrita) | por defecto traducible |
| Textos de los botones (Aceptar, Rechazar, Configurar, Guardar) | texto | por defecto traducibles |
| Color de acento | selector de color de WordPress | color de enlace neutro |
| Posición | **arriba**: barra en la parte superior de la pantalla, la página sigue visible · **centro**: ventana en el centro de la pantalla, con un fondo semitransparente detrás · **abajo**: barra al pie de la pantalla, la página sigue visible | abajo |

Reglas de los textos:
- **Campo vacío:** se usa el texto por defecto, traducido con el fichero `.po` (español y gallego).
- **Campo rellenado:** se usa ese texto. Si Polylang está activo, se registra como cadena y se traduce en **Idiomas → Traducciones de cadenas**.

**Estado** (solo lectura)

- **Contenedor:** el que se está usando, o un aviso si no hay ninguno válido.
- **Fuente de país en esta petición:** Cloudflare, servidor o zona horaria, como en sjb-rgpd-gtm.
- **Plugins en conflicto:**
  - GDPR Cookie Compliance o sjb-rgpd-gtm activos;
  - GTM4WP con el contenedor activado o con su Consent Mode activo;
  - Site Kit insertando etiquetas.

  Estos avisos salen también como aviso de administración en todo el escritorio, solo para quien tenga `manage_options`.
- **Recordatorio de Tag Manager:** el contenedor no debe tener etiquetas de Consent Mode ni de banner.

### Filtros (los de sjb-rgpd-gtm, renombrados)

- `sjb_wp_cookies_fuente`
- `sjb_wp_cookies_regiones`

El retraso pasa a los ajustes.

### Arquitectura PHP

- **PHP 8.3 como mínimo.** Se usan sus características cuando aportan:
  - `declare(strict_types=1)` en todos los ficheros;
  - tipos en propiedades, parámetros, retornos y constantes de clase;
  - enums respaldados en lugar de listas de cadenas;
  - `readonly` donde el valor no cambia;
  - `match` en lugar de `switch`.
- **Todo en clases, enums y traits,** bajo el espacio de nombres `SJB\WpCookies`. **Ninguna función global.** Los ficheros sueltos (`sjb-wp-cookies.php` y `pais.php`) solo cargan el autoload y llaman a un método.
- **Singleton con un trait** (`Singleton`) en las clases que se instancian una vez y registran hooks:
  - `instancia(): static`;
  - constructor privado;
  - `__clone()` privado;
  - `__wakeup()` lanza una excepción.

  Los enums y las clases sin estado no lo necesitan.
- **Composer, solo para el autoload PSR-4** (`SJB\WpCookies\` → `src/`), sin dependencias de producción. `vendor/` se commitea, porque las webs se suben por sftp sin ejecutar Composer. Si se añaden dependencias de desarrollo, se ignoran con `.gitignore`.
- **Hooks:** cada clase registra los suyos en su constructor. `Plugin` crea las demás según el contexto: el administrador o la parte pública.
- **Desinstalación:** con `register_uninstall_hook()` y un método estático de `Plugin`, sin `uninstall.php`.
- **Estilo:** 4 espacios, llaves en la misma línea (K&R), comentarios en español.

### Estructura de ficheros

```
sjb-wp-cookies/
    sjb-wp-cookies.php          Cabecera del plugin, require del autoload y Plugin::instancia()
    pais.php                    Endpoint sin WordPress: require del autoload y Pais::responder()
    composer.json
    vendor/                     Solo el autoload de Composer (se commitea)
    src/
        Plugin.php              Singleton. Arranque, constantes, carga de textos, creación de Admin o Frontend, desinstalación
        Traits/
            Singleton.php
        Enums/
            Categoria.php       NECESARIAS, ANALITICA, MARKETING, PREFERENCIAS, con las señales de Consent Mode de cada una
            FuentePais.php      CLOUDFLARE, SERVIDOR, ZONA
            Retardo.php         IDLE, INTERACCION
            Pestana.php         GENERAL, CATEGORIAS, BANNER, ESTADO (pestañas de la pantalla de ajustes)
            Posicion.php        ARRIBA, CENTRO, ABAJO
        Ajustes.php             Singleton. Opción con valores por defecto, getters tipados, categorías activas, ID GTM validado
        Pais.php                Fuente de país, regiones restringidas y respuesta del endpoint (sin depender de WordPress)
        Textos.php              Singleton. Textos por defecto, traducción y registro en Polylang
        Admin.php               Singleton. Menú, registro de ajustes, saneado, pantalla y avisos de conflicto
        Api.php                 Singleton. Rutas REST (sjb-wp-cookies/v1), permisos y formato único de respuesta
        Frontend.php            Singleton. Cabecera inline, encolado, HTML del banner y shortcode
    assets/
        js/cabecera.js          Se imprime inline en wp_head
        js/banner.js            Se encola con defer
        css/banner.css
        js/admin.js             Pantalla de ajustes: PeticionesSjb (peticiones REST y carga), AvisosSjb (toasts), guardado por AJAX y selector de color
        css/admin.css           Toasts
    languages/
        sjb-wp-cookies.pot
        sjb-wp-cookies-gl_ES.po / .mo
    README.md
    CHANGELOG.md
    PLAN-sjb-wp-cookies.md      Este fichero
```

`cabecera.js` se guarda como fichero para poder editarlo y comprobarlo con `node --check`. PHP lo lee e imprime su contenido inline en `wp_head`.

### Clases y métodos previstos (confirmados el 2026-12-01; en F1-1 se añadieron `Plugin::ruta()`, `Admin::sanearValor()` y `Admin::pintarEstado()`, en F1-1b la clase `Api`, y en F1-2 `ConsentimientoSjb.escribirCookie()`)

**`Traits\Singleton`**
- `instancia(): static`, `__construct()` privado, `__clone()` privado, `__wakeup()` que lanza una excepción.

**`Enums\Categoria`** (enum respaldado por `string`)
- Casos: `NECESARIAS`, `ANALITICA`, `MARKETING`, `PREFERENCIAS`.
- `senales(): array`: las señales de Consent Mode que controla cada una.
- `obligatoria(): bool`: solo `NECESARIAS`.

**`Enums\FuentePais`**, **`Enums\Retardo`**, **`Enums\Pestana`** y **`Enums\Posicion`** (enums respaldados por `string`)
- `etiqueta(): string`: el texto traducible que se muestra en la pantalla de ajustes.
- `Pestana::desdePeticion(): self`: la pestaña de `$_GET['tab']`, o `GENERAL` si no es válida.

**`Plugin`** (singleton)
- Constantes: `VERSION`, `SLUG`, `FICHERO`.
- `__construct()`: carga los textos y crea `Admin` o `Frontend`.
- `static desinstalar(): void`: borra la opción.

**`Ajustes`** (singleton)
- `todos(): array`: la opción, combinada con los valores por defecto.
- `idContenedor(): string`: el ID `GTM-` validado, o una cadena vacía.
- `categoriasActivas(): array<Categoria>`.
- `retardo(): Retardo`, `mesesDuracion(): int`, `versionPolitica(): int`, `paginaPolitica(): int`, `colorAcento(): string`, `posicion(): Posicion`.
- `texto( string $clave ): string`: el texto guardado en los ajustes, o una cadena vacía (la regla de «vacío = por defecto» la aplica `Textos`).
- `static valoresPorDefecto(): array`.

**`Pais`** (sin estado, métodos estáticos; no depende de WordPress, para que la use `pais.php`)
- Constantes: `REGIONES_RESTRINGIDAS`, `VARIABLES_SERVIDOR`.
- `static fuente(): FuentePais`: la fuente de país de la petición. El filtro `sjb_wp_cookies_fuente` se aplica solo si existe `apply_filters()`.
- `static codigoServidor(): string`: el código de las variables del servidor, o una cadena vacía.
- `static regiones(): array`, con el filtro `sjb_wp_cookies_regiones` en las mismas condiciones.
- `static responder(): never`: envía las cabeceras sin caché y el JSON `{"pais":"XX"}`, y termina.

**`Textos`** (singleton)
- `todos(): array`: los textos finales, de los ajustes o por defecto, traducidos con Polylang si está activo.
- `registrarCadenas(): void`: registra los textos en Polylang.

**`Admin`** (singleton)
- `anadirMenu()`: la página en Ajustes.
- `enlaceAjustes( array ): array`: el enlace «Ajustes» en la lista de plugins.
- `campos( Pestana ): array`: la definición única de los campos de cada pestaña (clave, tipo, etiqueta y opciones). La usan `registrarAjustes()`, `sanear()` y `pantalla()`.
- `registrarAjustes()`: `register_setting()`, con una sección y sus campos por pestaña.
- `sanear( array ): array`: valida solo los campos de la pestaña enviada y conserva el resto.
- `pantalla()`: el título, las pestañas y el formulario de la pestaña actual (o la información de Estado).
- `pintarCampo( array ): void`: un único método que pinta cualquier campo según su tipo (texto, área de texto, número, selector, interruptor, página o color). Así no hay un método por campo.
- `conflictos(): array`: la lista de conflictos detectados. La usan la pestaña Estado y `avisosConflicto()`.
- `avisosConflicto()`: los avisos de administración.
- `encolar( string ): void`: el selector de color de WordPress, solo en esta pantalla.

**`Frontend`** (singleton)
- `cabecera()`: en `wp_head` con prioridad 0. Imprime la configuración y `cabecera.js`.
- `encolar()`: `banner.css` y `banner.js` (con `defer`).
- `banner()`: en `wp_footer`. Imprime el HTML del banner y de la configuración.
- `shortcodeAjustes()`: `[sjb_cookies_ajustes]`.
- `shortcodePolitica()` (F1-3b): `[sjb_cookies_politica]`, enlace a la página de la política. En el mensaje del banner solo se ejecuta este shortcode.

**JavaScript (ES6, una clase por fichero, sin variables globales salvo la configuración `window.sjbWpCookies`)**
- `cabecera.js`: clase `ConsentimientoSjb`, con `leerCookie`, `migrarMoove` (F1-5), `resolverPais` (con los auxiliares de sjb-rgpd-gtm), `emitirConsentimiento`, `cargarGtm`, `programarCarga` e `iniciar`. Además, `escribirCookie( categorias )`, que escribe la cookie sin recargar: la usan `banner.js` y `migrarMoove`. La instancia queda en `window.sjbWpCookies.consentimiento`, con la decisión leída en `decision` (`null` si no hay).
- `banner.js`: clase `BannerSjb`, con `mostrar`, `abrirConfiguracion`, `cerrarConfiguracion` y `guardar( eleccion )`, que escribe la cookie y recarga.

### Prompts previstos (cada uno con su revisión y su commit)

1. **F1-1:** `composer.json` y autoload, el trait `Singleton`, los enums, `Plugin`, `Ajustes`, `Pais`, `pais.php` y `Admin` (pantalla de ajustes con saneado, Estado y avisos de conflicto).
2. **F1-1b:** guardado de los ajustes por AJAX con la API REST. Clase `Api` (`registrarRutas()`, `permiso()`, `guardarAjustes()`, `responder()`), ruta `POST sjb-wp-cookies/v1/ajustes` que reutiliza `Admin::sanear()`, y `admin.js` con las clases `PeticionesSjb` (rutina centralizada de peticiones y estado de carga) y `AvisosSjb` (toasts). Las pestañas siguen siendo enlaces con recarga. Si el JavaScript falla, el formulario guarda a la antigua.
3. **F1-2:** `cabecera.js` y `Frontend::cabecera()`: consentimiento, país y carga de Tag Manager.
4. **F1-3:** banner: HTML, `banner.js`, `banner.css`, recarga y shortcode. Incluye la clase `Textos` con `todos()` (texto guardado o por defecto con `__()`), porque el banner la necesita.
5. **F1-4:** Polylang en `Textos` (`registrarCadenas()` y traducción en `todos()`, también del enlace a la política), `.pot` y traducción al gallego.
6. **F1-5:** migración de la cookie de Moove, README y CHANGELOG (1.0.0). Los avisos de conflicto y la desinstalación van en F1-1, con `Admin` y `Plugin`.

### Pruebas de la fase 1 (manuales, en el navegador)

Antes de cada caso, borrar las cookies `sjb_wp_cookies` y `moove_gdpr_popup` y las claves de `sessionStorage` `sjb_rgpd_pais` y `sjb_wp_cookies_pais`.

| # | Caso | Esperado |
|---|---|---|
| 1 | `Europe/Madrid`, sin cookie | Banner. No se pide `gtm.js`. |
| 2 | Caso 1, pulsando **Aceptar** | Recarga. Se pide `gtm.js` tras `load`. `analytics_storage: granted`. |
| 3 | Caso 1, pulsando **Rechazar** | Recarga. Sin banner. No se pide `gtm.js`. |
| 4 | `America/New_York`, sin cookie | Banner. Se pide `gtm.js` tras `load`. |
| 5 | Caso 4, pulsando **Rechazar** | Recarga. No se pide `gtm.js`. |
| 6 | Con cookie `moove_gdpr_popup` aceptada | Se crea `sjb_wp_cookies`. Sin banner. Se pide `gtm.js`. |
| 7 | Subir la versión de la política | Vuelve a salir el banner. |
| 8 | Enlace `#sjb-cookies-ajustes` | Abre la configuración. |
| 9 | Visita desde un enlace con `?utm_source=prueba` y aceptar | Tras la recarga, Analytics atribuye la sesión a `prueba` (Tiempo real). |
| 10 | Web con Polylang en gallego | Banner en gallego. |
| 11 | Con caché de página activa | Mismo HTML para todos. La decisión, correcta en cada navegador. |

### Migración de cada web

1. Desactivar GDPR Cookie Compliance y sjb-rgpd-gtm. En las tiendas, desactivar todavía no GTM4WP: mantener sus eventos hasta la fase 2, con su opción de contenedor en **Off**.
2. Activar `sjb-wp-cookies`, poner el `GTM-…` y la página de la política.
3. En Tag Manager: pausar o borrar las etiquetas de Consent Mode o de banner y publicar.
4. Pasar las pruebas 1 a 6.

## Fase 2: eventos de WooCommerce para Analytics 4

Solo se carga si WooCommerce está activo. Se esboza aquí; se detallará al terminar la fase 1.

- **Eventos:**
  - `view_item_list`, `select_item`, `view_item`;
  - `add_to_cart` (por AJAX y sin AJAX), `remove_from_cart`, `view_cart`;
  - `begin_checkout`, `add_shipping_info`, `add_payment_info`;
  - `purchase`.
- **Formato:** el estándar de Analytics 4, igual que GTM4WP, para que los contenedores ya configurados sigan funcionando:
  - `event`;
  - `ecommerce: { currency, value, items[] }`, con `item_id`, `item_name`, `item_variant`, `item_category…`, `price` y `quantity`;
  - en `purchase`, también `transaction_id`, `tax`, `shipping` y `coupon`.
  - Antes de cada evento se envía `{ ecommerce: null }`.
- **`purchase`:** se envía una sola vez por pedido, guardando una marca en los datos del pedido. Compatible con HPOS.
- **Datos:** siempre se escriben en el `dataLayer`. Si Tag Manager no está cargado, se quedan en la página, sin enviarse.
- **Fichero `gtm/tienda.json`:** el contenedor exportado con la variable «ID Analytics», la variable integrada Event, el activador «Eventos tienda» y la etiqueta «GA4 - Eventos tienda».
- **Al terminar:** se desactiva GTM4WP en las tiendas.

## Cambios pendientes

1. **Texto de las categorías fijas en Ajustes → Categorías.** Hoy `Admin::pintarCampo()` pone «Siempre activa» en necesarias y en analítica, y en la analítica puede entenderse que siempre está aceptada. Cambiarlo por «Siempre se muestra» o «Siempre visible», con un texto propio para cada campo fijo (clave `texto` en `campos()`):
   - Necesarias: siempre aceptadas; el visitante no puede desactivarlas.
   - Analítica: siempre aparece en el banner; el visitante decide si la acepta.
2. **Mensaje por defecto del banner (en F1-4).** El texto actual de `Textos::todos()` («Usamos cookies de analítica y, si hace falta, de otras categorías. Puedes aceptarlas, rechazarlas o configurarlas.») suena raro. Se cambia en F1-4, antes de generar el `.pot`, por algo como «Usamos cookies propias y de terceros para analizar cómo se usa la web. Puedes aceptarlas, rechazarlas o elegir cuáles permites.». Acordado el 2026-12-03.
3. **Texto por defecto en gris en los campos vacíos (en F1-4).** En la pantalla de ajustes, los campos de texto del banner y las descripciones de las categorías muestran su texto por defecto como `placeholder`: se ve qué saldrá, pero no se guarda. No se rellena el campo con ese texto, porque se perderían la traducción con el `.po` y las mejoras futuras de los textos. Cambios: `Textos::porDefecto()` (método nuevo, público, que también usa `todos()`) y `Admin::pintarCampo()` pone el `placeholder` en los campos con texto por defecto. Acordado el 2026-12-03.
4. **Aviso si falta la página de la política (en F1-4).** Sin página elegida, `[sjb_cookies_politica]` no pinta nada y el mensaje por defecto acaba en «Más información en nuestra .». En F1-4: la pestaña Estado avisa de que falta la página de la política, y el mensaje nuevo se redacta para que no quede raro sin el enlace. Acordado el 2026-12-03.
5. **Snippet del interruptor (después del commit de F1-3).** El interruptor accesible solo con CSS de `banner.css` (`input[type="checkbox"][role="switch"]`, acento en `:checked`, foco visible y `prefers-reduced-motion`) pasa a SNIPPETS-IA como snippet genérico, con su propio prompt (carpeta, `README.md`, `demo.html` y línea en el índice). Después se vuelve a copiar a `banner.css` con el comentario de origen. Acordado el 2026-12-03.

## Mejoras futuras

1. Consentimiento de píxeles pegados fuera de Tag Manager (Facebook, Hotjar…).
2. Consentimiento de vídeos de YouTube, con un recuadro en su lugar hasta que se acepte.
3. Consentimiento de Google Maps.
4. Registro de consentimientos en la base de datos.
5. Carrito y caja con bloques de WooCommerce.
6. AdSense / Ad Manager con IAB TCF, si algún día se necesita.
7. Carga directa de Analytics con `G-…`, sin Tag Manager, si alguna web lo necesita.
