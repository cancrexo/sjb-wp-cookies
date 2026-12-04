# SJB WP Cookies

Plugin privado (no se publica) para poner el banner de cookies y cargar Google Tag Manager solo cuando toca. Versión 1.0.0. Esta guía es para instalarlo y dejarlo funcionando en cada web.

## Qué hace

Muestra un banner de cookies propio y guarda lo que elige el visitante. Antes de cargar nada de Google envía el Consent Mode v2: la orden con la que se dice a las etiquetas de Google si pueden usar cookies de analítica y de anuncios. Google Tag Manager (el sitio donde se pegan esas etiquetas) solo se carga si el visitante acepta la analítica o el marketing, o si todavía no ha elegido y está fuera de la zona que exige consentimiento (Espacio Económico Europeo, Reino Unido, Suiza y los casos que se tratan como Europa; ver [Detección del país](#detección-del-país)). Al aceptar, rechazar o guardar, se escribe la cookie y se recarga la página: a partir de ahí cada visita obedece esa elección. No bloquea píxeles pegados fuera de Tag Manager, ni vídeos de YouTube, ni mapas de Google. Los eventos de venta de WooCommerce (añadir al carrito, compra y el resto) llegan en la fase 2; hasta entonces, en las tiendas los sigue enviando GTM4WP.

Sin un ID de contenedor válido el plugin no pinta el banner ni carga nada en la parte pública. El contenedor es el recipiente de Tag Manager de esa web; su ID empieza por `GTM-`.

## Requisitos

- WordPress 6.0 o superior.
- PHP 8.3 o superior.
- Polylang es opcional. Sin él hay un solo texto por campo. Con él, los textos se editan por idioma.

## Instalación

1. Sube por SFTP la carpeta entera del plugin, con `vendor/` incluido. En el servidor no hace falta ejecutar Composer: esa carpeta ya trae el cargador de clases.
2. Este plugin sustituye a GDPR Cookie Compliance (Moove) y a sjb-rgpd-gtm, y no migra nada de ellos: desactívalos antes de activarlo. No hace falta borrarlos; así puedes volver atrás si algo falla.
3. En una web sin tienda que use GTM4WP, desactívalo también: allí solo cargaba el contenedor, y eso lo hace ahora este plugin. Si el código de Tag Manager está pegado a mano (en las opciones del tema, en un plugin de insertar código en la cabecera o en header.php), quítalo: si no, Tag Manager se carga dos veces, una de ellas sin pedir permiso.
4. En una tienda, **no** desactives GTM4WP: sus eventos de venta se mantienen hasta la fase 2. Sí hay que dejar de cargar su contenedor, porque el contenedor lo carga este plugin:
   - En los ajustes de GTM4WP, sección **Google Tag Manager container**, pon **Container code placement** en **Off**. En la versión 1.x del plugin esa opción está en la pestaña General. Off quita el código del contenedor y deja la capa de datos (el sitio donde GTM4WP anota los eventos de la tienda).
   - En la sección **Consent mode & consent tools**, grupo **Google Consent Mode**, deja desmarcada la casilla **Google Consent Mode**. En la versión 1.x esas casillas están en la pestaña Integration. Si sigue marcada, GTM4WP envía su propia orden de consentimiento y choca con la de este plugin.

   Los nombres de esas pantallas están en inglés, como en GTM4WP. La ruta sale de su documentación (gtm4wp.com). La pestaña Estado de este plugin avisa si el contenedor de GTM4WP no está en Off o si su Consent Mode sigue activo.
5. Activa **SJB WP Cookies** y abre **Ajustes → SJB WP Cookies**. También hay un enlace **Ajustes** en la fila del plugin, en la lista de plugins.

Si Site Kit está activo, la pestaña Estado avisa de que compruebes que no inserta él las etiquetas de Analytics ni de Tag Manager. No hace falta desactivarlo si no las inserta.

## Configuración del plugin

La pantalla está en **Ajustes → SJB WP Cookies** (`options-general.php?page=sjb-wp-cookies`). Tiene cuatro pestañas: General, Categorías, Banner y Estado. Cada pestaña (salvo Estado) es un formulario. Al guardar, la página no se recarga; si el JavaScript fallara, el formulario se envía a la manera antigua de WordPress.

Un campo de texto vacío no se rellena solo: en gris se ve el texto de ejemplo, y en la web sale ese texto, traducido al idioma de la página. Si escribes algo, sale lo que escribes. El gris no se guarda.

### General

| Campo | Para qué sirve | Por defecto |
|---|---|---|
| **ID del contenedor** | El ID del contenedor de Tag Manager. Tiene que ser `GTM-` seguido de letras o números (`GTM-XXXXXXX`). Se guarda en mayúsculas. Si está vacío o no cumple el formato, no se carga Tag Manager y no se muestra el banner. Un ID mal escrito se rechaza, se vacía y WordPress avisa: «El ID del contenedor no es válido. Usa el formato GTM-XXXXXXX.» | Vacío |
| **Página de la política de cookies** | La página a la que enlaza `[sjb_cookies_politica]`. Un shortcode es un texto entre corchetes que WordPress sustituye por otra cosa; este se sustituye por el enlace a la política. El desplegable incluye **— Ninguna —**. Sin página elegida, ese shortcode no pinta nada. Con Polylang se elige una sola vez, en el idioma principal; el detalle está en [Idiomas](#idiomas). | Ninguna |
| **Versión de la política** | Número entero, como mínimo 1. Es el número de versión de la política, no el del plugin. Si lo subes, la cookie antigua deja de valer y todos los visitantes vuelven a ver el banner. | `1` |
| **Duración de la elección (meses)** | Cuántos meses se recuerda la elección. De 1 a 24. Cada mes cuenta como 30 días (12 meses son 360 días). | `12` |
| **Carga diferida** | Cuándo se inserta Tag Manager, una vez decidido que toca cargarlo. **Cuando el navegador queda libre, tras cargar la página** (`idle`): después de que la página haya cargado, en un hueco libre del navegador, como mucho a los 2 segundos. **A la primera interacción** (`interaccion`): al primer desplazamiento, clic, tecla o toque, o a los 5 segundos si no hay ninguno. | Cuando el navegador queda libre, tras cargar la página |
| **Borrar los datos al desinstalar** | Interruptor apagado: al borrar el plugin se conservan los ajustes, por si se vuelve a instalar. Encendido: se borra la opción con todos los ajustes y los textos de todos los idiomas. Las cookies que ya tienen los visitantes no se pueden borrar desde aquí: caducan solas. Desactivar el plugin no borra nada; el interruptor solo se mira al desinstalar (borrar) el plugin. | Apagado |

### Categorías

Necesarias y analítica no se pueden quitar. Marketing y preferencias son interruptores: apagados, esa categoría no sale en el banner.

| Campo | Para qué sirve | Por defecto |
|---|---|---|
| **Necesarias** | Siempre activa: el visitante no puede desactivarla. No se guarda; es un texto fijo. | Siempre aceptada |
| **Analítica** | Siempre se muestra en el banner: el visitante decide si la acepta. No se guarda; es un texto fijo. | Visible, la decide el visitante |
| **Marketing** | Si se activa, el visitante puede aceptar o rechazar las señales de anuncios (`ad_storage`, `ad_user_data` y `ad_personalization`). Apagado: esas señales quedan siempre denegadas. | Apagado |
| **Preferencias** | Si se activa, el visitante puede aceptar o rechazar la señal de personalización (`personalization_storage`). Apagado: esa señal queda siempre denegada. | Apagado |
| **Descripción de las necesarias** | Texto que ve el visitante bajo esa categoría. | Vacío (sale el texto de ejemplo) |
| **Descripción de la analítica** | Igual, para la analítica. | Vacío |
| **Descripción del marketing** | Igual, para el marketing. Solo se ve en el banner si el interruptor está encendido. | Vacío |
| **Descripción de las preferencias** | Igual, para las preferencias. Solo se ve si el interruptor está encendido. | Vacío |

Textos de ejemplo, en español (en una página en inglés salen los de la traducción incluida):

- Necesarias: «Permiten que el sitio funcione y no se pueden desactivar.»
- Analítica: «Miden las visitas para saber cómo se usa el sitio.»
- Marketing: «Sirven para mostrar anuncios y medir campañas.»
- Preferencias: «Recuerdan opciones del sitio, como el idioma.»

Tag Manager se carga si está aceptada la analítica **o** el marketing. Con los dos interruptores apagados, que es lo normal, basta con que el visitante acepte la analítica. Una categoría apagada se guarda siempre como rechazada, aunque pulse **Aceptar**.

### Banner

| Campo | Para qué sirve | Por defecto |
|---|---|---|
| **Título** | Título de la primera capa del banner. | Vacío. Ejemplo: «Usamos cookies» |
| **Mensaje** | Texto del banner. Admite enlaces, negrita, cursiva y saltos de línea. Tiene que incluir el shortcode `[sjb_cookies_politica]` en el punto donde debe salir el enlace a la política: no se añade solo, y la AEPD (Agencia Española de Protección de Datos) exige ese enlace. Si escribes un mensaje y no lleva el shortcode, el navegador pide confirmación antes de guardar; Cancelar no guarda. Un mensaje vacío no pide confirmación, porque el ejemplo ya lleva el shortcode. En el banner solo se ejecuta este shortcode: otro shortcode pegado en el mensaje se queda como texto. | Vacío. El ejemplo es: «Usamos cookies propias y de terceros para analizar cómo se usa la web. Puedes aceptarlas, rechazarlas o elegir cuáles permites. [sjb_cookies_politica texto="Consulta nuestra política de cookies."]» |
| **Botón Aceptar** | Texto del botón que acepta las categorías activas. | Vacío. Ejemplo: «Aceptar» |
| **Botón Rechazar** | Texto del botón que las rechaza. | Vacío. Ejemplo: «Rechazar» |
| **Botón Configurar** | Texto del botón que abre la ventana de categorías. | Vacío. Ejemplo: «Configurar» |
| **Botón Guardar** | Texto del botón que guarda lo marcado en esa ventana. | Vacío. Ejemplo: «Guardar» |
| **Color de acento** | Color de los enlaces, el foco y el botón flotante, en hexadecimal (`#2271b1` o `#abc`). Vacío: se usa el color del propio estilo, `#2271b1`. | Vacío |
| **Posición** | **Arriba**: barra en lo alto, la página sigue visible. **Centro**: ventana en el centro, con un fondo semitransparente. **Abajo**: barra al pie, la página sigue visible. | Abajo |
| **Botón flotante** | Muestra abajo un botón redondo, con un icono de cookie, para volver a abrir la configuración. Al pasar el ratón por encima muestra «Configurar cookies». Solo aparece cuando el visitante ya ha elegido. No sale al imprimir. Si ya hay un enlace «Configurar cookies» en el pie o en el menú, no hace falta. En una web donde ya se guardaron los ajustes antes de la versión que lo enciende por defecto, se queda como estaba: actívalo a mano. | Encendido |
| **Posición del botón flotante** | **Izquierda**, **Centro** o **Derecha**. Solo importa si el interruptor anterior está encendido. Izquierda por defecto, porque a la derecha suele estar el botón de WhatsApp o del chat. | Izquierda |

La ventana de configuración tiene además tres textos que no se editan en esta pantalla y salen de la traducción: el título «Configuración de cookies», el botón «Aceptar todo» y el botón «Rechazar todo». Junto a las necesarias, el banner muestra «Siempre activa».

Los tres botones de la primera capa (**Aceptar**, **Rechazar** y **Configurar**) hacen lo que dicen y recargan la página, salvo **Configurar**, que solo abre la ventana. En la ventana, **Guardar** escribe lo que esté marcado, **Aceptar todo** acepta las categorías activas y **Rechazar todo** las rechaza. Los tres recargan.

### Estado

Solo lectura. No guarda nada. Sirve para ver si la web está lista.

- **Contenedor.** El ID en uso, o un aviso si no hay ninguno con el formato `GTM-XXXXXXX`.
- **Fuente de país en esta petición.** De dónde saldría el país en esta carga del escritorio: Cloudflare, variables del servidor o zona horaria del navegador. Es la fuente de esta petición, no la de un visitante concreto.
- **Página de la política de cookies.** Un enlace a la página elegida, o un aviso si falta. Con Polylang, una línea por idioma (ver [Idiomas](#idiomas)).
- **Conflictos.** «Sin conflictos detectados.», o la lista: GTM4WP con el contenedor encendido, GTM4WP con su Consent Mode activo, o Site Kit activo (hay que comprobar que no inserte las etiquetas).
- **Recordatorio.** El contenedor de Tag Manager no debe tener etiquetas de Consent Mode ni de banner de cookies: el consentimiento lo gestiona este plugin.

Si hay un conflicto, el aviso también sale en el resto del escritorio, para quien pueda gestionar las opciones. En esta misma pantalla no se repite: aquí está la lista.

## Idiomas

Los textos de origen están en español. La traducción al inglés va incluida (`languages/sjb-wp-cookies-en_US`). El idioma de la página elige qué traducción ve el visitante, con el sistema normal de traducciones de WordPress. No hay traducción al gallego.

Sin Polylang hay un texto por campo, el de la pestaña correspondiente.

Con Polylang:

1. Elige el idioma en la barra superior del administrador. Un aviso indica «Textos del idioma: …». Los textos que guardes se guardan para ese idioma.
2. El idioma principal usa los campos normales. Cada idioma extra se guarda aparte, dentro de los ajustes, y no en **Idiomas → Traducciones de cadenas**.
3. Con **Todos los idiomas** los campos de texto salen desactivados y aparece el aviso «Estás viendo todos los idiomas. Elige un idioma en la barra superior para editar los textos.». Guardar en esa vista no borra los textos. El resto de campos (el contenedor, los números, los interruptores, el color, la posición) sí se pueden guardar.
4. La página de la política se elige una vez, en el idioma principal. El desplegable muestra las páginas de ese idioma aunque estés editando otro. En cada idioma el enlace usa la traducción de esa página. Si un idioma no tiene traducción, se enlaza la página original.
5. La pestaña Estado lista la página de cada idioma: el código del idioma y el enlace, o el texto «Sin traducción: se enlaza la página original.»

Un campo de texto vacío, en cualquier idioma, muestra el texto de ejemplo de ese idioma. No hereda el texto que hayas escrito en otro idioma.

## Volver a abrir la configuración

> La AEPD (Agencia Española de Protección de Datos) pide que cambiar de opinión sea tan fácil como aceptar. En cada web tiene que estar, al menos, una de estas tres formas.

1. El shortcode `[sjb_cookies_ajustes]`. Pinta un enlace que abre la ventana de categorías. El atributo `texto` cambia el rótulo. Sin ese atributo, el texto es «Configurar cookies». Ejemplo: `[sjb_cookies_ajustes texto="Cambiar cookies"]`. Si no hay un ID de contenedor válido, el shortcode no pinta nada.
2. Un enlace a `#sjb-cookies-ajustes`. En **Apariencia → Menús**, añade un enlace personalizado con esa dirección. Si la web usa el editor del sitio y no tiene la pantalla Menús, pon el mismo enlace en la navegación. Vale cualquier enlace cuya dirección termine en `#sjb-cookies-ajustes`, también si la página se abre ya con ese ancla.
3. El botón flotante de la pestaña Banner, si lo enciendes. Es un botón de verdad: se usa con el teclado y el lector de pantalla lo anuncia como «Configurar cookies». La tecla Esc cierra la ventana.

El botón flotante solo se ve después de que el visitante haya elegido. El shortcode y el enlace del menú están siempre (mientras haya contenedor).

## Enlace a la política

El shortcode `[sjb_cookies_politica]` pinta el enlace a la página elegida en General. El atributo `texto` cambia el rótulo. Sin él, el texto es «Política de cookies». En el mensaje de ejemplo el rótulo es «Consulta nuestra política de cookies.», porque el shortcode lleva `texto="Consulta nuestra política de cookies."`.

No pinta nada si no hay página elegida, o si esa página no tiene dirección. No depende del ID de Tag Manager: funciona en cualquier página, aunque el banner no se muestre. Con Polylang enlaza la traducción de la página en el idioma actual y, si no existe, la página original.

Hay que escribirlo dentro del mensaje del banner. Fuera del banner se puede usar donde haga falta un enlace a la política.

## Detección del país

El HTML de la página es el mismo para todos. El navegador decide si hace falta consentimiento. La zona que exige consentimiento, sin una elección previa, es el Espacio Económico Europeo, Reino Unido y Suiza. Ahí no se carga Tag Manager hasta que el visitante acepte la analítica o el marketing. Fuera, Tag Manager se carga (con la carga diferida) aunque nadie haya elegido, con permiso concedido en las categorías activas; el banner se muestra igual, y si el visitante rechaza, la recarga ya no lo carga.

El plugin elige la fuente en este orden:

1. **Cloudflare.** Si la petición trae cabeceras de Cloudflare, el navegador pide `/cdn-cgi/trace` y lee el país de la línea `loc=`.
2. **pais.php.** Si no hay Cloudflare, mira estas variables del servidor, en este orden: `GEOIP_COUNTRY_CODE`, `MM_COUNTRY_CODE`, `HTTP_X_COUNTRY_CODE`. Vale el primer código de dos letras distinto de `XX`. Entonces el navegador pide `pais.php` (en la carpeta del plugin; no carga WordPress) y lee el JSON `{"pais":"ES"}`.
3. **Zona horaria del navegador.** Si no hay ninguna de las dos, o si la petición anterior falla o tarda más de un segundo y medio.

Con la zona horaria se pide consentimiento (no se carga Tag Manager) si la zona empieza por `Europe/`, es `UTC`, empieza por `Etc/`, está vacía, o es una de estas: `Atlantic/Canary`, `Atlantic/Madeira`, `Atlantic/Azores`, `Atlantic/Reykjavik`, `Atlantic/Faroe`, `Asia/Nicosia`, `Asia/Famagusta`, `America/Guadeloupe`, `America/Martinique`, `America/Cayenne`, `America/St_Barthelemy`, `America/Marigot`, `Indian/Reunion`, `Indian/Mayotte`, `Arctic/Longyearbyen`. El resto de zonas se trata como fuera de la zona restringida.

La pestaña recuerda el resultado en su memoria de sesión (sessionStorage, clave `sjb_wp_cookies_pais`) para no volver a preguntarlo mientras siga abierta. Para repetir una prueba de país hay que borrar esa clave.

Códigos con los que, sin elección, no se carga Tag Manager: `AT`, `BE`, `BG`, `HR`, `CY`, `CZ`, `DK`, `EE`, `FI`, `FR`, `DE`, `GR`, `HU`, `IS`, `IE`, `IT`, `LV`, `LI`, `LT`, `LU`, `MT`, `NL`, `NO`, `PL`, `PT`, `RO`, `SK`, `SI`, `ES`, `SE`, `GB`, `CH`.

Hay dos filtros, por si una web necesita otra fuente u otra lista. Se pegan en el `functions.php` del tema hijo o en un mu-plugin (un plugin obligatorio, de la carpeta `mu-plugins`). Solo actúan al generar la página: `pais.php` no carga WordPress y no los aplica.

`sjb_wp_cookies_fuente` recibe la fuente que el plugin iba a usar. Valores válidos: `cloudflare`, `servidor`, `zona`. Si se devuelve otra cosa, o algo que no sea texto, se usa la zona horaria.

```php
/**
 * Fuerza la zona horaria como fuente del país.
 *
 * $fuente es la que el plugin iba a usar (cloudflare, servidor o zona).
 * Devolver otro valor válido la sustituye.
 */
add_filter('sjb_wp_cookies_fuente', 'sjb_wp_cookies_forzar_fuente');

function sjb_wp_cookies_forzar_fuente(string $fuente): string {
    return 'zona';
}
```

`sjb_wp_cookies_regiones` recibe la lista de países. Lo que se devuelve la sustituye. Cada valor tiene que ser un código de dos letras; el plugin lo pasa a mayúsculas y descarta el resto. Si no se devuelve un array, se queda la lista de arriba.

```php
/**
 * Añade un país a la zona que exige consentimiento.
 *
 * Hay que devolver el array. Para dejar solo unos países,
 * devuelve una lista nueva, por ejemplo array('ES', 'PT').
 */
add_filter('sjb_wp_cookies_regiones', 'sjb_wp_cookies_anadir_region');

function sjb_wp_cookies_anadir_region(array $regiones): array {
    $regiones[] = 'US';

    return $regiones;
}
```

## La cookie

- **Nombre:** `sjb_wp_cookies`. No existe hasta que el visitante elige.
- **Qué guarda:** un JSON (un texto con los datos nombrados) con tres datos. `v` es la versión de la política en el momento de elegir. `f` es la fecha y la hora de la elección. `c` es la elección: `analitica`, `marketing` y `preferencias`, con `1` (aceptada) o `0` (rechazada). Las necesarias no van en la cookie: van siempre aceptadas. Una categoría apagada en los ajustes se guarda como `0`.
- **Cuánto dura:** los meses de la pestaña General, a 30 días por mes. Con el valor por defecto, 360 días. Vale para todo el sitio (`path=/`). `SameSite=Lax`: el navegador la envía al entrar pinchando un enlace normal, y no la envía en cargas ocultas hechas desde otra web. Si la web va por https, lleva además `Secure`: solo viaja por una conexión cifrada.
- **La versión de la política la invalida.** Si `v` no coincide con la versión actual, la cookie se ignora y vuelve a salir el banner. También vuelve a salir cuando caduca.

PHP no lee esta cookie. Así la página se puede cachear: la decisión se toma en el navegador.

## Google Analytics 4

El ID de medición (`G-…`) no se pone en el plugin. Se pone dentro de Tag Manager, en el paso siguiente. Aquí solo se crea la propiedad y se copia ese ID.

1. En Google Analytics, entra en **Administrar → Crear → Propiedad** y crea la propiedad de esa web.
2. Crea un flujo de datos web (un flujo de datos es el sitio concreto del que Analytics recoge las visitas) y copia el **ID de medición**, el que empieza por `G-`.
3. La dirección web que pide el flujo es solo informativa: no decide en qué páginas se mide nada. La medición la hace la etiqueta que se publica en Tag Manager.

## Google Tag Manager en una web sin tienda

Una etiqueta es el trozo que mide (aquí, el de Google Analytics). El contenedor es donde vive esa etiqueta.

1. Crea un contenedor de tipo web, o usa el que ya tenga la web. Copia su ID (`GTM-…`) y pégalo en la pestaña General del plugin. El `GTM-XXXXXXX` que viene dentro de `gtm/base.json` es un hueco de ejemplo: no lo copies al plugin.
2. Importa el fichero `gtm/base.json` de la carpeta del plugin (bájalo al ordenador si hace falta). En Tag Manager: **Administrador → Importar contenedor** → elige el fichero → espacio de trabajo existente → **Sobrescribir**.

   > **Sobrescribir** deja ese espacio de trabajo exactamente como el fichero: la variable «ID Analytics» y la etiqueta «Google tag», que se dispara en todas las páginas y solo si la analítica está permitida. Las etiquetas viejas de Consent Mode, de banners o de Google desaparecen. Con **Combinar** se sumarían a lo que ya hubiera, y habría que borrar antes a mano la etiqueta de Google antigua.

3. En **Variables**, abre la constante **ID Analytics** y cambia `G-XXXXXXXXXX` por el ID de medición real.
4. **Enviar → Publicar.**

> La Vista previa de Tag Manager funciona sin publicar y engaña: enseña lo que está en edición. Una visita normal solo usa lo publicado. Si el contenedor se publicó vacío, la etiqueta de Google no se carga aunque la Vista previa diga que sí.

## Google Tag Manager en una tienda

> **No importes `gtm/base.json` con Sobrescribir en una tienda.** Borraría las etiquetas que envían los eventos de venta. El fichero `gtm/tienda.json` se hará en la fase 2 y todavía no está en el plugin.

Hasta entonces se deja el contenedor como está:

1. Comprueba que tiene la etiqueta de Google (el ID `G-…` de la propiedad) y que se dispara en todas las páginas.
2. Quita las etiquetas viejas de Consent Mode y de banner de cookies. El consentimiento lo pone este plugin; si el contenedor también lo pone, hay dos órdenes.
3. Publica, si has cambiado algo.

GTM4WP sigue activo, con el contenedor en Off y su Consent Mode apagado, como en la [instalación](#instalación).

## Cómo comprobar que funciona

Hazlo con el contenedor ya publicado y con un `GTM-…` válido en el plugin. Estas pruebas suponen que estás en la zona que exige consentimiento (en España lo estás). Fuera de esa zona, antes de elegir, Tag Manager sí se carga: la consola no dará `undefined`.

1. Abre una ventana de incógnito nueva.

   > Todas las ventanas de incógnito del mismo navegador comparten cookies. Entre una prueba y otra en la que tengas que volver a ver el banner, ciérralas todas y abre una nueva. No basta con abrir otra pestaña de incógnito.

2. Pulsa F12 y abre la pestaña **Consola**. Si Chrome no deja pegar, escribe `allow pasting` (o `permitir pegar`, si el aviso está en español) y pulsa Intro. Después pega esta línea y pulsa Intro:

   ```text
   [typeof google_tag_manager, Object.keys(window.google_tag_manager||{}).some(k=>k.startsWith('G-'))]
   ```

3. Espera unos segundos después de que la página haya cargado. Con la carga diferida por defecto, Tag Manager entra cuando el navegador queda libre, como mucho a los 2 segundos. Si elegiste «A la primera interacción», entra al moverte, hacer clic o pulsar una tecla, o a los 5 segundos.

4. Lee la respuesta:

   | Respuesta | Qué significa |
   |---|---|
   | `['object', true]` | Tag Manager y Analytics están cargados. |
   | `['object', false]` | Tag Manager se carga, pero el contenedor publicado no tiene la etiqueta de Google. Falta publicarla o falta la etiqueta. |
   | `['undefined', false]` | No se carga nada. Es lo correcto antes de elegir, o después de rechazar, en la zona que exige consentimiento. |

5. En Analytics, abre **Informes → Tiempo real**. La visita aparece en uno o dos minutos, no al instante. Solo entra si la consola dio `['object', true]`.
6. Opcional, para ver el estado del consentimiento con más detalle: [Tag Assistant](https://tagassistant.google.com/). No hace falta para la comprobación de arriba.

Pruebas mínimas, en la zona que exige consentimiento y con la etiqueta de Google publicada. El resultado es el de la consola, pasados unos segundos:

- **Sin elegir.** Sale el banner. La consola da `['undefined', false]`.
- **Aceptar.** La página se recarga, el banner desaparece y la consola da `['object', true]`.
- **Rechazar.** En una sesión de incógnito nueva, pulsa Rechazar. La página se recarga, no hay banner y la consola da `['undefined', false]`.
- **Configurar.** En el banner, pulsa Configurar, deja la analítica marcada y pulsa Guardar. La página se recarga y la consola da `['object', true]`. Si desmarcas la analítica y guardas (y el marketing sigue apagado, que es lo normal), da `['undefined', false]`.
- **Cambiar de opinión.** Hace falta una de las tres formas de [volver a abrir la configuración](#volver-a-abrir-la-configuración). Ábrela y rechaza. La página se recarga y la consola da `['undefined', false]`.

## Lista de comprobación para migrar una web

- [ ] Desactivar (sin borrar) el plugin de cookies anterior y, en una web sin tienda, GTM4WP si lo usa. Quitar el código de Tag Manager si está pegado a mano. En las tiendas, no desactivar todavía GTM4WP: mantener sus eventos hasta la fase 2, con la colocación del contenedor en Off y su Consent Mode apagado.
- [ ] Activar `sjb-wp-cookies`, poner el `GTM-…` y la página de la política. Subir la versión de la política solo si más adelante cambia el texto legal y hay que volver a preguntar.
- [ ] Web sin tienda: en Tag Manager, importar `gtm/base.json` con Sobrescribir, poner el `G-…` en la variable «ID Analytics» y publicar. El contenedor queda sin etiquetas de Consent Mode ni de banner.
- [ ] Tienda: no importar `gtm/base.json`. Dejar el contenedor como está, comprobar que tiene la etiqueta de Google y quitar las etiquetas viejas de Consent Mode y de banner. `gtm/tienda.json` llegará en la fase 2.
- [ ] Pasar las pruebas 1 a 5:
  - [ ] Zona europea, sin cookie: sale el banner y no se carga Tag Manager. En Chrome, con F12 abierto: Ctrl+Mayús+P, «Show Sensors», ubicación «Berlin» (o «No override» si el ordenador ya está en Europa).
  - [ ] En ese caso, Aceptar: la página se recarga y Tag Manager se carga.
  - [ ] En ese caso, Rechazar: la página se recarga, no hay banner y no se carga Tag Manager.
  - [ ] Zona de fuera, sin cookie: sale el banner y Tag Manager se carga. En Sensors, ubicación «San Francisco».
  - [ ] En ese caso, Rechazar: la página se recarga y Tag Manager ya no se carga.

Sensors solo vale con las herramientas de desarrollador abiertas. Antes de cada prueba, cierra todas las ventanas de incógnito y abre una nueva; eso borra a la vez la cookie del plugin y el país recordado. Con Sensors, elige la ubicación antes de escribir la dirección de la web.

## Desinstalar

Desactivar el plugin no borra nada.

Al borrarlo (Desinstalar), el interruptor **Borrar los datos al desinstalar** de la pestaña General decide:

- **Apagado** (es el valor por defecto): se conserva la opción `sjb_wp_cookies` de la base de datos, con los ajustes y los textos de todos los idiomas.
- **Encendido:** se borra esa opción. No se borra ninguna página, ni la propiedad de Analytics, ni el contenedor de Tag Manager.

En los dos casos, las cookies `sjb_wp_cookies` que ya están en los navegadores se quedan hasta que caducan. No hay forma de borrarlas desde el servidor.

Daniel "Cancrexo" Prol · Licencia [GPL v2 o posterior](https://www.gnu.org/licenses/gpl-2.0.html) · Cambios en [CHANGELOG.md](CHANGELOG.md).
