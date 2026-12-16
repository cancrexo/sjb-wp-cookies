# Changelog

Todos los cambios notables de este proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y este proyecto sigue el [versionado semántico](https://semver.org/lang/es/).

## [1.5.0] - 2026-12-11

### Añadido

- En la pestaña General, sección «Datos para la política de cookies»: titular, CIF o NIF, domicilio, email de contacto e ID de Analytics. Sirven para todos los idiomas y solo se usan al generar el texto de la política.
- En la pestaña Estado, el botón «Insertar el texto de la política» escribe en la página de cada idioma el texto del plugin (español, gallego e inglés), con esos datos y los de la web. Si faltan el titular, el CIF, el domicilio, el email o la página de privacidad, no hay botón: Estado lista lo que falta, con enlaces a General y a Privacidad. Si la página ya tiene texto, pide confirmación. El texto anterior queda en una revisión solo si la web tiene las revisiones activadas; si no, se pierde, y la confirmación lo avisa. Con el editor de bloques se insertan los bloques; con el editor clásico o WPBakery, el HTML sin comentarios de bloque; con Elementor no se inserta y se avisa. Hay que revisar la tabla de cookies antes de publicarla.
- La tabla de cookies del texto de la política se adapta al móvil. Se puede desactivar y elegir el ancho en la pestaña General.
- Aviso en Estado y en el escritorio si la atribución de pedidos de WooCommerce está activada, con enlace a su pantalla.

### Cambiado

- El campo «ID de Analytics» de la descarga del contenedor sale relleno con el ID de la pestaña General. Si se deja vacío, el JSON se descarga con G-XXXXXXXXXX.
- Las confirmaciones del escritorio son una ventana propia en lugar de la del navegador.
- La tabla de cookies de las plantillas ya no incluye las cookies sbjs_….

## [1.4.0] - 2026-12-10

### Añadido

- En la pestaña Banner, sección nueva «Textos de la ventana de configuración», para cambiar el título de la ventana y los textos «Aceptar todo», «Rechazar todo» y «Siempre activa»; «Guardar» se mueve a esa sección.
- Las descripciones de las categorías admiten enlaces, negrita, cursiva y saltos de línea, como el mensaje del aviso.
- Traducción al gallego (gl_ES) de todos los textos del plugin.

### Cambiado

- La pestaña Banner va delante de Categorías.
- La barra de arriba y de abajo cambia de aspecto: fondo oscuro, texto blanco de 14px en negrita, botones Aceptar y Rechazar azules en forma de píldora y Configurar con contorno; en ordenador, texto y botones en una fila centrada; en móvil, uno debajo de otro y centrados; el título queda oculto a la vista (sigue para lectores de pantalla).
- El color de acento por defecto pasa de #2271b1 a #0c4da2.
- El fondo que oscurece la página detrás de la ventana de configuración es más oscuro.

### Eliminado

- El ajuste «Color de acento»; el color se cambia desde el CSS del tema con la variable `--sjb-cookies-acento` (ver README). Las webs que tenían un color puesto vuelven al azul por defecto si no se pasa al tema.

## [1.3.0] - 2026-12-10

### Añadido

- En el carrito de bloques de WooCommerce, al quitar un producto o cambiar su cantidad se envían `remove_from_cart` y `add_to_cart` (por la diferencia de cantidad). Se detecta solo, sin ningún ajuste.
- En el README, la sección «Tabla de cookies de la política, con ayuda de una IA» explica cómo sacar la tabla de cookies de la política: copiar la lista real de cookies del navegador, un prompt modelo y una tabla de ejemplo con las columnas Cookie, Proveedor y gestión, Finalidad y Duración.

### Cambiado

- La pantalla de ajustes del banner y de las categorías se ordena en secciones. «Posición» pasa a «Posición del aviso», con opciones más claras (barra arriba, ventana en el centro y barra abajo). Las descripciones de las categorías van junto a cada categoría y las de Marketing y Preferencias, igual que la posición del botón flotante, solo se ven cuando su interruptor está activado. Las posiciones del botón flotante se llaman «Abajo a la izquierda», «Abajo en el centro» y «Abajo a la derecha» (no cambia dónde sale ni lo ya guardado).

## [1.2.0] - 2026-12-09

### Añadido

- Eventos de tienda para Analytics 4, cuando WooCommerce está activo: ver un listado (`view_item_list`), hacer clic en un producto (`select_item`), ver la ficha (`view_item`), añadir al carrito (`add_to_cart`), quitar del carrito (`remove_from_cart`), ver el carrito (`view_cart`), empezar a finalizar la compra (`begin_checkout`), indicar el envío (`add_shipping_info`), indicar el pago (`add_payment_info`) y pedido recibido (`purchase`). Se escriben en el dataLayer (la lista de la página que lee Tag Manager) y Tag Manager los envía a Analytics solo si la analítica está permitida. `purchase` sale una sola vez por pedido y no se repite al recargar.
- Fichero `gtm/tienda.json`, el contenedor de Tag Manager para tiendas. Lleva lo mismo que `gtm/base.json` (la etiqueta de Google en todas las páginas y la variable «ID Analytics») y, además, la etiqueta «GA4 - Eventos tienda», el activador «Eventos tienda» y la variable «Event».
- En la pestaña Estado, la descarga del JSON del contenedor para importarlo en Tag Manager. Se elige Tienda o WordPress (sin tienda). El ID de Analytics es opcional, se comprueba el formato (`G-` y 10 caracteres) y no se guarda.
- Los campos «ID del contenedor» y «ID de Analytics» muestran las mayúsculas al escribir.
- Aviso en el administrador cuando WooCommerce está activo y el tema no es The7.

### Cambiado

- El aviso amarillo del escritorio pasa a decir «SJB WP Cookies ha detectado avisos de configuración.» (antes hablaba de conflictos con otros plugins).

### Nota

- El carrito de bloques de WooCommerce solo envía `view_cart`. Quitar productos y cambiar cantidades en ese carrito no se mide. Se recomienda el carrito clásico.

## [1.1.0] - 2026-12-04

### Cambiado

- Tag Manager no se carga hasta que el visitante acepta, esté donde esté (antes se cargaba sin permiso a los visitantes que parecían de fuera de Europa). La descripción por defecto de la analítica nombra Google Analytics.

### Añadido

- Al rechazar, se avisa a Google (Consent Mode) y se borran las cookies de Google Analytics (si se rechaza la analítica) y las de anuncios (si se rechaza el marketing). Además, en cada carga de página se borran las que queden mientras no esté aceptada la categoría.

### Eliminado

- La detección del país (Cloudflare, pais.php y zona horaria), los filtros sjb_wp_cookies_fuente y sjb_wp_cookies_regiones y la fila «Fuente de país» de Estado. Al actualizar desde la 1.0.0 hay que borrar a mano el fichero pais.php de la carpeta del plugin.

## [1.0.0] - 2026-12-03

### Añadido

- Banner de cookies con tres posiciones (arriba, centro y abajo) y ventana de configuración por categorías.
- Consent Mode v2 y carga de Google Tag Manager solo cuando el visitante lo permite, con la lógica de país (Cloudflare, pais.php y zona horaria) y carga diferida (cuando el navegador queda libre o a la primera interacción).
- Categorías necesarias y de analítica, más marketing y preferencias, que se activan en los ajustes.
- Cookie de consentimiento con duración ajustable y versión de la política para volver a pedir el consentimiento.
- Shortcodes `[sjb_cookies_politica]` y `[sjb_cookies_ajustes]`, y el enlace `#sjb-cookies-ajustes`.
- Botón flotante, encendido por defecto, para cambiar la elección, abajo a la izquierda, en el centro o a la derecha.
- Pantalla de ajustes con cuatro pestañas (General, Categorías, Banner y Estado), guardado por AJAX, avisos de conflicto con otros plugins y el interruptor «Borrar los datos al desinstalar».
- Textos del banner por idioma con Polylang opcional (en cada idioma, según el idioma elegido en la barra del administrador) y traducción al inglés incluida.
- Interruptor accesible hecho solo con CSS.
