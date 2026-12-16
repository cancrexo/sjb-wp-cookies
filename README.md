# SJB WP Cookies

Plugin privado (no se publica) para poner el banner de cookies y cargar Google Tag Manager solo cuando toca. Versión 1.5.0. Esta guía es para instalarlo y dejarlo funcionando en cada web.

## Qué hace

Muestra un banner de cookies propio y guarda lo que elige el visitante. Antes de cargar nada de Google envía el Consent Mode v2: la orden con la que se dice a las etiquetas de Google si pueden usar cookies de analítica y de anuncios. Google Tag Manager (el sitio donde se pegan esas etiquetas) solo se carga si el visitante acepta la analítica o el marketing. Al aceptar, rechazar o guardar, se escribe la cookie y se recarga la página: a partir de ahí cada visita obedece esa elección. Si el visitante rechaza, se borran las cookies de Google. No bloquea píxeles pegados fuera de Tag Manager, ni vídeos de YouTube, ni mapas de Google. Si WooCommerce está activo, escribe además los eventos de tienda para Analytics 4 (listados, ficha, carrito y compra). Están pensados para el tema The7: con otro tema el plugin los escribe igual y el administrador avisa. El detalle está en [Google Tag Manager en una tienda](#google-tag-manager-en-una-tienda).

Sin un ID de contenedor válido el plugin no pinta el banner ni carga Tag Manager. Si WooCommerce está activo, los eventos de tienda sí se anotan en la página, pero sin Tag Manager no salen hacia Analytics. El contenedor es el recipiente de Tag Manager de esa web; su ID empieza por `GTM-`.

## Requisitos

- WordPress 6.0 o superior.
- PHP 8.3 o superior.
- Polylang es opcional. Sin él hay un solo texto por campo. Con él, los textos se editan por idioma.
- WooCommerce es opcional. Si está activo, el plugin envía los eventos de tienda para Analytics 4, pensados para el tema The7. Ver [Qué hace](#qué-hace).

## Instalación

1. Sube por SFTP la carpeta entera del plugin, con `vendor/` incluido. En el servidor no hace falta ejecutar Composer: esa carpeta ya trae el cargador de clases. Si actualizas desde la 1.0.0, borra además el fichero pais.php de la carpeta del plugin: ya no se usa.
2. Este plugin sustituye a GDPR Cookie Compliance (Moove) y a sjb-rgpd-gtm, y no migra nada de ellos: desactívalos antes de activarlo. No hace falta borrarlos; así puedes volver atrás si algo falla.
3. En una web sin tienda que use GTM4WP, desactívalo también: allí solo cargaba el contenedor, y eso lo hace ahora este plugin. Si el código de Tag Manager está pegado a mano (en las opciones del tema, en un plugin de insertar código en la cabecera o en header.php), quítalo: si no, Tag Manager se carga dos veces, una de ellas sin pedir permiso.
4. En una tienda, desinstala GTM4WP antes de activar este plugin. Los eventos de tienda los envía ahora este plugin; si GTM4WP siguiera enviando los suyos, se duplicarían. El contenedor se importa como se explica en [Google Tag Manager en una tienda](#google-tag-manager-en-una-tienda). Si GTM4WP se queda instalado, la pestaña Estado avisa cuando su contenedor no está en Off o cuando su Consent Mode sigue activo.
5. Activa **SJB WP Cookies** y abre **Ajustes → SJB WP Cookies**. También hay un enlace **Ajustes** en la fila del plugin, en la lista de plugins.

Si Site Kit está activo, la pestaña Estado avisa de que compruebes que no inserta él las etiquetas de Analytics ni de Tag Manager. No hace falta desactivarlo si no las inserta.

## Configuración del plugin

La pantalla está en **Ajustes → SJB WP Cookies** (`options-general.php?page=sjb-wp-cookies`). Tiene cuatro pestañas: General, Banner, Categorías y Estado. Cada pestaña (salvo Estado) es un formulario. Al guardar, la página no se recarga; si el JavaScript fallara, el formulario se envía a la manera antigua de WordPress.

Un campo de texto vacío no se rellena solo: en gris se ve el texto de ejemplo, y en la web sale ese texto, traducido al idioma de la página. Si escribes algo, sale lo que escribes. El gris no se guarda.

### General

| Campo | Para qué sirve | Por defecto |
|---|---|---|
| **ID del contenedor** | El ID del contenedor de Tag Manager. Tiene que ser `GTM-` seguido de letras o números (`GTM-XXXXXXX`). Al escribir se ve en mayúsculas y se guarda en mayúsculas. Si está vacío, no se carga Tag Manager y no se muestra el banner. Si el formato no vale, el navegador avisa y no deja guardar. | Vacío |
| **Página de la política de cookies** | La página a la que enlaza `[sjb_cookies_politica]`. Un shortcode es un texto entre corchetes que WordPress sustituye por otra cosa; este se sustituye por el enlace a la política. El desplegable incluye **— Ninguna —**. Sin página elegida, ese shortcode no pinta nada. Con Polylang se elige una sola vez, en el idioma principal; el detalle está en [Idiomas](#idiomas). | Ninguna |
| **Versión de la política** | Número entero, como mínimo 1. Es el número de versión de la política, no el del plugin. Si lo subes, la cookie antigua deja de valer y todos los visitantes vuelven a ver el banner. | `1` |
| **Duración de la elección (meses)** | Cuántos meses se recuerda la elección. De 1 a 24. Cada mes cuenta como 30 días (12 meses son 360 días). | `12` |
| **Carga diferida** | Cuándo se inserta Tag Manager, una vez decidido que toca cargarlo. **Cuando el navegador queda libre, tras cargar la página** (`idle`): después de que la página haya cargado, en un hueco libre del navegador, como mucho a los 2 segundos. **A la primera interacción** (`interaccion`): al primer desplazamiento, clic, tecla o toque, o a los 5 segundos si no hay ninguno. | Cuando el navegador queda libre, tras cargar la página |
| **Borrar los datos al desinstalar** | Interruptor apagado: al borrar el plugin se conservan los ajustes, por si se vuelve a instalar. Encendido: se borra la opción con todos los ajustes y los textos de todos los idiomas. Las cookies que ya tienen los visitantes no se pueden borrar desde aquí: caducan solas. Desactivar el plugin no borra nada; el interruptor solo se mira al desinstalar (borrar) el plugin. | Apagado |
| **Datos para la política de cookies** | Sección de la pestaña. Estos datos solo se usan para generar el texto de la política. No se traducen: valen para todos los idiomas. | — |
| **Titular de la web** | Nombre o razón social del titular. | Vacío |
| **CIF o NIF** | CIF o NIF del titular. | Vacío |
| **Domicilio** | Domicilio social del titular. | Vacío |
| **Email de contacto** | Email que aparece en la política. Si el formato no vale, el navegador avisa y no deja guardar. | Vacío |
| **ID de Analytics** | Formato `G-` y 10 caracteres, como `G-XXXXXXXXXX`. Al escribir se ve en mayúsculas. Si está vacío, en el texto de la política la cookie sale como `_ga_…`. Si el formato no vale, el navegador avisa y no deja guardar. También rellena el campo de la descarga del contenedor, en la pestaña Estado. | Vacío |
| **Tabla de cookies en el móvil** | Sección al final de la pestaña, después de los datos de la política. Aquí se activan las fichas y se elige el ancho. | — |
| **Ver la tabla de cookies como fichas en el móvil** | En pantallas estrechas cada cookie se ve como una ficha, con el nombre de cada columna delante del dato. Solo afecta a tablas con la clase `sjb-cookies-tabla`. | Encendido |
| **Ancho máximo para las fichas (px)** | Por debajo de este ancho de pantalla, o igual, la tabla se ve como fichas. De 320 a 1440. El campo solo se muestra con el interruptor anterior encendido. | `767` |

### Banner

| Campo | Para qué sirve | Por defecto |
|---|---|---|
| **Título** | Título de la primera capa del banner. | Vacío. Ejemplo: «Usamos cookies» |
| **Mensaje** | Texto del banner. Admite enlaces, negrita, cursiva y saltos de línea. Tiene que incluir el shortcode `[sjb_cookies_politica]` en el punto donde debe salir el enlace a la política: no se añade solo, y la AEPD (Agencia Española de Protección de Datos) exige ese enlace. Si escribes un mensaje y no lleva el shortcode, sale una ventana de confirmación antes de guardar; Cancelar no guarda. Un mensaje vacío no pide confirmación, porque el ejemplo ya lleva el shortcode. En el banner solo se ejecuta este shortcode: otro shortcode pegado en el mensaje se queda como texto. | Vacío. El ejemplo es: «Usamos cookies propias y de terceros para analizar cómo se usa la web. Puedes aceptarlas, rechazarlas o elegir cuáles permites. [sjb_cookies_politica texto="Consulta nuestra política de cookies."]» |
| **Botón Aceptar** | Texto del botón que acepta las categorías activas. | Vacío. Ejemplo: «Aceptar» |
| **Botón Rechazar** | Texto del botón que las rechaza. | Vacío. Ejemplo: «Rechazar» |
| **Botón Configurar** | Texto del botón que abre la ventana de categorías. | Vacío. Ejemplo: «Configurar» |
| **Título** | Título de la ventana de configuración. Sección «Textos de la ventana de configuración». | Vacío. Ejemplo: «Configuración de cookies» |
| **Botón Guardar** | Texto del botón que guarda lo marcado en esa ventana. Sección «Textos de la ventana de configuración». | Vacío. Ejemplo: «Guardar» |
| **Botón Aceptar todo** | Texto del botón que acepta las categorías activas. Sección «Textos de la ventana de configuración». | Vacío. Ejemplo: «Aceptar todo» |
| **Botón Rechazar todo** | Texto del botón que las rechaza. Sección «Textos de la ventana de configuración». | Vacío. Ejemplo: «Rechazar todo» |
| **Texto «Siempre activa»** | Sale junto a las cookies necesarias. Sección «Textos de la ventana de configuración». | Vacío. Ejemplo: «Siempre activa» |
| **Posición del aviso** | **Barra arriba**: la página sigue visible. **Ventana en el centro**: con un fondo semitransparente. **Barra abajo**: la página sigue visible. | Barra abajo |
| **Botón flotante** | Muestra abajo un botón redondo, con un icono de cookie, para volver a abrir la configuración. Al pasar el ratón por encima muestra «Configurar cookies». Solo aparece cuando el visitante ya ha elegido. No sale al imprimir. Si ya hay un enlace «Configurar cookies» en el pie o en el menú, no hace falta. En una web donde ya se guardaron los ajustes antes de la versión que lo enciende por defecto, se queda como estaba: actívalo a mano. | Encendido |
| **Posición del botón flotante** | **Abajo a la izquierda**, **Abajo en el centro** o **Abajo a la derecha**. Solo importa si el interruptor anterior está encendido, y en esta pantalla el campo solo se muestra cuando ese interruptor está activado. Abajo a la izquierda por defecto, porque a la derecha suele estar el botón de WhatsApp o del chat. | Abajo a la izquierda |

Los tres botones de la primera capa (**Aceptar**, **Rechazar** y **Configurar**) hacen lo que dicen y recargan la página, salvo **Configurar**, que solo abre la ventana. En la ventana, **Guardar** escribe lo que esté marcado, **Aceptar todo** acepta las categorías activas y **Rechazar todo** las rechaza. Los tres recargan.

### Categorías

Cada categoría va en su propia sección, con el nombre de la categoría como título, y su descripción justo debajo. Necesarias y analítica no se pueden quitar. Marketing y preferencias son interruptores: apagados, esa categoría no sale en el banner.

| Campo | Para qué sirve | Por defecto |
|---|---|---|
| **Necesarias** | Siempre activa: el visitante no puede desactivarla. No se guarda; es un texto fijo. | Siempre aceptada |
| **Descripción de las necesarias** | Texto que ve el visitante bajo esa categoría. Admite enlaces, negrita, cursiva y saltos de línea. | Vacío (sale el texto de ejemplo) |
| **Analítica** | Siempre se muestra en el banner: el visitante decide si la acepta. No se guarda; es un texto fijo. | Visible, la decide el visitante |
| **Descripción de la analítica** | Igual, para la analítica. | Vacío |
| **Marketing** | Si se activa, el visitante puede aceptar o rechazar las señales de anuncios (`ad_storage`, `ad_user_data` y `ad_personalization`). Apagado: esas señales quedan siempre denegadas. | Apagado |
| **Descripción del marketing** | Igual, para el marketing. Solo se ve en el banner si el interruptor está encendido. En esta pantalla, el campo solo se muestra cuando el interruptor de Marketing está activado. | Vacío |
| **Preferencias** | Si se activa, el visitante puede aceptar o rechazar la señal de personalización (`personalization_storage`). Apagado: esas señales quedan siempre denegadas. | Apagado |
| **Descripción de las preferencias** | Igual, para las preferencias. Solo se ve en el banner si el interruptor está encendido. En esta pantalla, el campo solo se muestra cuando el interruptor de Preferencias está activado. | Vacío |

Textos de ejemplo, en español (en una página en inglés salen los de la traducción incluida):

- Necesarias: «Permiten que el sitio funcione y no se pueden desactivar.»
- Analítica: «Google Analytics mide las visitas para saber cómo se usa el sitio.»
- Marketing: «Sirven para mostrar anuncios y medir campañas.»
- Preferencias: «Recuerdan opciones del sitio, como el idioma.»

Tag Manager se carga si está aceptada la analítica **o** el marketing. Con los dos interruptores apagados, que es lo normal, basta con que el visitante acepte la analítica. Una categoría apagada se guarda siempre como rechazada, aunque pulse **Aceptar**.

### Estado

No guarda los ajustes. Sirve para ver si la web está lista y para descargar el contenedor de Tag Manager.

- **Contenedor.** El ID en uso, o un aviso si no hay ninguno con el formato `GTM-XXXXXXX`.
- **Contenedor de Tag Manager para importar.** Descarga el JSON para importarlo en Tag Manager.
  - **Tipo de web.** **Tienda** o **WordPress (sin tienda)**. Viene en Tienda si WooCommerce está activo.
  - **ID de Analytics (opcional).** Sale relleno con el de la pestaña General. Formato `G-` y 10 letras o números, como `G-XXXXXXXXXX`. Si lo dejas vacío, el JSON se descarga con `G-XXXXXXXXXX` y ese valor se escribe después en la variable «ID Analytics» de Tag Manager. Si el formato no vale, el navegador avisa y no se descarga. Al escribir se ve en mayúsculas. Lo que escribas aquí solo entra en el JSON de esta descarga: el ID que se guarda es el de la pestaña General.
  - Botón **Descargar JSON**.
- **Página de la política de cookies.** Un enlace a la página elegida, o un aviso si falta. Con Polylang, una línea por idioma (ver [Idiomas](#idiomas)). Debajo de cada página cuyo idioma tiene texto, el botón **Insertar el texto de la política**. El detalle está en [Insertar el texto de la política de cookies](#insertar-el-texto-de-la-política-de-cookies).
- **Conflictos.** «Sin conflictos detectados.», o uno o varios de estos avisos, con el texto del plugin:
  - «GTM4WP tiene el contenedor activado. Pon la colocación del código en Off: el contenedor lo carga este plugin.»
  - «GTM4WP tiene su Consent Mode activo. Desactívalo: el consentimiento lo gestiona este plugin.» El Consent Mode es la orden a Google que se explica en [Qué hace](#qué-hace).
  - «Site Kit está activo: comprueba que no inserta las etiquetas de Analytics ni de Tag Manager.»
  - «WooCommerce está activo y el tema no es The7. Los eventos de tienda de este plugin están pensados para las plantillas de The7: comprueba que los listados, la ficha, el carrito y la caja envían bien los eventos.»
  - «La atribución de pedidos de WooCommerce está activada e instala las cookies sbjs_… sin pedir consentimiento. Desactívala en WooCommerce → Ajustes → Avanzado → Características.» Esa ruta es un enlace a la pantalla de WooCommerce.
- **Recordatorio.** El contenedor de Tag Manager no debe tener etiquetas de Consent Mode ni de banner de cookies: el consentimiento lo gestiona este plugin.

Si hay un aviso, también sale en el resto del escritorio, con el texto «SJB WP Cookies ha detectado avisos de configuración.», para quien pueda gestionar las opciones. En esta misma pantalla no se repite: aquí está la lista.

## Cambiar el color o el aspecto

El aspecto del banner está en `assets/css/banner.css`. El color no se elige en los ajustes: sale de las variables de esa hoja.

Para cambiar el color en una web, añade en el CSS del tema (o en **Apariencia → Personalizar → CSS adicional**) una línea como esta:

```css
:root { --sjb-cookies-acento: #8a1c2b; }
```

Variables de `:root` en `banner.css`:

| Variable | Qué controla | Por defecto |
|---|---|---|
| `--sjb-cookies-acento` | Color de acento. También es el fondo de los botones Aceptar y Rechazar de la barra. | `#0c4da2` |
| `--sjb-cookies-barra-fondo` | Fondo de la barra de arriba o de abajo y color de los botones al pasar el ratón | `#202020` |
| `--sjb-cookies-barra-texto` | Texto, enlace, borde y botón Configurar de la barra | `#fff` |
| `--sjb-cookies-fondo` | Fondo de la ventana del centro, de la de configuración y de los botones de la ventana del centro | `#fff` |
| `--sjb-cookies-texto` | Texto de esas ventanas | `#1d2327` |
| `--sjb-cookies-borde` | Borde de la ventana del centro y de la de configuración | `#c3c4c7` |
| `--sjb-cookies-radio` | Redondeo de las esquinas | `4px` |
| `--sjb-cookies-sombra` | Sombra de la ventana del centro, de la de configuración y del botón flotante | `0 8px 28px rgba(0, 0, 0, 0.18)` |

La barra de arriba o de abajo es oscura, y la ventana del centro y la de configuración, claras. `--sjb-cookies-fondo` y `--sjb-cookies-texto` se refieren a esas ventanas y a los botones de la ventana del centro.

El acento se usa en los enlaces, el borde de los botones al pasar el ratón, el contorno del foco, los interruptores encendidos, el botón flotante y el fondo de los botones Aceptar y Rechazar de la barra.

## Idiomas

Los textos de origen están en español. Van incluidas la traducción al inglés (`languages/sjb-wp-cookies-en_US`) y la traducción al gallego (`languages/sjb-wp-cookies-gl_ES`). El idioma de la página elige qué traducción ve el visitante, con el sistema normal de traducciones de WordPress.

Sin Polylang hay un texto por campo, el de la pestaña correspondiente.

Con Polylang:

1. Elige el idioma en la barra superior del administrador. Un aviso indica «Textos del idioma: …». Los textos que guardes se guardan para ese idioma.
2. El idioma principal usa los campos normales. Cada idioma extra se guarda aparte, dentro de los ajustes, y no en **Idiomas → Traducciones de cadenas**.
3. Con **Todos los idiomas** los campos de texto salen desactivados y aparece el aviso «Estás viendo todos los idiomas. Elige un idioma en la barra superior para editar los textos.». Guardar en esa vista no borra los textos. El resto de campos (el contenedor, los números, los interruptores, la posición del aviso y la del botón flotante) sí se pueden guardar.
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

## La cookie

- **Nombre:** `sjb_wp_cookies`. No existe hasta que el visitante elige.
- **Qué guarda:** un JSON (un texto con los datos nombrados) con tres datos. `v` es la versión de la política en el momento de elegir. `f` es la fecha y la hora de la elección. `c` es la elección: `analitica`, `marketing` y `preferencias`, con `1` (aceptada) o `0` (rechazada). Las necesarias no van en la cookie: van siempre aceptadas. Una categoría apagada en los ajustes se guarda como `0`.
- **Cuánto dura:** los meses de la pestaña General, a 30 días por mes. Con el valor por defecto, 360 días. Vale para todo el sitio (`path=/`). `SameSite=Lax`: el navegador la envía al entrar pinchando un enlace normal, y no la envía en cargas ocultas hechas desde otra web. Si la web va por https, lleva además `Secure`: solo viaja por una conexión cifrada.
- **La versión de la política la invalida.** Si `v` no coincide con la versión actual, la cookie se ignora y vuelve a salir el banner. También vuelve a salir cuando caduca.
- **Al rechazar.** Al rechazar se avisa antes a Google de que retira el permiso (para que no vuelva a escribir sus cookies). Si se rechaza la analítica se borran las cookies de Google Analytics (`_ga`, `_ga_…` y similares) y, si se rechaza el marketing, las de anuncios (`_gcl_…`). En cada carga de página, las cookies de Google de una categoría no aceptada se borran si quedan.

PHP no lee esta cookie. Así la página se puede cachear: la decisión se toma en el navegador.

## Insertar el texto de la política de cookies

En la pestaña Estado, debajo de la página de la política de cada idioma, el botón **Insertar el texto de la política** escribe en esa página un texto de partida. Lleva los datos de la sección «Datos para la política de cookies» (titular, CIF o NIF, domicilio y email) y los de la web: el dominio, el enlace a la página de privacidad (Ajustes → Privacidad), el enlace para abrir la ventana de configuración, los meses de la elección, el nombre de la cookie de Analytics (si hay ID) y los textos de los botones. El ID de Analytics es opcional: si falta, la cookie sale como `_ga_…`.

Hace falta que estén rellenos el titular, el CIF o NIF, el domicilio y el email, y que WordPress tenga una página de privacidad. Si falta algo, en vez del botón la pestaña Estado lista lo que falta, con enlaces a General y a Privacidad.

Hay texto para español, gallego e inglés. El idioma sale de la página: con Polylang, el de cada traducción; sin Polylang, el de la web. Si un idioma no tiene texto, en vez del botón se lee «No hay texto de la política para este idioma». Si con Polylang un idioma no tiene la página traducida, no hay botón: se sigue enlazando la página original.

Si la página ya tiene texto, sale una ventana de confirmación. Al aceptar, el texto nuevo sustituye al anterior. El texto anterior queda en una revisión solo si la web tiene las revisiones activadas: se puede recuperar desde el historial de la página. Si no, se pierde, y la confirmación lo avisa. El título y el estado de la página no cambian. Después el texto se edita en la propia página.

Según el editor de esa página:

- **Editor de bloques (Gutenberg).** Se insertan los bloques del texto.
- **Editor clásico o WPBakery.** Se inserta el mismo texto en HTML, sin los comentarios de bloque.
- **Elementor.** No se inserta nada. Hay que pegar el texto a mano en un widget de texto. El aviso dice: «Esta página está hecha con Elementor. Pega el texto a mano en un widget de texto».

Antes de publicar, revisa la tabla de cookies: el texto incluye las del plugin, las de WordPress y las de Google Analytics, y las de Polylang, WooCommerce o marketing solo si esa web las usa. Puede haber otras de plugins o servicios que el texto no conoce. El método para sacarlas está en [Tabla de cookies de la política, con ayuda de una IA](#tabla-de-cookies-de-la-política-con-ayuda-de-una-ia).

En el móvil, la tabla de cookies se ve como fichas: el nombre de cada columna sale delante del dato. Se activan y se ajustan en la pestaña General, sección «Tabla de cookies en el móvil». Lo hace la clase `sjb-cookies-tabla`, que el texto ya trae. En una página insertada antes de esta versión, o en una tabla propia, esa clase se añade en el editor, en **Avanzado → Clases CSS adicionales**.

## Texto de la política de cookies

El botón de la pestaña Estado puede dejar un texto de partida, como se explica en [Insertar el texto de la política de cookies](#insertar-el-texto-de-la-política-de-cookies). Cada web lo revisa en su página. Antes de dar una web por migrada, comprueba que su texto cumple esta lista.

- [ ] **Google Analytics, nombrado.** Dice que las cookies de analítica las pone Google Analytics (Google), no solo «cookies de analítica». El banner también lo dice.
- [ ] **Cookies de Analytics y su duración.** Aparecen `_ga` y `_ga_…` (2 años), y `_gid` solo si aparece en la lista de cookies del navegador. Son datos de Google: comprueba en su documentación que siguen siendo esos antes de publicar. Las de anuncios (`_gcl_…`) solo se mencionan si en esa web está activado «Marketing».
- [ ] **Tabla sacada del navegador.** La tabla de cookies de la política debe salir de la lista real del navegador, como se explica en [Tabla de cookies de la política, con ayuda de una IA](#tabla-de-cookies-de-la-política-con-ayuda-de-una-ia).
- [ ] **La cookie del propio plugin.** Aparece `sjb_wp_cookies`: guarda lo que ha elegido el visitante, es técnica y dura, por defecto, 12 meses (360 días, porque cada mes cuenta como 30).
- [ ] **Cómo cambiar de opinión.** Explica que se hace con el botón flotante o con el enlace «Configurar cookies», y que al rechazar se borran las cookies de Google que ya tuviera el visitante.
- [ ] **Nada del plugin anterior.** Sin menciones a su banner ni a sus cookies (por ejemplo `moove_gdpr_popup`).
- [ ] **Nada que ya no sea verdad.** Por ejemplo, que la analítica dependa del país del visitante: ahora se pide permiso a todos, así que «las cookies de analítica solo se instalan cuando las aceptas» es cierto siempre.
- [ ] **Fecha de última actualización,** al día.

Esta lista es orientativa y no sustituye el asesoramiento legal: si la política la redacta un abogado, pásale estos puntos.

## Tabla de cookies de la política, con ayuda de una IA

La tabla de cookies de la política no la genera este plugin: solo conoce sus cookies, las de Google, las de WooCommerce y las de Polylang; no las del tema ni las de otros plugins, así que cada web la pide a una IA. Una IA a la que solo se le da la dirección de la web no ve las cookies reales (las pone el navegador al aceptar el banner y al navegar), así que hay que darle la lista de cookies del navegador y pedirle que no invente ninguna. El resultado hay que revisarlo, y no sustituye el asesoramiento legal.

Para sacar la lista de cookies del navegador:

1. Abre una ventana de incógnito nueva y entra en la web.
2. En el banner, pulsa **Aceptar**, para que se instalen todas.
3. Navega como un visitante: la portada, un listado, una ficha y, si hay tienda, añade un producto al carrito, abre el carrito y la página de finalizar compra.
4. Pulsa F12. En Chrome, la pestaña **Aplicación** (en inglés, **Application**), **Almacenamiento → Cookies** y la web. En Firefox, la pestaña **Almacenamiento** (en inglés, **Storage**) y **Cookies**.
5. Selecciona todas las filas de la tabla, cópialas (Ctrl+C) y guárdalas en un texto. Las columnas que interesan son el nombre, el dominio, la caducidad y el valor.
6. Repite con otras páginas si la web tiene más funciones, por ejemplo un mapa o un vídeo.

Pega este texto en la IA. Los huecos entre corchetes se sustituyen por la dirección de la web, por la lista que acabas de guardar y por el ejemplo de tabla de abajo.

```text
Eres un asistente que ayuda a redactar la tabla de cookies de la política de cookies de una web española.

Datos:
- Dirección de la web: [PEGAR AQUÍ LA URL]
- La web usa el plugin de cookies SJB WP Cookies, con estas categorías: Necesarias, Preferencias, Analítica y Marketing.
- Lista de cookies que he sacado del navegador (nombre, dominio, caducidad y valor): [PEGAR AQUÍ LA LISTA]

Tarea: clasifica cada cookie de mi lista y devuélveme una tabla HTML con el mismo formato y estilo de texto que este ejemplo: [PEGAR AQUÍ EL EJEMPLO DE TABLA]

Reglas:
1. Usa solo las cookies de mi lista. No inventes ni añadas ninguna. Si no reconoces una cookie, ponla en un grupo «Sin clasificar» y dímelo al final.
2. Agrupa por categoría, en este orden: Necesarias, Preferencias, Analítica y Marketing. Cada grupo lleva una fila de cabecera con el nombre de la categoría y una frase sobre el consentimiento: Necesarias, «No necesitan tu consentimiento»; Preferencias, «Según el caso, pueden no necesitar tu consentimiento»; Analítica y Marketing, «Necesitan tu consentimiento». No pongas grupos vacíos.
3. Columnas: Cookie, Proveedor y gestión, Finalidad y Duración.
4. Proveedor y gestión: empieza por «Propia» o «De terceros», dice qué plugin, tema o servicio la pone y en qué dominio se almacena.
5. Finalidad: empieza por el tipo (Técnica, Preferencias, Analítica o Publicidad), explica en lenguaje claro qué hace y termina diciendo cuándo se instala.
6. Duración: la que figura en mi lista, escrita en español (sesión, días, meses o años).
7. Si dudas de la finalidad o de la duración de alguna cookie, no la inventes: dímelo en una lista aparte, después de la tabla.
8. Entrégame solo el código HTML de la tabla y, después, la lista de dudas.
```

Este es el ejemplo de tabla. Se pega tal cual en el hueco del prompt: la IA lo usa como modelo de formato y de estilo.

```html
<table>
  <thead>
    <tr>
      <th scope="col">Cookie</th>
      <th scope="col">Proveedor y gestión</th>
      <th scope="col">Finalidad</th>
      <th scope="col">Duración</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <th colspan="4" scope="colgroup">Necesarias · No necesitan tu consentimiento</th>
    </tr>
    <tr>
      <td><code>sjb_wp_cookies</code></td>
      <td>Propia. Banner de cookies de esta web. Se almacena bajo el dominio ejemplo.com.</td>
      <td>Técnica: guarda lo que has elegido en el banner para no volver a preguntarte. Se instala al elegir una opción en el banner.</td>
      <td>12 meses</td>
    </tr>
    <tr>
      <td><code>woocommerce_items_in_cart</code></td>
      <td>Propia. Tienda de esta web (WooCommerce). Se almacena bajo el dominio ejemplo.com.</td>
      <td>Técnica: indica si hay productos en el carrito (valor 1) para mostrar el contador y mantener su contenido. Se instala al añadir un producto al carrito.</td>
      <td>Sesión</td>
    </tr>
    <tr>
      <th colspan="4" scope="colgroup">Analítica · Necesitan tu consentimiento</th>
    </tr>
    <tr>
      <td><code>_ga</code></td>
      <td>De terceros. Google Analytics (Google). Se almacena bajo el dominio ejemplo.com, pero la gestiona Google.</td>
      <td>Analítica: distingue a los visitantes para contar las visitas y saber cómo se usa la web. Solo se instala si aceptas la analítica.</td>
      <td>2 años</td>
    </tr>
    <tr>
      <td><code>_ga_…</code></td>
      <td>De terceros. Google Analytics (Google). Se almacena bajo el dominio ejemplo.com, pero la gestiona Google.</td>
      <td>Analítica: mantiene el estado de la sesión de visita en Google Analytics. Solo se instala si aceptas la analítica.</td>
      <td>2 años</td>
    </tr>
  </tbody>
</table>
```

Antes de publicar la tabla:

- La IA puede equivocarse o confundir cookies parecidas: revisa cada fila contra la lista del navegador.
- Las cookies de terceros cambian con el tiempo, y las de Google conviene contrastarlas con su documentación antes de publicar.
- La lista del navegador también sirve para la lista de comprobación de [Texto de la política de cookies](#texto-de-la-política-de-cookies): nada del plugin anterior ni de servicios que ya no se usen.

## Google Analytics 4

El ID de medición (`G-…`) no se guarda en el plugin. Se pone dentro de Tag Manager, en el paso siguiente, o al descargar el JSON desde la pestaña Estado. Aquí solo se crea la propiedad y se copia ese ID.

1. En Google Analytics, entra en **Administrar → Crear → Propiedad** y crea la propiedad de esa web.
2. Crea un flujo de datos web (un flujo de datos es el sitio concreto del que Analytics recoge las visitas) y copia el **ID de medición**, el que empieza por `G-`.
3. La dirección web que pide el flujo es solo informativa: no decide en qué páginas se mide nada. La medición la hace la etiqueta que se publica en Tag Manager.

## Google Tag Manager en una web sin tienda

Una etiqueta es el trozo que mide (aquí, el de Google Analytics). El contenedor es donde vive esa etiqueta.

El JSON se puede descargar ya con el ID de Analytics dentro desde **Ajustes → SJB WP Cookies → Estado**, eligiendo **WordPress (sin tienda)**. Importarlo a mano desde `gtm/base.json`, como en los pasos de abajo, sigue valiendo.

1. Crea un contenedor de tipo web, o usa el que ya tenga la web. Copia su ID (`GTM-…`) y pégalo en la pestaña General del plugin. El `GTM-XXXXXXX` que viene dentro de `gtm/base.json` es un hueco de ejemplo: no lo copies al plugin.
2. Importa el fichero `gtm/base.json` de la carpeta del plugin (bájalo al ordenador si hace falta). En Tag Manager: **Administrador → Importar contenedor** → elige el fichero → espacio de trabajo existente → **Sobrescribir**.

   > **Sobrescribir** deja ese espacio de trabajo exactamente como el fichero: la variable «ID Analytics» y la etiqueta «Google tag», que se dispara en todas las páginas y solo si la analítica está permitida. Las etiquetas viejas de Consent Mode, de banners o de Google desaparecen. Con **Combinar** se sumarían a lo que ya hubiera, y habría que borrar antes a mano la etiqueta de Google antigua.

3. En **Variables**, abre la constante **ID Analytics** y cambia `G-XXXXXXXXXX` por el ID de medición real. Si ya lo pusiste al descargar el JSON desde Estado, este paso ya está hecho.
4. **Enviar → Publicar.**

> La Vista previa de Tag Manager funciona sin publicar y engaña: enseña lo que está en edición. Una visita normal solo usa lo publicado. Si el contenedor se publicó vacío, la etiqueta de Google no se carga aunque la Vista previa diga que sí.

## Google Tag Manager en una tienda

En una tienda el contenedor es el de `gtm/tienda.json`. Lleva lo de una web sin tienda (la variable «ID Analytics» y la etiqueta «Google tag», en todas las páginas y solo si la analítica está permitida) y, además, la etiqueta «GA4 - Eventos tienda», el activador «Eventos tienda» y la variable «Event».

Los eventos se anotan en el dataLayer: la lista de la página que Tag Manager lee. Solo se envían a Analytics si la analítica está permitida. Si el visitante no la ha aceptado, se quedan en la página y no salen hacia Google.

1. Desinstala GTM4WP antes de activar este plugin, como en la [instalación](#instalación). Los eventos de tienda los envía este plugin. Si GTM4WP se queda instalado y también los envía, se duplican: no debe enviar los suyos. La pestaña Estado avisa si su contenedor no está en Off o si su Consent Mode sigue activo.
2. Desactiva la «Atribución de pedidos» en WooCommerce → Ajustes → Avanzado → Características. Instala las cookies sbjs_… sin pedir consentimiento, y GA4 ya da el origen de las compras con el evento purchase. La pestaña Estado avisa si sigue activada.
3. Descarga el JSON de tienda desde **Ajustes → SJB WP Cookies → Estado** (opción **Tienda**), o usa el fichero `gtm/tienda.json` de la carpeta del plugin. En Tag Manager: **Administrador → Importar contenedor** → elige el fichero → espacio de trabajo existente → **Sobrescribir**.

   > **Sobrescribir** deja ese espacio de trabajo exactamente como el fichero y borra todo lo que no esté en él: etiquetas de Google Ads, de Meta y cualquier otra. Antes, exporta el contenedor actual como copia de seguridad. Si tiene otras etiquetas que haya que conservar, recréalas después de importar, o usa **Combinar** en lugar de Sobrescribir. No importes `gtm/base.json` con Sobrescribir en una tienda: ese fichero no trae los eventos de venta.

4. Si no pusiste el `G-…` al descargar, en **Variables** abre la constante **ID Analytics** y cambia `G-XXXXXXXXXX` por el ID de medición real.
5. **Enviar → Publicar.** La Vista previa sin publicar engaña, igual que en [una web sin tienda](#google-tag-manager-en-una-web-sin-tienda).

| Evento | Cuándo sale |
|---|---|
| `view_item_list` | Al ver un listado de productos: la tienda, una categoría, relacionados, «También te recomendamos» o ventas cruzadas. |
| `select_item` | Al hacer clic en un producto de un listado. |
| `view_item` | Al abrir la ficha de un producto. |
| `add_to_cart` | Al añadir un producto al carrito. En el carrito de bloques, también al subir la cantidad. |
| `remove_from_cart` | Al quitar un producto del carrito clásico, del mini-carrito o del carrito de bloques. En el de bloques, también al bajar la cantidad. |
| `view_cart` | Al abrir la página del carrito, si tiene productos. |
| `begin_checkout` | Al abrir la página de finalizar compra, si el carrito tiene productos. No sale en la página de pedido recibido ni al pagar un pedido ya hecho. |
| `add_shipping_info` | En finalizar compra, al elegir el envío, o al pulsar «Realizar pedido» si no se había cambiado. Una vez en cada carga de esa página. |
| `add_payment_info` | En finalizar compra, al elegir el pago, o al pulsar «Realizar pedido» si no se había cambiado. Una vez en cada carga de esa página. |
| `purchase` | En la página de pedido recibido, una sola vez por pedido. No se repite al recargar. No sale si el pedido ha fallado o está cancelado; un pedido por transferencia, en espera, sí. |

Esos eventos solo se envían a Analytics si la analítica está permitida.

> En el carrito de bloques, quitar un producto o bajar su cantidad envía `remove_from_cart`, y subirla envía `add_to_cart`. En los dos casos la cantidad del evento es la diferencia. Se detecta solo, sin ningún ajuste. No cubre el mini-carrito de bloques ni la página de finalizar compra de bloques. Un cambio que no haya hecho el visitante en esta página (otra pestaña, o un producto agotado que WooCommerce quita solo) puede enviar un evento igual.

## Cómo comprobar que funciona

Hazlo con el contenedor ya publicado y con un `GTM-…` válido en el plugin.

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
   | `['undefined', false]` | No se carga nada. Es lo correcto antes de elegir o después de rechazar. |

5. En Analytics, abre **Informes → Tiempo real**. La visita aparece en uno o dos minutos, no al instante. Solo entra si la consola dio `['object', true]`.
6. Opcional, para ver el estado del consentimiento con más detalle: [Tag Assistant](https://tagassistant.google.com/). No hace falta para la comprobación de arriba.

Pruebas mínimas, con la etiqueta de Google publicada. El resultado es el de la consola, pasados unos segundos:

- **Sin elegir.** Sale el banner. La consola da `['undefined', false]`.
- **Aceptar.** La página se recarga, el banner desaparece y la consola da `['object', true]`.
- **Rechazar.** En una sesión de incógnito nueva, pulsa Rechazar. La página se recarga, no hay banner y la consola da `['undefined', false]`.
- **Configurar.** En el banner, pulsa Configurar, deja la analítica marcada y pulsa Guardar. La página se recarga y la consola da `['object', true]`. Si desmarcas la analítica y guardas (y el marketing sigue apagado, que es lo normal), da `['undefined', false]`.
- **Cambiar de opinión.** Hace falta una de las tres formas de [volver a abrir la configuración](#volver-a-abrir-la-configuración). Ábrela y rechaza. La página se recarga y la consola da `['undefined', false]`.
- **Cambiar de opinión y rechazar.** En la consola, `document.cookie.includes('_ga')` da `false`.

### Comprobar los eventos de una tienda

Hazlo con la analítica aceptada y con el contenedor de tienda ya importado. Sirve la Vista previa de Tag Manager; una visita normal solo usa lo publicado, como en [una web sin tienda](#google-tag-manager-en-una-web-sin-tienda).

1. En Tag Manager, abre la **Vista previa** del contenedor. Se abre Tag Assistant.
2. En la tienda, recorre un listado, un clic en un producto, la ficha, añadir al carrito, el carrito, finalizar compra (cambiar el envío y el pago, o pulsar «Realizar pedido») y una compra de prueba.
3. En Tag Assistant, cada uno de los diez eventos debe mostrar la etiqueta **GA4 - Eventos tienda** en **Tags Fired** (la lista de etiquetas que se han disparado).
4. En Analytics, abre **DebugView** (la pantalla que enseña al momento los eventos de una visita de prueba). Deben llegar los mismos eventos. `purchase` sale una vez: recarga la página de pedido recibido y no debe repetirse.

En las pruebas, el clic en un producto (`select_item`) y quitar del mini-carrito (`remove_from_cart`) llegaron a Analytics aunque la página se recargara al momento. DebugView puede mostrar el precio de los productos multiplicado por un millón: el valor que envía el plugin es el precio normal, y en las pruebas se vio así en Tag Assistant.

## Lista de comprobación para migrar una web

- [ ] Antes de actualizar a la 1.4.0, mirar en **Ajustes → SJB WP Cookies** si «Color de acento» tiene un color. Si lo tiene, copiarlo al CSS del tema con la línea de [Cambiar el color o el aspecto](#cambiar-el-color-o-el-aspecto), porque tras actualizar vuelve el azul por defecto.
- [ ] Desactivar (sin borrar) el plugin de cookies anterior. Quitar el código de Tag Manager si está pegado a mano. En una web sin tienda, desactivar GTM4WP si lo usa. En una tienda, desinstalar GTM4WP antes de activar este plugin.
- [ ] Activar `sjb-wp-cookies`, poner el `GTM-…` y la página de la política. Subir la versión de la política solo si más adelante cambia el texto legal y hay que volver a preguntar.
- [ ] Revisar el texto de la política de cookies con la lista de [Texto de la política de cookies](#texto-de-la-política-de-cookies). La tabla de cookies se genera con [Tabla de cookies de la política, con ayuda de una IA](#tabla-de-cookies-de-la-política-con-ayuda-de-una-ia).
- [ ] Web sin tienda: en Tag Manager, importar `gtm/base.json` con Sobrescribir, o el JSON descargado desde Estado con la opción «WordPress (sin tienda)». Poner el `G-…` en la variable «ID Analytics» si el fichero aún trae `G-XXXXXXXXXX`, y publicar. El contenedor queda sin etiquetas de Consent Mode ni de banner.
- [ ] Tienda: desinstalar GTM4WP, activar el plugin con el `GTM-…`, descargar el JSON de tienda desde Estado (o usar `gtm/tienda.json`) e importarlo con Sobrescribir después de exportar una copia de seguridad, poner el `G-…` en «ID Analytics» si no se puso al descargar, publicar, y pasar las pruebas de [Comprobar los eventos de una tienda](#comprobar-los-eventos-de-una-tienda), incluida una compra de prueba con DebugView.
- [ ] Pasar estas pruebas:
  - [ ] Sin elegir: sale el banner y no se carga Tag Manager.
  - [ ] Aceptar: la página se recarga y se carga.
  - [ ] Rechazar: se recarga, no hay banner y no se carga.
  - [ ] Cambiar de opinión y rechazar: las cookies `_ga` desaparecen.

## Desinstalar

Desactivar el plugin no borra nada.

Al borrarlo (Desinstalar), el interruptor **Borrar los datos al desinstalar** de la pestaña General decide:

- **Apagado** (es el valor por defecto): se conserva la opción `sjb_wp_cookies` de la base de datos, con los ajustes y los textos de todos los idiomas.
- **Encendido:** se borra esa opción. No se borra ninguna página, ni la propiedad de Analytics, ni el contenedor de Tag Manager.

En los dos casos, las cookies `sjb_wp_cookies` que ya están en los navegadores se quedan hasta que caducan. No hay forma de borrarlas desde el servidor.

Daniel "Cancrexo" Prol · Licencia [GPL v2 o posterior](https://www.gnu.org/licenses/gpl-2.0.html) · Cambios en [CHANGELOG.md](CHANGELOG.md).
