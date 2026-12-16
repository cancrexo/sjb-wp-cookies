# Plan: SJB WP Cookies (`sjb-wp-cookies`)

Creado: 2026-12-01 · Estado: **plugin completado con la versión 1.4.0** (2026-12-10); la 1.5.0 (insertar el texto de la política y tabla en fichas en el móvil) está hecha y en pausa desde el 2026-12-11; para cerrarla quedan la revisión de la redacción de las plantillas y las pruebas de la V15-B; queda la migración de cada web (tarea del usuario) y las mejoras futuras (ver «Estado del proyecto»)

## Estado del proyecto (actualizado 2026-12-10)

**Leyenda de las casillas:** `[x]` hecho (probado y commiteado) · `[~]` parcial · `[ ]` pendiente. En las tablas: ✅ hecho · 🟡 parcial · ⬜ pendiente.

- [x] **Fase 1:** cerrada el 2026-12-04. F1-1 a F1-5: versión 1.0.0, CHANGELOG, `gtm/base.json` probado con Analytics real, botón flotante, README y las 11 pruebas de la tabla (2026-12-04, 64b80cb). Siguiente: fase 2.
- [x] **Fase 2:** cerrada el 2026-12-09, versión 1.2.0 (ca92bb3). Hechas F2-1 a F2-6b y F2-8 a F2-10b: los 10 eventos de tienda, `gtm/tienda.json`, el generador del JSON de Tag Manager, el README y el CHANGELOG. Después de la 1.2.0: F2-12 y F2-13 hechas, y F2-7 (carrito de bloques, 45b5e74); las tres salen en la versión 1.3.0. F2-11 (pestaña «Política de cookies») descartada.
- [x] **Versión 1.3.0:** cabecera del plugin, `Plugin::VERSION`, README y CHANGELOG («Sin publicar» pasa a «[1.3.0] - 2026-12-10», con una entrada nueva para la sección del README sobre la tabla de cookies con una IA; la nota de la 1.2.0 se deja), y `Project-Id-Version` en languages/ con el .mo y el .l10n.php regenerados (117 mensajes). Con ella el plugin queda completado. (2026-12-10, commit «🏷️ Versión 1.3.0»)
- [x] **Versión 1.4.0:** (A) la barra de arriba y de abajo, centrada: título, texto y botones en columna, texto centrado con ancho máximo de 960px, botones con su ancho natural en una fila centrada; letra de 14px (título 16px), en px porque algunos temas cambian el tamaño base; en móvil, los botones siguen uno debajo de otro a todo el ancho; la ventana del centro y la de configuración no cambian; referencia de aspecto: malumaogrove.com. (B) fuera el ajuste «Color de acento»: el color sale solo de `--sjb-cookies-acento` en `banner.css` y se cambia desde el CSS del tema; se quitan el campo, el tipo de campo color, `wp-color-picker`, `Ajustes::colorAcento()` y el estilo en línea de `Frontend`; README con sección «Cambiar el color o el aspecto» y paso de migración (copiar el color al tema antes de actualizar); 115 textos en languages/. Sin funciones nuevas. Prompt entregado el 2026-12-10 09:39. Revisado 09:50: la parte B (fuera el color de acento) está bien (115 textos, `colorAcento()` eliminada, WP-CLI sin avisos con un color guardado). La parte A cambia: el usuario quiere la barra idéntica a la de la referencia (plugin GDPR Cookie Compliance de Moove, esquema oscuro; valores sacados de su `gdpr-main-nf.css`): fondo `#202020`, texto blanco de 14px en negrita, Aceptar y Rechazar en píldora azul `#0c4da2`, Configurar con contorno; en ordenador texto y botones en una fila centrada, en móvil (≤767px) uno debajo de otro y centrados, botones a 12px; tableta (768–999px) texto a 13px; título oculto a la vista; centro y configuración siguen claros; acento por defecto `#0c4da2`; variables nuevas `--sjb-cookies-barra-fondo` y `--sjb-cookies-barra-texto`. Prompt de corrección entregado el 2026-12-10 09:50 (misma sesión). Cerrada el 2026-12-10 con V14-A a V14-G (commit «🌐 Traducción al gallego»).
    - [x] **V14-A:** barra de arriba y de abajo idéntica a la de la referencia (corrección de las 09:50). Revisada y probada en wp.lan y woo.lan el 2026-12-10: el usuario da el diseño por bueno. (2026-12-10, 0e25abd)
    - [x] **V14-B:** fuera el ajuste «Color de acento». (2026-12-10, 0e25abd)
    - [x] **V14-C:** fondo de la ventana de configuración más oscuro (`::backdrop` de 0.45 a 0.7; la referencia usa 0.9). Decidido el 2026-12-10: la ventana en sí NO se rediseña (se descartó copiar la de la referencia, con pestañas); el fondo de la ventana del centro del aviso no cambia. Hecho por Claude a petición del usuario (sin Cursor). (2026-12-10, f2a8f23)
    - [x] **V14-D:** CHANGELOG: «tiene el aspecto del aviso de la referencia» pasa a «cambia de aspecto», sin nombrar una referencia que el lector no conoce. Hecho por Claude a petición del usuario. (2026-12-10, f2a8f23)
    - [x] **V14-E:** todos los textos visibles se pueden cambiar en Ajustes (decidido el 2026-12-10, opción 1): sección nueva «Textos de la ventana de configuración» en la pestaña Banner, con el título de la ventana, «Guardar» (se mueve desde «Textos del aviso»), «Aceptar todo», «Rechazar todo» y «Siempre activa»; vacío = texto por defecto traducido; con Polylang, uno por idioma. Los enlaces «Política de cookies» y «Configurar cookies» no, porque se cambian con `texto="…"` en el shortcode. Además, la pestaña Banner pasa delante de Categorías. Sin funciones nuevas. Prompt entregado el 2026-12-10 10:23. Revisión: 120 textos (5 nuevos, traducidos al inglés); no hizo falta tocar `Textos` ni `Frontend`: faltaban las claves en `Ajustes::valoresPorDefecto()`, sin las cuales el valor guardado se descartaba; WP-CLI (a), (b) y (c) correctos sin escribir en la base de datos. Probado el 2026-12-10 en wp.lan y woo.lan (orden de pestañas, sección nueva, textos propios y uno por idioma con Polylang); la vuelta a los textos por defecto no se probó en el navegador (queda cubierta por la prueba (b) de WP-CLI). (2026-12-10, e5cf928)
    - [x] **V14-G:** HTML básico en las descripciones de las categorías (decidido el 2026-12-10; orden acordado: V14-E → V14-G → V14-F gallego): los campos `desc_*` pasan de `area` a `html` y en la web se muestran con `wp_kses(…, Admin::HTML_PERMITIDO)` como el mensaje (enlaces, negrita, cursiva y saltos de línea); ayuda «Admite enlaces, negrita, cursiva y saltos de línea». Sin funciones nuevas. El texto nuevo de la ayuda se traduce al inglés en el mismo prompt; al gallego, en V14-F. Prompt entregado el 2026-12-10 10:45 (incluye que los enlaces de la descripción tomen el estilo de los enlaces del banner). Revisión: 121 textos (1 nuevo, en inglés); con Polylang no hizo falta tocar nada (las traducciones pasan por `sanearValor()` según el tipo); WP-CLI (a)–(d) correctos sin escribir en la base de datos. Probado el 2026-12-10 en wp.lan y woo.lan (negrita, cursiva, salto y enlace con estilo de acento; `<script>` eliminado; un texto por idioma con Polylang). `<p>` no se admite (la descripción ya va en un `<p>`); decidido dejarlo así, con `<br>`. (2026-12-10, fe42c4d)
    - [x] **V14-F:** traducción al gallego (`languages/sjb-wp-cookies-gl_ES`), al final, después de V14-E y V14-G, para traducir de una vez todos los textos; el usuario revisa los textos que salen en la web. Prompt entregado el 2026-12-10 10:59 (los 121 textos; glosario fijado en el prompt; la entrega trae una tabla de los textos de la web para que los revise el usuario). Revisión: 121 mensajes, mismos msgid que el .pot, 6 con marcadores y todos coinciden; en_US y .pot sin cambios; WP-CLI con gl_ES saca los textos de la web en gallego. Dudosos: Márketing/Mercadotecnia, negra/negriña, modelos, carriño, caixa/finalizar compra, listaxes, caducou/expirou. Decidido: se quedan Márketing, negra, modelos, carriño, listaxes y caducou; «a caixa» pasa a «a páxina de finalizar compra» (prompt de corrección en la misma sesión, 11:43). Probado en wp.lan con el idioma del sitio en Galego (aviso, ventana de configuración y pantalla de ajustes en gallego). Corrección revisada: «caixa» ya no aparece; .mo y .l10n.php regenerados; en_US y .pot sin cambios. (2026-12-10, commit «🌐 Traducción al gallego»)
- [x] **Cambios pendientes:** 5 de 5 hechos (2026-12-03, 7eb489c).
- [x] **Stub de GTM4WP para Intelephense** (`/home/tecnico/webproyects/wp.lan/project-stubs/gtm4wp-stubs.php`, fuera del repositorio): quita los avisos de las constantes de GTM4WP en `Admin.php` (2026-12-03, sin commit: la carpeta no es un repositorio).
- [x] **Avisos de Intelephense de WooCommerce y Polylang** (2026-12-10): (1) `intelephense.files.maxSize` se copia a `wp.lan.code-workspace`, porque con el workspace abierto el de `.vscode/settings.json` (ámbito «ventana») se ignoraba y los stubs de más de 1 MB (WooCommerce, WordPress) no se indexaban; (2) stub nuevo `project-stubs/polylang-stubs.php` (funciones `pll_*`, `PLL()`, `PLL_Base`, `PLL_Model`, `PLL_Language`), fuera del repositorio; (3) `Tienda::datosProducto()` usa `instanceof \WC_Product_Variation` en cada `if` en vez de `$esVariacion`, para que el editor sepa el tipo (mismo comportamiento). Panel de problemas sin errores. (2026-12-10, commit «🧹 Tienda: comprobar la variación con instanceof»)

