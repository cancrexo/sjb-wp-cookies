# Changelog

Todos los cambios notables de este proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y este proyecto sigue el [versionado semántico](https://semver.org/lang/es/).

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
