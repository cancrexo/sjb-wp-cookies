# Changelog

Todos los cambios notables de este proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y este proyecto sigue el [versionado semántico](https://semver.org/lang/es/).

## [1.0.0] - 2026-12-03

### Añadido

- Banner de cookies con tres posiciones (arriba, centro y abajo) y ventana de configuración por categorías.
- Consent Mode v2 y carga de Google Tag Manager solo cuando el visitante lo permite, con la lógica de país (Cloudflare, pais.php y zona horaria) y carga diferida (cuando el navegador queda libre o a la primera interacción).
- Categorías necesarias y de analítica, más marketing y preferencias, que se activan en los ajustes.
- Cookie de consentimiento con duración ajustable y versión de la política para volver a pedir el consentimiento.
- Shortcodes `[sjb_cookies_politica]` y `[sjb_cookies_ajustes]`, y el enlace `#sjb-cookies-ajustes`.
- Botón flotante opcional para cambiar la elección, abajo a la izquierda, en el centro o a la derecha.
- Pantalla de ajustes con cuatro pestañas (General, Categorías, Banner y Estado), guardado por AJAX, avisos de conflicto con otros plugins y el interruptor «Borrar los datos al desinstalar».
- Textos del banner por idioma con Polylang opcional (en cada idioma, según el idioma elegido en la barra del administrador) y traducción al inglés incluida.
- Interruptor accesible hecho solo con CSS.
- No migra la cookie del plugin anterior (GDPR Cookie Compliance): los visitantes vuelven a elegir.