**Cómo se trabaja:** Claude analiza y prepara los prompts, el agente (Cursor) los ejecuta y Claude revisa el resultado con `git diff`. El commit lo hace siempre el usuario. Reglas completas en `~/.claude/CLAUDE.md`.

**Entorno:**
- Código en `/home/tecnico/webproyects/wp.lan/httpdocs/wp-content/plugins/sjb-wp-cookies/`, con repositorio git propio (rama `main`).
- Se puede probar en cualquiera de los dos sitios de prueba: `wp.lan` o `wordpress.lan` (WordPress 7.1.5). Las pruebas de F1-2 se hicieron en **wordpress.lan** (`/var/www/vhost/wordpress.lan/httpdocs`), con el plugin activo. Para probar, el usuario sincroniza la carpeta del plugin con el comando de VS Code «🔄 SJBSYNC-WPLAN» (rsync; excluye `.git`, copia `vendor/`).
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
- **País:**
  - El país se decide en el navegador (Cloudflare, `pais.php` o zona horaria), y el resultado se guarda en `sessionStorage`.
  - Sin decisión previa, en el EEE, Reino Unido o Suiza, no se carga Tag Manager. Si Cloudflare o `pais.php` fallan, se decide por la zona horaria (Europa, UTC, `Etc/`, vacía o las zonas especiales piden consentimiento; el resto se trata como fuera).
  - En el resto, se carga con retraso.
- **Idiomas** (cambiado el 2026-12-03): español de base y, de momento, inglés; el gallego no es obligatorio. Los textos por defecto se traducen con los ficheros de idioma de WordPress. Con Polylang activo, los textos propios se escriben por idioma en los ajustes, según el idioma de la barra del administrador.
- **Estilo:** usa las fuentes del tema y no carga fuentes externas.
- **Caché:** el HTML es el mismo para todos los visitantes. Todo lo que depende del visitante se decide en el navegador.
- **Fase 1:** sin registro de consentimientos en la base de datos.
- **WooCommerce:** solo carrito y caja clásicos (shortcode), como trabaja The7.
- **Tag Manager:** el contenedor no debe tener etiquetas de Consent Mode ni de banner. Solo la etiqueta de Google (`G-…`, todas las páginas) y, en tiendas, la regla de eventos de la tienda.

- **Carga de Tag Manager:** basta con que esté aceptada analítica **o** marketing. Tag Manager no pone cookies por sí mismo, y cada etiqueta respeta su señal. Mientras marketing esté desactivado, equivale a «solo analítica».
- **Banner en todo el mundo.** Fuera de Europa, Tag Manager se carga con permiso concedido aunque no se haya contestado, pero el visitante puede rechazar.
- **Sustitución sin migración** (decidido el 2026-12-03; confirmado el 2026-12-04): este plugin sustituye a los de la tabla de arriba, pero no migra nada de ellos. Fuera de esa tabla y de una frase en el README, no se nombran en ningún sitio (ni en el código, ni en el CHANGELOG, ni en las pruebas).
- **Duración de la elección:** 12 meses por defecto, ajustable. La AEPD recomienda no pasar de 24.
- **Código JS:** inline en `wp_head` el que fija el consentimiento y carga Tag Manager, porque tiene que ir antes que nada. En un fichero aparte, con `defer`, el del banner.

## [x] Fase 1: banner, consentimiento y Tag Manager

Cada paso es un prompt para el agente, con su revisión y su commit.

### [x] F1-1: base del plugin y pantalla de ajustes
`composer.json` y autoload, el trait `Singleton`, los enums, `Plugin`, `Ajustes`, `Pais`, `pais.php` y `Admin` (pantalla de ajustes con saneado, Estado, avisos de conflicto y desinstalación). Hecho el 2026-12-02, commit `5a7611c`.

### [x] F1-1b: guardado de los ajustes por AJAX
Clase `Api` (`registrarRutas()`, `permiso()`, `guardarAjustes()`, `responder()`), ruta `POST sjb-wp-cookies/v1/ajustes` que reutiliza `Admin::sanear()`, y `admin.js` con `PeticionesSjb` (peticiones y estado de carga) y `AvisosSjb` (toasts). Las pestañas siguen siendo enlaces con recarga. Si el JavaScript falla, el formulario guarda a la antigua. Hecho el 2026-12-02, commit `128f60d`.

### [x] F1-2: consentimiento, país y carga de Tag Manager
`cabecera.js` y `Frontend::cabecera()`. Probado con los casos 1, 4 y 7 y con la cookie aceptada o rechazada escrita desde la consola. Hecho el 2026-12-02, commit `3c851b3`.

### [x] F1-3: banner
HTML, `banner.js`, `banner.css`, recarga y shortcode `[sjb_cookies_ajustes]`. Incluye la clase `Textos` con `todos()`. Extras aceptados: `Frontend::boton()` y `BannerSjb.pulsar()`. Probado en wordpress.lan, 13 de 13 pruebas. Hecho el 2026-12-03, commit `3a20731`.

### [x] F1-3b: shortcode de la política de cookies
`[sjb_cookies_politica]`: el enlace solo sale donde se pone el shortcode en el mensaje; aviso de que es obligatorio bajo el campo; y confirmación con `confirm()` al guardar un mensaje propio sin él. Probado en wordpress.lan, 7 de 7 pruebas. Hecho el 2026-12-03, commit `19254d0`.

### [x] F1-4: textos e idiomas
**Planteamiento de idiomas (decidido el 2026-12-03):** base en español con las traducciones normales de WordPress (`.pot`, `.po`, `.mo`). Polylang es opcional. Sin Polylang, un texto por campo. Con Polylang, los textos se editan por idioma en los propios ajustes, según el idioma elegido en la barra superior del administrador; con «Todos los idiomas» los campos de texto salen desactivados. El idioma principal usa las claves planas de la opción y los demás, `traducciones[idioma][clave]`. Si un campo de un idioma está vacío, sale el texto por defecto en ese idioma. Gallego no obligatorio: de momento español e inglés.
- [x] **F1-4a:** cambios pendientes 1 a 4 (categorías fijas, mensaje nuevo, texto en gris, aviso en Estado). Probado en wordpress.lan. Su parte de Polylang con `registrarCadenas()` y `pll__()` se sustituyó en F1-4a-2. (2026-12-03, 7eb489c) (commit común con F1-4a-2).
- [x] **F1-4a-2:** Polylang opcional con textos por idioma: `Textos::idioma()`, `traducciones` en la opción, campos de texto desactivados con «Todos los idiomas», idioma enviado en el guardado, selector de la página de la política con el idioma principal y Estado con la página de cada idioma. Probado en wordpress.lan con Polylang (todos los idiomas, español, inglés, web, página de la política) y sin Polylang. (2026-12-03, 7eb489c).
- [x] **F1-4c:** interruptor «Borrar los datos al desinstalar» en la pestaña General (se hace antes de F1-4b). Sin funciones nuevas. Hecho, revisado y probado (pantalla; desinstalación con el interruptor apagado y encendido). (2026-12-03, 862f0d1)
    - [x] Clave `borrar_al_desinstalar` en `Ajustes::valoresPorDefecto()`, apagada por defecto, y un campo de tipo `interruptor` en `campos()` de la pestaña General. Texto de ayuda: al activarlo se borran los ajustes y los textos de todos los idiomas; las cookies de los visitantes caducan solas y no se pueden borrar.
    - [x] `Plugin::desinstalar()`: hoy borra siempre la opción `sjb_wp_cookies`. Pasa a leerla con `get_option()` y a borrarla solo si el interruptor está activo.
    - [x] Prueba, a cargo del usuario (toca la base de datos): desinstalar con el interruptor apagado (la opción se queda) y encendido (se borra).
- [x] **F1-4b:** `.pot` y traducción al inglés (`sjb-wp-cookies.pot`, `-en_US.po`, `.mo` y `.l10n.php`), sin gallego. Hecho, revisado y probado el 2026-12-03 (web en inglés y en español, textos propios y texto en gris según la barra; y administrador en inglés): (2026-12-03, 08d0b12) Al cambiar el `.po`, regenerar `.mo` y `.l10n.php` a la vez.

### [x] F1-5: cierre de la fase 1
Se hace en cuatro prompts: **F1-5a** (versión 1.0.0, `CHANGELOG.md` y pulido de cuatro textos, con los ficheros de idioma regenerados), **F1-5b** (`gtm/base.json`, que el usuario prueba en un contenedor de pruebas), **F1-5d** (botón flotante, que va antes del README para que este lo explique) y **F1-5c** (`README.md`, que describe el procedimiento ya probado, y las pruebas de la fase 1 que falten).
- [x] **F1-5d: botón flotante para cambiar la elección** (acordado el 2026-12-03). Hecho, revisado y probado el 2026-12-03 (aparece solo tras elegir, abre la configuración con ratón y teclado, Esc la cierra, tres posiciones, activo con «Todos los idiomas» y desactivable). (2026-12-03, aeb7aac) Hoy solo hay un enlace para volver a abrir la configuración, y hay que ponerlo a mano en cada web. El botón es opcional:
    - [x] Pestaña Banner: interruptor «Mostrar un botón flotante para cambiar la elección», apagado por defecto (clave `boton_flotante`; **encendido por defecto desde el 2026-12-04**, a petición del usuario, solo para instalaciones nuevas), y un desplegable con la posición abajo: izquierda, centro o derecha (clave `posicion_boton`, izquierda por defecto, porque el botón de WhatsApp o del chat suele ir a la derecha).
    - [x] Botón redondo y pequeño, con un icono de cookie y el color de acento, fijo abajo, en la posición elegida. Solo sale cuando el visitante ya ha elegido. Al pulsarlo se abre la misma configuración que con el enlace.
    - [x] Accesible: es un `<button>` con el texto «Configurar cookies» para los lectores de pantalla (el mismo texto que el enlace), se usa con el teclado y no se imprime.
    - [x] Funciones nuevas: `Frontend::botonFlotante()` y el enum `PosicionBoton` (izquierda, centro, derecha) con `etiqueta()`, copia del de `Posicion` (confirmado el 2026-12-03). Sin globo de ayuda: el snippet `sjb-tooltip-css-only` centra el globo sobre el botón y en las esquinas se saldría de la pantalla. **Cambio del 2026-12-04:** el usuario pide que al pasar el ratón se vea «Configurar cookies»; se añade el atributo `title` con el mismo texto que `aria-label` (descartado mejorar el snippet). Hecho y probado el 2026-12-04, junto con el botón encendido por defecto y el README (desactivar sin borrar). (2026-12-04, 01e1e37)
    - [x] Textos nuevos del administrador en el `.pot` y en inglés, y una línea en el `CHANGELOG.md` de la 1.0.0.
- [x] Subir la versión a 1.0.0 (`Plugin::VERSION` y la cabecera del plugin). (2026-12-03, 014e737)
- [x] `README.md` para quien instala y configura el plugin en una web: escrito y revisado el 2026-12-04 (F1-5c); con dos correcciones hechas (fuera la frase de GTM4WP 2.0.x sin comprobar; la prueba de país se repite cerrando las ventanas de incógnito). (2026-12-04, 64b80cb)
    - [x] Instalación: requisitos (WordPress, PHP 8.3), subida por sftp con `vendor/` incluido, activación y GTM4WP con el contenedor en Off en las tiendas.
    - [x] Configuración del plugin: cada pestaña de Ajustes → SJB WP Cookies, los shortcodes `[sjb_cookies_politica]` y `[sjb_cookies_ajustes]`, el enlace `#sjb-cookies-ajustes` en un menú, el botón flotante y los filtros `sjb_wp_cookies_fuente` y `sjb_wp_cookies_regiones`.
    - [x] Configuración de Google Tag Manager: crear o revisar el contenedor, la etiqueta de Google (`G-…`) en todas las páginas, quitar las etiquetas de Consent Mode y de banner, y publicar.
    - [x] Configuración de Google Analytics 4: la propiedad, el ID `G-…` que va en Tag Manager y cómo comprobarlo en Tiempo real.
    - [x] Cómo comprobar que funciona: Tag Assistant (vista de consentimiento) y, sin herramientas, esta línea en la consola del navegador (probada el 2026-12-03; la pestaña Network no siempre muestra las peticiones): `[typeof google_tag_manager, Object.keys(window.google_tag_manager||{}).some(k=>k.startsWith('G-'))]`. `['object', true]` = Tag Manager y Analytics cargados; `['object', false]` = el contenedor publicado no tiene la etiqueta de Google (falta publicar); `['undefined', false]` = no se carga nada. Recordar que hay que **publicar** el contenedor: la Vista previa funciona sin publicar y engaña.
- [x] `gtm/base.json`: hecho y revisado el 2026-12-03 (F1-5b, 14:00): importación con «Sobrescribir» correcta en un contenedor de pruebas; probado con Vista previa en wordpress.lan: sin elegir no se carga Tag Manager, al aceptar se dispara la etiqueta de Google con `analytics_storage` concedido y las señales de anuncios y personalización denegadas, y al rechazar no se carga. Con una propiedad real de Analytics y el contenedor publicado, al aceptar la visita sale en Tiempo real (prueba D, 2026-12-03). Repetido por consola con el contenedor ya publicado (aceptar, cambiar de opinión, rechazar, configurar y campaña): correcto. Ojo: la Vista previa usa lo que está en edición; una web real solo ve lo publicado (el contenedor de pruebas estaba publicado vacío y la etiqueta de Google no se cargaba). (2026-12-03, efcb0b7) contenedor de Tag Manager para importar en una web sin WooCommerce (acordado el 2026-12-03). Lleva la variable «ID Analytics» (el `G-…` de la propiedad) y la etiqueta de Google en todas las páginas, con la comprobación de consentimiento de analítica. **Se importa con «Sobrescribir»:** el espacio de trabajo queda exactamente como el fichero, sin etiquetas duplicadas ni borrado a mano (el usuario recrea los contenedores desde cero). En cada web: importar con Sobrescribir, poner el `G-…` en la variable y publicar. El README explica cómo importarlo (Administrador → Importar contenedor → Sobrescribir; con «Combinar» habría que borrar antes la etiqueta de Google antigua) y cómo comprobarlo. Más adelante `tienda.json` (fase 2) lo ampliará con los eventos de WooCommerce. Se escribe a mano y el usuario lo importa en un contenedor de pruebas; si falla, se corrige con el error que dé. Respaldo: montar la etiqueta a mano en un contenedor de pruebas, exportarlo y limpiar los IDs propios (acordado el 2026-12-03).
- [x] Opcional: pulir cuatro textos del original y regenerar `.pot`, `.po`, `.mo` y `.l10n.php`: «Sin un ID GTM- no se carga Tag Manager» (guion final), «Súbelo…» (decir que es el número de versión), «el texto en gris» (decir que es el de ejemplo) y «la AEPD» (desarrollar el nombre). Hecho y revisado el 2026-12-03 (13:50) con los ficheros de idioma regenerados y probado. (2026-12-03, 014e737)
- [x] `CHANGELOG.md`, empezando por la 1.0.0, la primera versión funcional. Después, una entrada por versión. (2026-12-03, 014e737)
- [x] Pruebas de la fase 1 que falten: las 11 de la tabla, hechas (2026-12-04, 64b80cb).
- [x] **F1-5e: sin referencias a los plugins sustituidos** (2026-12-04): fuera el aviso de Estado de GDPR Cookie Compliance y sjb-rgpd-gtm (código y traducciones), el comentario de `cabecera.js`, la línea del CHANGELOG y las menciones del README salvo una frase en Instalación; la prueba de la cookie antigua, quitada. Revisado y probado. (2026-12-04, ddc730b)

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
- **zona restringida** (también si no hay zona horaria): todo `denied`;
- **resto:** `granted` en las categorías activas.

### Comportamiento en cada página

1. Se lee la cookie `sjb_wp_cookies`.
2. **Si hay decisión:**
   - Se fija el `consent default` según la cookie.
   - Si están aceptadas analítica o marketing, Tag Manager se carga con retraso.
   - No se muestra el banner.
3. **Si no hay decisión:**
   - Se averigua el país.
   - Se fija el `consent default`.
   - Fuera de la zona restringida, se carga Tag Manager con retraso.
   - Se muestra el banner.
4. **Al aceptar, rechazar o guardar:** se escribe la cookie y se recarga la página.
5. **Retraso:** `idle` por defecto (tras `load`, con `requestIdleCallback` y 2 s como máximo), o `interaccion`, según los ajustes.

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
  - cualquier enlace a `#sjb-cookies-ajustes`, por ejemplo en un menú;
  - y un botón flotante opcional abajo (izquierda, centro o derecha), que solo sale cuando el visitante ya ha elegido (F1-5d).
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
| Color de acento | selector de color de WordPress | vacío (el CSS usa `#2271b1`) |
| Posición | **arriba**: barra en la parte superior de la pantalla, la página sigue visible · **centro**: ventana en el centro de la pantalla, con un fondo semitransparente detrás · **abajo**: barra al pie de la pantalla, la página sigue visible | abajo |

Reglas de los textos:
- **Campo vacío:** se usa el texto por defecto, traducido con los ficheros de idioma (español e inglés; gallego no obligatorio).
- **Campo rellenado:** se usa ese texto. Con Polylang, cada idioma tiene su propio texto en los ajustes del plugin (no se usa **Idiomas → Traducciones de cadenas**); ver F1-4.

**Estado** (solo lectura)

- **Contenedor:** el que se está usando, o un aviso si no hay ninguno válido.
- **Fuente de país en esta petición:** Cloudflare, servidor o zona horaria.
- **Plugins en conflicto:**
  - GTM4WP con el contenedor activado o con su Consent Mode activo;
  - Site Kit insertando etiquetas.

  Estos avisos salen también como aviso de administración en todo el escritorio, solo para quien tenga `manage_options`.
- **Recordatorio de Tag Manager:** el contenedor no debe tener etiquetas de Consent Mode ni de banner.

### Filtros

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
        Textos.php              Singleton. Textos por defecto, idioma activo (Polylang opcional) y textos finales del banner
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
        sjb-wp-cookies-en_US.po / .mo
    gtm/
        base.json               Contenedor de Tag Manager para importar en webs sin tienda (F1-5)
        tienda.json             Lo mismo con los eventos de WooCommerce (fase 2)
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
- `retardo(): Retardo`, `mesesDuracion(): int`, `versionPolitica(): int`, `paginaPolitica(): int`, `posicion(): Posicion` (`colorAcento()` se quitó en la 1.4.0).
- `texto( string $clave ): string`: el texto guardado en los ajustes, o una cadena vacía (la regla de «vacío = por defecto» la aplica `Textos`).
- `static valoresPorDefecto(): array`.

**`Pais`** (sin estado, métodos estáticos; no depende de WordPress, para que la use `pais.php`)
- Constantes: `REGIONES_RESTRINGIDAS`, `VARIABLES_SERVIDOR`.
- `static fuente(): FuentePais`: la fuente de país de la petición. El filtro `sjb_wp_cookies_fuente` se aplica solo si existe `apply_filters()`.
- `static codigoServidor(): string`: el código de las variables del servidor, o una cadena vacía.
- `static regiones(): array`, con el filtro `sjb_wp_cookies_regiones` en las mismas condiciones.
- `static responder(): never`: envía las cabeceras sin caché y el JSON `{"pais":"XX"}`, y termina.

**`Textos`** (singleton)
- `todos(): array`: los textos finales del idioma de la página: los guardados para ese idioma o, si están vacíos, los de por defecto.
- `idioma()`, `idiomaPrincipal()`, `porDefecto()`: idioma actual y principal de Polylang, y textos por defecto (F1-4a-2). `registrarCadenas()` ya no existe.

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
- `cabecera.js`: clase `ConsentimientoSjb`, con `leerCookie`, `resolverPais` (con sus auxiliares), `emitirConsentimiento`, `cargarGtm`, `programarCarga` e `iniciar`. Además, `escribirCookie( categorias )`, que escribe la cookie sin recargar: la usa `banner.js`. La instancia queda en `window.sjbWpCookies.consentimiento`, con la decisión leída en `decision` (`null` si no hay).
- `banner.js`: clase `BannerSjb`, con `mostrar`, `abrirConfiguracion`, `cerrarConfiguracion` y `guardar( eleccion )`, que escribe la cookie y recarga.

### [x] Pruebas de la fase 1 (manuales, en el navegador)

Antes de cada caso, cerrar todas las ventanas de incógnito y abrir una nueva: así se borran la cookie `sjb_wp_cookies` y el país recordado (`sjb_wp_cookies_pais`).

| # | Caso | Esperado | Estado |
|---|---|---|---|
| 1 | `Europe/Madrid`, sin cookie | Banner. No se pide `gtm.js`. | ✅ F1-2 y F1-3 |
| 2 | Caso 1, pulsando **Aceptar** | Recarga. Se pide `gtm.js` tras `load`. `analytics_storage: granted`. | ✅ F1-3 |
| 3 | Caso 1, pulsando **Rechazar** | Recarga. Sin banner. No se pide `gtm.js`. | ✅ F1-3 |
| 4 | `America/New_York`, sin cookie | Banner. Se pide `gtm.js` tras `load`. | ✅ 2026-12-04 (Sensors «San Francisco»: banner y `['object', true]` en la consola) |
| 5 | Caso 4, pulsando **Rechazar** | Recarga. No se pide `gtm.js`. | ✅ 2026-12-04 (`['undefined', false]` tras rechazar) |
| 6 | Subir la versión de la política | Vuelve a salir el banner. | ✅ 2026-12-04 (tras aceptar, subir a 2 vuelve a mostrar el banner; restaurada a 1) |
| 7 | Enlace `#sjb-cookies-ajustes` | Abre la configuración. | ✅ F1-3 (al cargar con el hash y con el shortcode) |
| 8 | Visita desde un enlace con `?utm_source=prueba` y aceptar | Tras la recarga, la dirección conserva `?utm_source=prueba` y el envío a Analytics (`collect`, parámetro `dl`) la lleva. | ✅ 2026-12-03, con una propiedad real de Analytics |
| 9 | Web con Polylang en español e inglés | Textos y página de la política por idioma; «Todos los idiomas» desactiva los campos de texto. | ✅ F1-4a-2 |
| 10 | Con caché de página activa | Mismo HTML para todos. La decisión, correcta en cada navegador. | ✅ 2026-12-04: el servidor devuelve exactamente el mismo HTML sin cookie, con cookie de aceptar y con cookie de rechazar (comparado con curl en wordpress.lan, sin plugin de caché); la decisión la toma el navegador (probado en las pruebas de consola) |
| 11 | Botón flotante activado | Sin elegir, no sale. Tras elegir, sale abajo en la posición elegida y abre la configuración. | ✅ F1-5d (2026-12-03) |

### [ ] Migración de cada web

Pasos para cada web (se copian como lista propia cuando se migre cada una):

- [ ] Desactivar (sin borrar, por si hay que volver atrás) el plugin de cookies anterior y, en una web sin tienda, GTM4WP si lo usa. Quitar el código de Tag Manager si está pegado a mano (opciones del tema, plugin de código de cabecera o `header.php`). En una tienda, **desinstalar** GTM4WP antes de activar este plugin: los eventos de tienda los envía ahora este plugin y GTM4WP los duplicaría.
- [ ] Activar `sjb-wp-cookies`, poner el `GTM-…` y la página de la política.
- [ ] Web sin tienda: en Tag Manager, importar `gtm/base.json` con «Sobrescribir», poner el `G-…` en la variable «ID Analytics» y publicar. Eso deja el contenedor sin etiquetas de Consent Mode ni de banner.
- [ ] Tienda: exportar una copia de seguridad del contenedor actual; descargar el JSON de tienda desde Estado (o usar `gtm/tienda.json`) e importarlo con «Sobrescribir» (borra lo que no esté en el fichero: Google Ads, Meta…, que habría que recrear); poner el `G-…` en «ID Analytics» si no se puso al descargar; publicar. **No** importar `gtm/base.json` en una tienda (no trae los eventos de venta).
- [ ] Pasar las pruebas de eventos de tienda (Vista previa de Tag Manager y DebugView), incluida una compra de prueba.
- [ ] Pasar las pruebas 1 a 5.

## [x] Versión 1.1.0: consentimiento en todo el mundo (antes de la fase 2)

Acordado el 2026-12-04, tras una revisión externa. Los negocios de las webs están en España: la LSSI y el RGPD obligan a pedir permiso a cualquier visitante, esté donde esté. Además, la detección por zona horaria falla con VPN o con el reloj mal puesto. **Tag Manager no se carga nunca hasta que el visitante acepta.**

- [x] **Ronda 1 = V11-1; ronda 2 = V11-2, V11-3 y V11-4** (decidido el 2026-12-04: se prueba solo lo que cambia el comportamiento legal antes de añadir el resto; los ficheros de idioma se regeneran una sola vez, en la ronda 2).
- [x] **V11-1** (ronda 1): hecho, revisado y probado el 2026-12-04 (sin elegir, aceptar, rechazar y San Francisco: banner y nada cargado; pestaña Estado). (2026-12-04, da23940) Quitar la detección del país: `Pais`, `FuentePais`, `pais.php`, los filtros `sjb_wp_cookies_fuente` y `sjb_wp_cookies_regiones`, la fila «Fuente de país» de Estado y, en `cabecera.js`, todo lo que averigua el país y la memoria de sesión. Sin elección: todo `denied` y Tag Manager sin cargar.
- [x] **V11-2** (ronda 2, hecho, revisado y probado el 2026-12-04). (2026-12-04, cba93ad). La primera prueba dio `_ga_<ID>` aún presente tras rechazar: Analytics la reescribía al cerrar la página. Corregido avisando a Google del rechazo con `gtag('consent','update')` antes de borrar, y borrando también en cada carga: al guardar una elección sin analítica, borrar las cookies de Google Analytics (`_ga`, `_ga_*`, `_gid`, `_gat*`); sin marketing, las de anuncios (`_gcl_*`). Función nueva: `BannerSjb.borrarCookiesGoogle()` en `banner.js`. El navegador trata igual `.ejemplo.es` y `ejemplo.es`: se borra con y sin `domain`, y con cada sufijo del nombre del servidor (`www.ejemplo.es`, `ejemplo.es`, `es`). En la ronda 2 también: avisar en el CHANGELOG y el README de que, al actualizar desde la 1.0.0, hay que borrar `pais.php` a mano.
- [x] **V11-3** (ronda 2, hecho, revisado y probado el 2026-12-04). (2026-12-04, cba93ad): la descripción por defecto de la analítica nombra Google Analytics: «Google Analytics mide las visitas para saber cómo se usa el sitio.».
- [x] **V11-4** (ronda 2, hecho, revisado y probado el 2026-12-04; versión 1.1.0, CHANGELOG, README e idiomas). (2026-12-04, cba93ad): versión 1.1.0, CHANGELOG, README (fuera «Detección del país», las pruebas con Sensors y la frase de «fuera de la zona»), ficheros de idioma y autoload de Composer regenerados.
- [x] Pruebas (hechas el 2026-12-04, cba93ad): sin elegir, aceptar, rechazar y cambiar de opinión (las cookies `_ga` desaparecen). Las pruebas 4 y 5 de la fase 1 (fuera de Europa) dejan de existir: ahora se pide permiso a todos.

## [x] Fase 2: eventos de WooCommerce para Analytics 4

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
- **Fichero `gtm/tienda.json`** (se importa con «Sobrescribir», como `base.json`; acordado el 2026-12-03): el contenedor completo, con lo de `base.json` (variable «ID Analytics» y etiqueta de Google en todas las páginas) más la variable integrada Event, el activador «Eventos tienda» y la etiqueta «GA4 - Eventos tienda».
- **Al terminar:** se desactiva GTM4WP en las tiendas.
- **Decidido el 2026-12-03:** `tienda.json` se hace en la fase 2, no antes. Hasta entonces, las tiendas no se migran o se migran sin tocar su contenedor (nunca importar `base.json` con «Sobrescribir» en una tienda: borraría las etiquetas de los eventos de venta).

### Diseño detallado de la fase 2 (acordado paso a paso el 2026-12-04)

**Entorno de pruebas:** woo.lan (WooCommerce 11.3.1, tema The7 con plantilla hija, Polylang, HPOS, moneda EUR). Carrito de **bloques**; caja y mi cuenta con **shortcode**. 25 productos, 12 variables. AJAX al añadir al carrito activado y sin redirección. Pasarelas: transferencia (`bacs`) y TPV de pruebas. GTM4WP no está activo en woo.lan, así que no hay eventos duplicados al probar. The7 usa los hooks estándar de WooCommerce en la tienda y las categorías (`woocommerce_after_shop_loop_item`, `woocommerce_thankyou`, `woocommerce_before_checkout_form`, `woocommerce_before_cart`) y el evento de jQuery `added_to_cart`. **Excepción (descubierta en la prueba de F2-2a):** sus plantillas de productos relacionados, «También te recomendamos» (up-sells) y ventas cruzadas (`related.php`, `up-sells.php`, `cross-sells.php`) tienen su propio bucle y no llaman a `woocommerce_after_shop_loop_item`. Las webs reales (adegaeidos.com, blueoon.com) usan el mismo tema, con el mismo HTML en esas plantillas.

**Alcance:** de momento las tiendas son con temas propios, es decir, con The7. Si WooCommerce está activo y el tema no es The7, el administrador avisa (F2-9). Sin ID de contenedor el plugin no imprime banner ni scripts, pero la clase `Tienda` escribe igualmente los eventos en el `dataLayer` (por eso las pruebas de eventos no necesitan ID; la prueba de «sin consentimiento» sí, porque necesita el banner).

**Decisiones de diseño:**
- **Sin interruptor de tienda** (decidido el 2026-12-04): GTM4WP se desinstala **antes** de instalar este plugin en cada tienda, así que los eventos van siempre activos cuando WooCommerce está activo.
- **Formato:** el de GTM4WP (GA4): antes de cada evento se envía `{ ecommerce: null }`; después `event` y `ecommerce: { currency, value, items[] }`. Cada producto: `item_id` (ID del producto; en variaciones, el de la variación), `item_name`, `item_variant`, `item_category…item_category5`, `price` (el que ve el cliente), `quantity`, `index` y `item_list_name`. En `purchase`, también `transaction_id`, `tax`, `shipping` y `coupon`.
- **Datos siempre en el `dataLayer`**, aunque Tag Manager no esté cargado: sin aceptación no se envía nada a Google. Al aceptar, la página se recarga y Tag Manager procesa los eventos de esa página.
- **`purchase`:** una sola vez por pedido, con una marca en los datos del pedido (compatible con HPOS). No se envía en pedidos fallidos o cancelados.
- **Sin cambios de comportamiento** en lo que no es tienda: si WooCommerce no está activo, el módulo no se carga. Arranque en `plugins_loaded` (este plugin carga antes que WooCommerce).
- **Nombre de las listas (`item_list_name`):** sin textos traducibles. Relacionados, up-sells y ventas cruzadas salen como `related`, `up-sells` y `cross-sells` (los nombres de WooCommerce); el listado principal, con el título de la tienda o de la categoría (`woocommerce_page_title()`). Un `view_item_list` por cada lista de la página.
- **Índice (`index`):** el del bucle de WooCommerce más `posts_per_page × (página − 1)`, como GTM4WP. En las tres plantillas de The7, la posición en el array.
- **`select_item` por la dirección del enlace (decidido el 2026-12-04, opción 2):** no depende del HTML del tema ni de atributos de otros plugins. PHP apunta la dirección de cada producto de un listado (y su lista e índice) y la pasa al JavaScript con `wp_add_inline_script`; al hacer clic, el JavaScript busca el `<a>` más cercano y, si su dirección está en el mapa, escribe `select_item`. Sin `preventDefault` y sin esperar a Tag Manager (GTM4WP sí lo hace: mete datos en el HTML con filtros, busca el contenedor con selectores fijos, frena la navegación y redirige a mano). Limitación: si el mismo producto sale en dos listas de la misma página, se asigna a la primera.
- **`add_to_cart` (F2-3a, decidido el 2026-12-04):** lo decide el servidor, con el hook `woocommerce_add_to_cart` (prioridad 20), así que solo sale si WooCommerce añade de verdad. Datos: producto o variación, cantidad añadida (no la total del carrito), `item_variant` desde `$variation` si no está vacío, `value` = precio × cantidad. Entrega: si la petición es AJAX (`wp_doing_ajax()`), el evento va en la respuesta, dentro de los fragmentos (`woocommerce_add_to_cart_fragments`, con una clave que sea un selector CSS válido, porque WooCommerce hace `$(clave)` con cada una), y `tienda.js` lo recoge con el evento de jQuery `added_to_cart`. Si no es AJAX ni REST, se guarda en la sesión de WooCommerce y lo escribe el pie de la misma página o de la siguiente (cubre «Redirigir al carrito tras añadir»), borrándolo. Las peticiones REST (Store API, bloques) se ignoran: son de la Parte B. `tienda.js` pasa a cargarse en todas las páginas de la tienda (antes solo con listados), porque el mini-carrito está en todas.
- **`remove_from_cart` (F2-3b, decidido el 2026-12-04):** lo decide el navegador. El carrito clásico y el mini-carrito de The7 quitan por AJAX o por un enlace con redirección, sin página donde escribir el evento. Un filtro en `woocommerce_cart_item_remove_link` (lo usan el carrito, el mini-carrito de WooCommerce, los dos de The7 y el módulo de Elementor) añade los datos del producto al enlace; el clic los lee.
- **`view_cart` y `begin_checkout` (F2-4a, decidido el 2026-12-07):** se escriben en el pie, con el carrito ya cargado en el servidor: no dependen del HTML del tema. `view_cart` con `is_cart()` y `begin_checkout` con `is_checkout()` salvo en `order-received` y `order-pay`. Solo con el carrito con productos, y en cada carga de la página. Formato: `currency`, `value`, `coupon` (solo si hay cupones aplicados, separados por comas) e `items`. `value` = suma de precio × cantidad de cada línea, como lo ve el cliente (lo que recomienda la documentación de Analytics), sin envío ni impuestos. Las tiendas reales (adegaeidos.com y blueoon.com) tienen el carrito clásico; woo.lan lo tiene de bloques, y el pie debería escribir `view_cart` también ahí (se confirma al probar). Se extrae `itemCarrito()` de `eventoCarrito()` para que `add_to_cart`, `remove_from_cart` y el carrito completo armen los productos con el mismo código.
- **`add_shipping_info` y `add_payment_info` (F2-4b, decidido el 2026-12-07):** como GTM4WP, una sola vez por carga de la página: al cambiar el método de envío o de pago, o, si no se ha cambiado, al pulsar «Realizar pedido» (evento de jQuery `checkout_place_order`). `shipping_tier` y `payment_type` salen del input marcado. Los productos y el valor los da PHP en la página de finalizar compra (F2-4a): `emitirCarrito()` los pasa al script como `window.sjbTiendaCarrito` con `pasarAlScript()`, que también usa `emitirListado()`. Detalles copiados de GTM4WP: escucha del evento `change` nativo en el documento (los campos se repintan por AJAX); `checkout_place_order` de jQuery enganchado directamente en `form.checkout` (no se propaga) y su manejador nunca devuelve `false` (bloquearía el pedido); no se escribe mientras la página carga; si no hay campo de envío (o de pago) no se escribe ese evento; valor = el del botón marcado, o el del primero si no hay ninguno marcado (envío único oculto).
- **`purchase` (F2-5, decidido el 2026-12-07):** se escribe al mostrarse la página de pedido recibido (hook `woocommerce_thankyou`, que The7 mantiene), una sola vez por pedido con una marca en los metadatos del pedido (`_sjb_wp_cookies_purchase`, guardada con `save_meta_data()`; compatible con HPOS). No sale en pedidos `failed` ni `cancelled`; los de transferencia (en espera) sí. Formato: `currency` (la del pedido), `transaction_id` (el número del pedido, `get_order_number()`), `value` = **total del pedido** (productos, envío e impuestos; opción 1, como GTM4WP; opción descartada: solo los productos), `tax` = IVA total del pedido, `shipping` = envío más su IVA (lo que paga el cliente), `coupon` (códigos usados, solo si hay) e `items`. Cada producto: el precio unitario vendido (`get_item_subtotal`, con IVA si `woocommerce_tax_display_shop` es `incl`, como el resto de eventos), la cantidad y los mismos datos de `datosProducto()`; si el producto ya no existe, solo `item_id`, `item_name`, `price` y `quantity`. Woo.lan tiene los precios con IVA incluido; el pedido 438 (192,72 € con 33,45 € de IVA y 12 € de envío) sirve de ensayo. Limitaciones: la marca se guarda aunque el visitante no haya aceptado la analítica (si acepta en esa misma página, la recarga ya no repite el evento); en variaciones con atributo «cualquiera», `item_variant` puede salir vacío (el pedido guarda la elección como metadatos de línea, no en el producto).
- **Por comprobar en F2-6 (descubierto el 2026-12-07 al probar F2-3b):** el mini-carrito de The7 quita con un enlace normal (sin la clase `remove_from_cart_button`), que recarga la página en cuanto se pulsa. Igual pasa con `select_item` (enlace a la ficha). El evento se escribe en el `dataLayer` antes de salir, pero hay que comprobar con una propiedad real de Analytics que Google lo recibe antes de que se descargue la página. Si no llega, se estudia frenar un instante la navegación (como hace GTM4WP).
- **Sin cubrir en F2-3:** cambios de cantidad en el carrito y «Deshacer» tras quitar.
- **Lo que no se cubre de entrada:** carrito de bloques (F2-7), bloques de productos de Gutenberg, widgets de producto, vista rápida y productos agrupados (no pasan por los hooks usados), marca del producto, reembolsos y la selección de variante en la ficha (`found_variation`).
- **Pruebas en página real:** el plugin se copia a woo.lan y se sincroniza a mano (el agente no copia nada al servidor); los eventos se comprueban con una línea en la consola.

**Piezas (confirmadas tarea a tarea):**
- `src/Tienda.php`, clase singleton. Hecho en F2-1 y F2-2a: `inicializar()`, `datosProducto()`, `imprimir()`, `acumularItemListado()`, `acumularDesdePlantilla()`, `emitirListado()`, `emitirProducto()` y los privados `nombreLista()`, `categorias()` y `guardarItemListado()`. F2-3a añade `registrarAnadido()`, `anadirEventosAFragmentos()`, `emitirPendientes()` y `encolarScript()`; F2-3b, `anadirDatosAlEnlaceQuitar()` y `eventoCarrito()`; F2-4a, `emitirCarrito()`, `eventoDelCarrito()` e `itemCarrito()`. Quedan los de carrito, caja y compra (se confirman en cada tarea).
- `assets/js/tienda.js`, clase `EventosTiendaSjb`. Para F2-2b: `constructor()`, `alHacerClic()`, `normalizarUrl()`, `buscarItem()` y `enviar()`. Para F2-3a se añaden `alAnadirPorAjax()` y `empujar()` (la parte de `enviar()` que escribe en el `dataLayer`); en F2-3b, `alQuitarDelCarrito()`. Después, los pasos de la caja.
- `gtm/tienda.json`: lo de `base.json` más la variable «Event», el activador «Eventos tienda» y la etiqueta «GA4 - Eventos tienda».

**Parte A (primero):**
- [x] **F2-1:** clase `Tienda` con la base: carga solo si WooCommerce está activo, formateador de productos e `imprimir()`. (2026-12-04, fb55994)
- [x] **F2-2a:** `view_item_list` y `view_item` (solo PHP, en `Tienda`). Hecho y revisado el 2026-12-04. Probado en woo.lan (ficha, relacionados, «También te recomendamos», tienda, categoría y sin consentimiento): correcto. La página 2 solo está verificada por simulación con WP-CLI (woo.lan no tiene paginación). The7 pinta relacionados, up-sells y cross-sells sin el hook del bucle: se recogen con `woocommerce_before_template_part`. No cubre los bloques de productos de Gutenberg. (2026-12-04, fb55994)
- [x] **F2-2b:** `select_item` (clic en un producto) con `assets/js/tienda.js`, por la dirección del enlace (ver decisiones). Prompt entregado el 2026-12-04 14:22. Hecho y revisado el 2026-12-04 (JavaScript probado con node y HTML con WP-CLI); probado con clics reales en woo.lan (sin errores en consola). (2026-12-04, fd7c42c)
- [x] **F2-3a:** `add_to_cart` (AJAX y sin AJAX), decidido en el servidor (ver decisiones). Dividida de F2-3 el 2026-12-04. Prompt entregado el 2026-12-04 17:55. Hecho y revisado (JavaScript probado con node; PHP con WP-CLI sin escribir en la base de datos; sesión de un invitado comprobada leyendo el código de WooCommerce). Probado en woo.lan el 2026-12-04 (AJAX en el listado, ficha simple con cantidad 2, variable, redirección al carrito con un invitado y borrado de la sesión; sin errores en consola). (2026-12-07, fc9b0de)
- [x] **F2-3b:** `remove_from_cart`, decidido en el navegador (ver decisiones). Prompt entregado el 2026-12-07 10:36. Hecho y revisado el 2026-12-07 (JavaScript con node; PHP con WP-CLI sin escribir en la base de datos; añade el método privado `eventoCarrito()`, compartido con `registrarAnadido()`). Probado en woo.lan el 2026-12-07 con el mini-carrito de la cabecera (auriculares ×2 y camiseta variable correctos; el aceite, simple como los auriculares, no se capturó por la recarga; sin errores propios en consola). La página del carrito de woo.lan es de bloques: se hace en F2-7. (2026-12-07, 35a9f86)
- [x] **F2-4a:** `view_cart` (página del carrito) y `begin_checkout` (página de la caja), solo PHP, con los productos del carrito (ver decisiones). Dividida de F2-4 el 2026-12-07. Prompt entregado el 2026-12-07 12:46; Hecho y revisado el 2026-12-07 (PHP con WP-CLI, páginas simuladas y base de datos sin cambios; sin funciones fuera de las tres previstas). Probado en woo.lan el 2026-12-07: `view_cart` en el carrito de bloques, repetido al recargar, `begin_checkout` en la página de finalizar compra y `coupon`; sin errores en consola. (2026-12-07, ce16f26)
- [x] **F2-4b:** `add_shipping_info` y `add_payment_info` en la página de finalizar compra clásica, con JavaScript (ver decisiones). Necesita los datos del carrito de F2-4a. Prompt entregado el 2026-12-07 13:22; Hecho y revisado el 2026-12-07 (JavaScript con node, PHP con WP-CLI sin escribir en la base de datos; solo las 4 funciones previstas). Probado en woo.lan el 2026-12-07 (cambio de envío y de pago sin repetirse, y al pulsar «Realizar pedido» con un pedido real, el 438, que no se bloquea; la página de pedido recibido no escribe `begin_checkout`; sin errores en consola). (2026-12-07, 5e1751e)
- [x] **F2-5:** `purchase` en la página de pedido recibido, solo PHP (ver decisiones). Prompt entregado el 2026-12-07 14:11; Hecho y revisado el 2026-12-07 (PHP con WP-CLI sobre el pedido 438, casos simulados en memoria y base de datos sin cambios; solo las 2 funciones previstas). Probado en woo.lan el 2026-12-07 con pedidos reales: el 438 (una vez, no se repite al recargar), el 439 (cupón y producto variable, con TPV) y el 440 (transferencia, en espera); los tres con su marca única. (2026-12-07, 5d8033b)
- [x] **F2-6a:** `gtm/tienda.json`: lo de `base.json` (variable «ID Analytics» y «Google tag») más la variable integrada «Event», el activador «Eventos tienda» (evento personalizado con una expresión regular que cubre los 10 eventos) y la etiqueta «GA4 - Eventos tienda» (evento de GA4 con `{Event}`, enviando los datos de comercio electrónico del `dataLayer`, con el mismo ID de «ID Analytics» y con consentimiento de analítica). Solo el fichero, sin código. Prompt entregado el 2026-12-07 14:32. Hecho y revisado el 2026-12-07 (JSON válido, identificadores únicos, «ID Analytics» y «Google tag» idénticas a `base.json`, la expresión regular cubre justo los 10 eventos y coincide con los que escribe el plugin). Corrección de Cursor: el tipo del filtro del activador es `MATCH_REGEX` (no `MATCHES_REGEX`), tal como lo exportan los contenedores reales. Los nombres de los parámetros de la etiqueta `gaawe` están contrastados con exportaciones reales, no con una página oficial de Google. Importado el 2026-12-09 en un contenedor de pruebas nuevo (GTM-WQHXWMGK): Tag Manager lo aceptó sin errores y quedó con 2 etiquetas, 1 activador y la variable «ID Analytics». (2026-12-09, 16cb4ed)
- [x] **F2-6b:** pruebas completas en woo.lan con Vista previa de Tag Manager y una propiedad real de Analytics (DebugView e informes): los 10 eventos llegan, `purchase` una sola vez por pedido y `select_item` y `remove_from_cart` llegan aunque la página se recargue al instante. Hasta ahora solo está comprobado que los eventos salen bien en el `dataLayer`, no que los informes de comercio electrónico los muestren bien. Hecho el 2026-12-09 con el contenedor GTM-WQHXWMGK y una propiedad de pruebas de Analytics: la Vista previa de Tag Manager muestra los 10 eventos con «GA4 - Eventos tienda» en «Tags Fired», y DebugView de Analytics recibe los 10. `purchase` (pedido 442): `transaction_id` 442, `value` 14.52, `currency` EUR, `tax` 2.52, `shipping` 0 y el producto con su variación; DebugView enseña el precio de los productos multiplicado por un millón (14520000), pero lo que manda el plugin es 14.52 (comprobado en Tag Assistant). `select_item` y `remove_from_cart` llegan a Analytics aunque la página se recargue al instante, así que no hace falta frenar la navegación. Hecho y commiteado el 2026-12-09 (16cb4ed, junto con el JSON). La comprobación de los informes de comercio electrónico de Analytics (Monetización) se descarta por decisión del usuario el 2026-12-09: DebugView ya muestra los eventos correctos y no hay motivo para pensar que los informes fallen; si algún día algo no cuadra, se mira entonces. (2026-12-09, 16cb4ed)

**Parte B (después):**
- [x] **F2-7:** carrito de bloques, solo la página del carrito. Decisiones: (1) vigilar desde JavaScript el almacén de datos `wc/store/cart` (`wp.data`): una línea que desaparece o baja de cantidad es `remove_from_cart` por la diferencia, y una que sube es `add_to_cart` por la diferencia; WooCommerce no lanza un evento del navegador al quitar en el bloque (los `wc-blocks_removed_from_cart` los escucha, no los lanza); (2) los datos del producto salen del servidor, indexados por la clave de cada línea del carrito, para que coincidan con los demás eventos (retoque de `eventoDelCarrito()` y `emitirCarrito()`, sin función nueva); (3) detección automática, sin ajuste en el plugin: el servidor solo pasa los datos si la página del carrito lleva el bloque `woocommerce/cart`, y el script solo vigila si el bloque está en la página (`.wp-block-woocommerce-cart`) y existe el almacén; en los carritos clásicos no cambia nada; (4) la línea de partida se toma cuando el carrito termina de cargar, para no disparar eventos al abrir la página; (5) funciones nuevas: dos métodos de JavaScript (`vigilarCarritoDeBloques()` y `compararCarrito()`); (6) no cubre el mini-carrito ni la página de finalizar compra de bloques, ni productos que se añaden desde dentro del bloque (ventas cruzadas) porque no están en el mapa del servidor. CHANGELOG: entrada en «Sin publicar», «Añadido». Prompt entregado el 2026-12-09 14:11. Revisado 14:28: detección con `CartCheckoutUtils::is_cart_block_default()` (respaldo `has_block`); `view_cart` impreso sin cambios; pruebas de node (8 casos) y de WP-CLI sin escribir en la base de datos correctas. Pruebas en woo.lan (https://woo.lan/carrito/, copia sincronizada): la 1 (abrir la página: solo `view_cart` y mapa del servidor presente) correcta; la 2 (+1 → `add_to_cart` con valor del precio unitario, 8,8) da el valor esperado, pero faltó confirmar `quantity` en el producto. El 2026-12-10, con una guía nueva (un comando que marca y otro que muestra solo los eventos posteriores a cada acción), las 7 pruebas correctas: abrir (solo `view_cart`), +1 (`add_to_cart` ×1, 84,7), +2 seguidos (una fila ×2, 169,4), −1 (`remove_from_cart` ×1), quitar la camiseta (`remove_from_cart` ×1, variante azul,m, 18,15), recargar (solo `view_cart`, ×3, 254,1) y sin errores propios en consola. (2026-12-10, 45b5e74)

**Aparte de las partes A y B:**
- [x] **F2-8 (prompt entregado el 2026-12-09 12:43; hecho y revisado el 2026-12-09, ca92bb3):** al cerrar la fase 2, actualizar el README (instalación en tiendas: GTM4WP desinstalado antes de instalar el plugin, sin su opción de contenedor en Off) y la lista «Migración de cada web» (quitar «no desactivar todavía GTM4WP»). (2026-12-09, ca92bb3)
- [x] **F2-9:** aviso en el administrador (en `Admin::conflictos()`, así sale también en la pestaña Estado) cuando WooCommerce está activo y el tema padre no es The7 (`get_template() !== 'dt-the7'`). Texto traducible nuevo: hay que actualizar `languages/`. Sin funciones nuevas. Pedido por el usuario el 2026-12-04. Prompt entregado el 2026-12-04 14:26; también cambia el título del aviso amarillo («conflictos con otros plugins» → «avisos de configuración»). Hecho y revisado el 2026-12-04 (101 mensajes; probado con WP-CLI en woo.lan con The7 y con otro tema simulado). (2026-12-04, 4888d3a)
- [x] **F2-10:** generador del JSON de Tag Manager, en la pestaña Estado, como una fila más de su tabla («Contenedor de Tag Manager para importar») con descarga directa. Decidido el 2026-12-09: (1) los ficheros `gtm/base.json` y `gtm/tienda.json` siguen siendo la fuente probada; el plugin lee el que toca y solo sustituye el valor de la variable «ID Analytics» (`G-XXXXXXXXXX`), sin reescribir el contenedor en PHP; (2) el `G-…` es opcional y no se guarda: con un `G-…` válido el JSON sale con tu ID, vacío sale con `G-XXXXXXXXXX` (se escribe en Tag Manager tras importar) y con un formato incorrecto no descarga y avisa; (3) pregunta «Tienda» o «WordPress (sin tienda)» (viene en Tienda si WooCommerce está activo); nombres de fichero `sjb-wp-cookies-wordpress.json` y `sjb-wp-cookies-tienda.json`; (4) solo administradores (`manage_options`) y con nonce, formulario propio hacia `admin-post.php`, sin tocar la base de datos; (5) se descartó la pestaña nueva y el bloque en General (General va dentro del formulario de ajustes y no admite otro formulario; Estado no guarda nada). Funciones nuevas previstas (3): `pintarTagManager()` y `descargarContenedor()` en `Admin`, y `contenedorConId(string $variante, string $idAnalytics): string`. Textos traducibles nuevos: regenerar `languages/`. Prompt entregado el 2026-12-09 10:20 (el usuario describió el diseño en Estado con la pregunta tienda/WordPress y el Analytics opcional). Hecho y revisado el 2026-12-09 (php -l; `contenedorConId()` probada con WP-CLI en los 5 casos, JSON válido e idéntico al original al revertir el ID; las 3 funciones previstas y ninguna más; 13 mensajes nuevos en `languages/`, de 101 a 114; `gtm/*.json` sin cambios). Probadas en woo.lan el 2026-12-09 las pruebas 1 a 4 (fila en Estado, descarga con ID vacío, con ID en minúsculas y rechazo de `GA-123`). Probado también en wp.lan el 2026-12-09 (sin WooCommerce): viene marcado «WordPress (sin tienda)», descarga con su ID (línea 69 de `base.json`) e importación en GTM-T8QP7MGS con la variable «ID Analytics» correcta. Probado en woo.lan el 2026-12-09: descarga con su ID (línea 144 de `tienda.json`) e importación en GTM-56FMTGTF sin errores, con las 2 etiquetas, el activador y la variable «ID Analytics» correcta. (2026-12-09, ae5634b)
- [x] **F2-10b:** avisar antes de enviar si el ID de Analytics está mal escrito, con validación nativa del navegador: atributo `pattern` (admite mayúsculas y minúsculas) y `title` en el campo de `pintarTagManager()`, reutilizando el mensaje «El ID de Analytics no es válido. Usa el formato %s.» (sin textos nuevos ni funciones nuevas ni JavaScript). La comprobación del servidor en `descargarContenedor()` se mantiene. Decidido el 2026-12-09; se hace tras acabar las pruebas de F2-10, en la misma sesión de Cursor, antes del commit. Prompt entregado el 2026-12-09 11:16. Hecho y revisado el 2026-12-09 (constante `PATRON_ID_ANALYTICS_HTML`; `pattern` y `title` en el campo; patrón comprobado con node en 8 valores; 114 mensajes, solo cambian referencias de línea del .pot y .po; sin funciones nuevas). Pendiente: probar el aviso en el navegador y commit. **Ajuste del 2026-12-09:** el usuario decide que el ID debe tener exactamente 10 caracteres alfanuméricos después de `G-` (12 en total; así son los reales y el ejemplo de Google, aunque la documentación oficial no fija la longitud), en PHP (`/^G-[A-Z0-9]{10}$/`) y en el patrón del navegador. Riesgo aceptado: si Google cambia la longitud, hay que tocar los dos patrones. Prompt entregado el 2026-12-09 11:28 en la misma sesión. Hecho y revisado el 2026-12-09 (solo cambian las dos constantes y sus comentarios; patrón probado con WP-CLI y node en 11 valores; `languages/` sin tocar, 114 mensajes). Probadas las pruebas del aviso y de la longitud en wp.lan y woo.lan el 2026-12-09, todas correctas. **Ajuste final (2026-12-09):** mostrar en mayúsculas lo que se escribe en el campo «ID de Analytics» y también en «ID del contenedor» (pestaña General) con CSS (`text-transform: uppercase` en `admin.css`, una clase en los dos inputs, y clave opcional `clase` en el campo `contenedor`), solo visual; el servidor sigue convirtiendo. Prompt entregado el 2026-12-09 12:03. Hecho y revisado el 2026-12-09 (una regla en `admin.css`; la clase en los dos inputs; otros campos de texto sin cambios; sin funciones nuevas; 114 mensajes). Probado en wp.lan y woo.lan el 2026-12-09, todo correcto. (2026-12-09, ae5634b)
- **F2-11: descartada el 2026-12-09.** La pestaña «Política de cookies» con la tabla de cookies (HTML editable, vista previa y botón de copiar) no se hace: el usuario prefiere pedirle a una IA el análisis de las cookies de cada web, porque el plugin solo conoce las suyas, las de Google, las de WooCommerce y las de Polylang, y no las del tema ni de otros plugins. Lo que se aprendió y queda: los textos modelo (cookie, «Proveedor y gestión», «Finalidad» con el tipo al principio y cuándo se instala, y «Duración»), la clasificación por finalidad, por propia o de terceros y por duración que pide la AEPD, y que en la tabla de cookies de GA4 de Google figuran `_ga` y `_ga_<id>` (2 años) y `_gid` (24 horas) pero no `_gat`, así que la lista de comprobación del README (`_gat…`) está por revisar.
- [x] **F2-12:** sección nueva del README «Tabla de cookies de la política, con ayuda de una IA»: cómo sacar la lista real de cookies del navegador, un prompt modelo para pegar en una IA (con la URL de la web y esa lista) y una tabla de ejemplo con el formato y los textos acordados (columnas «Cookie», «Proveedor y gestión», «Finalidad» y «Duración», agrupadas por categoría). Incluye corregir `_gat…` en la lista de comprobación del README. Solo documentación, sin cambiar código ni versión. Decidido el 2026-12-09 (el usuario eligió la opción 1 tras descartar F2-11). Prompt entregado el 2026-12-09 13:05. (2026-12-09, f395012)
- [x] **F2-13:** ordenar la pantalla de ajustes (decidido el 2026-12-09, opción 2). (1) Pestaña Banner en tres secciones con título («Textos del aviso», «Aspecto del aviso» y «Botón flotante») y pestaña Categorías con una sección por categoría (la categoría y su descripción juntas); General queda sin dividir. (2) «Posición» pasa a «Posición del aviso», con las opciones «Barra arriba», «Ventana en el centro» y «Barra abajo» (los valores guardados no cambian). (3) ~~El botón flotante pasa de 3 a 6 posiciones~~ **Descartado el 2026-12-09 tras verlo en pantalla:** el botón se queda con 3 posiciones, todas abajo («Abajo a la izquierda», «Abajo en el centro» y «Abajo a la derecha»; valores guardados `izquierda`, `centro` y `derecha`), y se revierte todo lo hecho para «arriba» (casos del enum, CSS y barra de administración, README, CHANGELOG y textos). Nuevo el mismo día: las descripciones de Marketing y Preferencias y la posición del botón flotante solo se ven si su interruptor está activado (JavaScript en `admin.js`, con el mapa de dependencias sacado de `campos()`); sin JavaScript todo se ve y lo oculto se sigue guardando. Prompt de corrección entregado el 2026-12-09 13:44. (4) README, CHANGELOG («Sin publicar») y `languages/` al día. Se descartó un interruptor para la analítica (siempre se muestra) y las tarjetas (se pueden añadir después). Sin funciones nuevas previstas. Prompt entregado el 2026-12-09 13:16. (2026-12-09, f2a736c)

## [~] Versión 1.5.0: insertar el texto de la política de cookies

Decidido el 2026-12-11. El plugin lleva el texto de la política como plantilla (español, gallego e inglés) y un botón en la pestaña Estado lo inserta en la página de la política de cada idioma, con los datos de la web. Parte de los textos de malumaogrove.com (`/home/tecnico/webproyects/wp.lan/cookies-español.html` y `cookies-gallego.html`), corregidos.

- Decisiones: (A) los datos del titular (titular, CIF, domicilio, email) y el ID de Analytics para el nombre de la cookie se guardan en la pestaña General, sección «Datos para la política»; (B) si la página ya tiene texto, se sustituye tras confirmar (queda la revisión de WordPress); (C) se corrigen los problemas del texto original: la frase de «el acceso supone la aceptación expresa» (contraria al consentimiento), engranaje/«Cookies analíticas»/«Guardar ajustes», «todas son persistentes», párrafo de Google Analytics repetido y erratas, navegadores anticuados, clases del tema de esa web. La tabla lleva siempre las cookies del plugin, de WordPress y de Google Analytics, y las de Polylang, WooCommerce y marketing solo si procede (bloques marcados en la plantilla); el resto se revisa con el método de la IA del README. Funciones nuevas previstas para V15-B: `insertarPolitica()` y `textoPolitica()`. Se descartó la pestaña de la F2-11 porque esto se inserta una vez y luego se edita en la página.
- [~] **V15-A:** plantillas `plantillas/politica-cookies-es_ES.html`, `-gl_ES.html` y `-en_US.html`, con marcadores `{{…}}` y bloques condicionales; el usuario revisa la redacción. Prompt entregado el 2026-12-11 10:19.
    - [x] Plantillas creadas por Cursor y revisadas (2026-12-11): 13 marcadores y 4 bloques, iguales en los tres ficheros; estructura de bloques idéntica; sin restos de la web de partida.
    - [x] Corrección (prompt del 2026-12-11 11:43): quitar el párrafo «Revisa la tabla antes de publicarla» (es para el titular, no para el visitante), bloque `sjb-si:flotante` para el botón flotante (se puede desactivar) y marcadores `{{boton_aceptar_todo}}`, `{{boton_rechazar_todo}}` y `{{siempre_activa}}`. (2026-12-11, 6e2d62e)
    - [ ] Revisión de la redacción por el usuario.
    - [x] Decidir qué hacer con las cookies `sbjs_…`: están bajo «Analítica · Necesitan tu consentimiento», pero WooCommerce las instala sin consentimiento. Decidido el 2026-12-11: se desactiva a mano la «Atribución de pedidos» en cada tienda y se quitan de la tabla; el plugin no la apaga con filtros. Se hace en la V15-E.
- [~] **V15-B:** campos «Datos para la política», botón en Estado, `insertarPolitica()` y `textoPolitica()`, README, CHANGELOG, idiomas y versión 1.5.0. Decidido el 2026-12-11: si la página no se edita con Gutenberg (`use_block_editor_for_post()`), se insertan sin los comentarios `<!-- wp:… -->`; si está hecha con Elementor, no se inserta y se avisa. Prompt entregado el 2026-12-11 12:00 (para después del commit de la V15-A).
    - [x] Hecha por Cursor y revisada (2026-12-11), con dos correcciones: la confirmación avisa si las revisiones están desactivadas (lo están en wp.lan, woo.lan y producción) y se simplificó de 12 a 7 funciones nuevas (`paginaEnIdioma()` para la traducción de páginas).
    - [ ] Pruebas en wp.lan.
    - [ ] Pruebas en woo.lan (Polylang y WooCommerce).
- [x] **V15-C:** tabla de cookies en el móvil como fichas: clase `sjb-cookies-tabla` en las plantillas, `data-label` añadidos al mostrar la página (filtro de `the_content`, una función nueva en `Frontend`) y CSS en `banner.css` con `attr(data-label)`. Prompt entregado el 2026-12-11 13:34 (para después del commit de la V15-B). Simplificada en la revisión (el filtro pasó de 135 a 15 líneas) y probada en wp.lan. (2026-12-11, commit «📱 Tabla de cookies en fichas en el móvil, activable y con ancho», junto con la V15-D)
- [x] **V15-D:** opción en General para activar las fichas y elegir el ancho (interruptor y número, 767 px por defecto). Las reglas pasan de `banner.css` a `assets/css/tabla-fichas.css` y se añaden en línea con `wp_add_inline_style()` con el ancho guardado (en un `@media` no se pueden usar variables). Prompt entregado el 2026-12-11 14:01. Hecha por Cursor, revisada y probada en wp.lan. Va en el mismo commit que la V15-C. (2026-12-11, commit «📱 Tabla de cookies en fichas en el móvil, activable y con ancho»)
- [x] **V15-E:** fuera las cookies `sbjs_…` y aviso de la atribución de pedidos, en la rama `atribucion-pedidos`. Se quita de las tres plantillas el bloque `sjb-si:woocommerce` de Analítica, que solo tenía la fila `sbjs_…`. `Admin::conflictos()` solo lee `FeaturesUtil::feature_is_enabled('order_attribution')` y, si está activada, avisa con un enlace a WooCommerce → Ajustes → Avanzado → Características. Los conflictos se muestran con `wp_kses(…, self::HTML_PERMITIDO)` en Estado y en el escritorio. README (Conflictos y paso 2 de la tienda), CHANGELOG 1.5.0 y 162 textos en languages/ (1 nuevo, en inglés y gallego). Sin funciones nuevas. Prompt entregado el 2026-12-16 14:02. Hecha por Cursor y revisada el 2026-12-16 14:12. Probada en woo.lan (aviso con enlace en Estado y en el escritorio, y desaparece al desactivarla) y en wp.lan (sin WooCommerce, Estado sin cambios). (2026-12-16, commit «🍪 Fuera las cookies sbjs_ y aviso de la atribución de pedidos»)

## [x] Cambios pendientes

- [x] **1. Texto de las categorías fijas en Ajustes → Categorías (en F1-4).** Hoy `Admin::pintarCampo()` pone «Siempre activa» en necesarias y en analítica, y en la analítica puede entenderse que siempre está aceptada. Cambiarlo por «Siempre se muestra» o «Siempre visible», con un texto propio para cada campo fijo (clave `texto` en `campos()`): (2026-12-03, 7eb489c)
   - Necesarias: siempre aceptadas; el visitante no puede desactivarlas.
   - Analítica: siempre aparece en el banner; el visitante decide si la acepta.
- [x] **2. Mensaje por defecto del banner (en F1-4).** El texto actual de `Textos::todos()` («Usamos cookies de analítica y, si hace falta, de otras categorías. Puedes aceptarlas, rechazarlas o configurarlas.») suena raro. Se cambia en F1-4, antes de generar el `.pot`, por algo como «Usamos cookies propias y de terceros para analizar cómo se usa la web. Puedes aceptarlas, rechazarlas o elegir cuáles permites.». Acordado el 2026-12-03. (2026-12-03, 7eb489c)
- [x] **3. Texto por defecto en gris en los campos vacíos (en F1-4).** En la pantalla de ajustes, los campos de texto del banner y las descripciones de las categorías muestran su texto por defecto como `placeholder`: se ve qué saldrá, pero no se guarda. No se rellena el campo con ese texto, porque se perderían la traducción con el `.po` y las mejoras futuras de los textos. Cambios: `Textos::porDefecto()` (método nuevo, público, que también usa `todos()`) y `Admin::pintarCampo()` pone el `placeholder` en los campos con texto por defecto. Acordado el 2026-12-03. (2026-12-03, 7eb489c)
- [x] **4. Aviso si falta la página de la política (en F1-4).** Sin página elegida, `[sjb_cookies_politica]` no pinta nada y el mensaje por defecto acaba en «Más información en nuestra .». En F1-4: la pestaña Estado avisa de que falta la página de la política, y el mensaje nuevo se redacta para que no quede raro sin el enlace. Acordado el 2026-12-03. (2026-12-03, 7eb489c)
- [x] **5. Snippet del interruptor (después del commit de F1-3).** El interruptor accesible solo con CSS de `banner.css` (`input[type="checkbox"][role="switch"]`, acento en `:checked`, foco visible y `prefers-reduced-motion`) pasa a SNIPPETS-IA como snippet genérico, con su propio prompt (carpeta, `README.md`, `demo.html` y línea en el índice). Después se vuelve a copiar a `banner.css` con el comentario de origen. Acordado el 2026-12-03.
    - [x] Crear `sjb-switch-css-only` en SNIPPETS-IA (clase `sjb-switch`, tamaños en `em`, variables `--sjb-switch-*`, `:disabled` y `forced-colors`), con el círculo centrado a cualquier tamaño y el carril apagado en `#8c8f94` (3,24:1) (2026-12-03, SNIPPETS-IA `ea64a44`).
    - [x] Hacer que el snippet resista los estilos de checkbox del host (`forms.css` del escritorio de WordPress: la ✓, el margen y el `float` del `::before`, y el `box-shadow` del foco) (2026-12-03, SNIPPETS-IA `b9365d5`).
    - [x] Copiarlo a `banner.css` en lugar de las reglas actuales, con el comentario de origen; clase `sjb-switch` en los checkboxes de `Frontend::banner()` y `--sjb-switch-acento: var(--sjb-cookies-acento)`. Probado en wordpress.lan (2026-12-03, `2f06ac5`).
    - [x] Copiarlo también a `admin.css` y usarlo en los campos `interruptor` de los ajustes (Marketing y Preferencias): `class="sjb-switch"` y `role="switch"` en `Admin::pintarCampo()`; acento con `--wp-admin-theme-color`. Probado en wordpress.lan (2026-12-03, `2f06ac5`).

## [ ] Mejoras futuras

- [ ] Consentimiento de píxeles pegados fuera de Tag Manager (Facebook, Hotjar…).
- [ ] Consentimiento de vídeos de YouTube, con un recuadro en su lugar hasta que se acepte.
- [ ] Consentimiento de Google Maps.
- [ ] Registro de consentimientos en la base de datos.
- [ ] AdSense / Ad Manager con IAB TCF, si algún día se necesita.
- [ ] Carga directa de Analytics con `G-…`, sin Tag Manager, si alguna web lo necesita.
- [ ] Abrir la configuración también al cambiar a mano el hash a `#sjb-cookies-ajustes` sin recargar (escuchar `hashchange` en `banner.js`). Hoy se abre con un enlace o al cargar la página con el hash.
- [x] **Generador del JSON de Tag Manager:** hecho como tarea F2-10 de la fase 2 (decisiones del 2026-12-09 en esa tarea). (2026-12-09, ae5634b)
