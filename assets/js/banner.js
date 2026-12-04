/**
 * Banner y configuración de cookies. El texto está en el HTML.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

(() => {
    'use strict';

    const ANCLA = '#sjb-cookies-ajustes';

    // Nombres de las cookies de Google. Se comparan con document.cookie.
    // Analítica: _ga, las que empiezan por _ga_, _gid y las que empiezan por _gat.
    const PATRON_ANALITICA = /^(?:_ga|_gid)$|^_ga_|^_gat/;
    // Anuncios: las que empiezan por _gcl_.
    const PATRON_ANUNCIOS = /^_gcl_/;

    /**
     * Primera capa y diálogo de configuración.
     */
    class BannerSjb {
        /**
         * @param {Object} consentimiento Instancia de ConsentimientoSjb, con decision y escribirCookie().
         */
        constructor(consentimiento) {
            this.consentimiento = consentimiento;
            this.banner = document.getElementById('sjb-cookies-banner');
            this.dialogo = document.getElementById('sjb-cookies-configuracion');
            this.fondo = document.querySelector('.sjb-cookies-fondo');
            this.focoAnterior = null;

            this.banner.addEventListener('click', (evento) => {
                this.pulsar(evento);
            });
            this.dialogo.addEventListener('click', (evento) => {
                this.pulsar(evento);
            });

            // Captura: un menú que pare la propagación sigue abriendo la configuración.
            document.addEventListener('click', (evento) => {
                const origen = evento.target;
                if (!(origen instanceof Element)) {
                    return;
                }

                const enlace = origen.closest('a[href]');
                if (!(enlace instanceof HTMLAnchorElement)) {
                    return;
                }

                const href = (enlace.getAttribute('href') || '').trim();
                if (!href.endsWith(ANCLA)) {
                    return;
                }

                evento.preventDefault();
                this.abrirConfiguracion();
            }, true);

            // Esc pasa por cancel. close cubre un cierre que no haya pasado por aquí.
            this.dialogo.addEventListener('cancel', (evento) => {
                evento.preventDefault();
                this.cerrarConfiguracion();
            });
            this.dialogo.addEventListener('close', () => {
                this.cerrarConfiguracion();
            });

            const flotante = document.getElementById('sjb-cookies-flotante');
            if (flotante) {
                flotante.addEventListener('click', () => {
                    this.abrirConfiguracion();
                });
                if (this.consentimiento.decision !== null) {
                    flotante.hidden = false;
                }
            }

            // Cada carga borra las cookies de Google que queden si la categoría no está aceptada.
            // Sin elección, {} cuenta como analítica y marketing rechazados.
            this.borrarCookiesGoogle(this.consentimiento.decision || {});

            // Si además hay ancla, la configuración se abre después y se queda con el foco.
            if (this.consentimiento.decision === null) {
                this.mostrar();
            }
            if (window.location.hash === ANCLA) {
                this.abrirConfiguracion();
            }
        }

        /**
         * Muestra la primera capa y pone el foco en Aceptar.
         */
        mostrar() {
            this.banner.hidden = false;
            if (this.fondo) {
                this.fondo.hidden = false;
            }

            const boton = this.banner.querySelector('button');
            if (boton instanceof HTMLElement) {
                boton.focus({ preventScroll: true });
            }
        }

        /**
         * Ajusta los interruptores a la decisión y abre el diálogo.
         * Sin decisión, quedan desmarcados.
         */
        abrirConfiguracion() {
            const decision = this.consentimiento.decision;
            this.dialogo.querySelectorAll('input[type="checkbox"]').forEach((casilla) => {
                casilla.checked = !!(decision && decision[casilla.name] === 1);
            });

            if (!this.dialogo.open) {
                const activo = document.activeElement;
                this.focoAnterior = activo instanceof HTMLElement ? activo : null;
                this.dialogo.showModal();
            }

            const control = this.dialogo.querySelector('input[type="checkbox"], button');
            if (control instanceof HTMLElement) {
                control.focus({ preventScroll: true });
            }
        }

        /**
         * Cierra el diálogo y devuelve el foco. La primera capa no cambia.
         */
        cerrarConfiguracion() {
            const destino = this.focoAnterior;
            this.focoAnterior = null;

            if (this.dialogo.open) {
                this.dialogo.close();
            }

            if (destino instanceof HTMLElement && destino.isConnected) {
                destino.focus({ preventScroll: true });
            }
        }

        /**
         * Avisa a Google de las señales que esta elección retira, para que no
         * vuelva a escribir sus cookies al recargar.
         *
         * @param {Object} eleccion analitica, marketing y preferencias, con 1 o 0.
         */
        denegarSenalesGoogle(eleccion) {
            if (typeof window.gtag !== 'function') {
                return;
            }

            const denegadas = {};
            const categorias = this.consentimiento.cfg.categorias || {};

            Object.keys(categorias).forEach((clave) => {
                const categoria = categorias[clave] || {};
                if (categoria.obligatoria || eleccion[clave] === 1) {
                    return;
                }

                const senales = Array.isArray(categoria.senales) ? categoria.senales : [];
                senales.forEach((senal) => {
                    denegadas[senal] = 'denied';
                });
            });

            if (Object.keys(denegadas).length > 0) {
                window.gtag('consent', 'update', denegadas);
            }
        }

        /**
         * Avisa a Google del rechazo, borra sus cookies, escribe la de consentimiento y recarga.
         * escribirCookie() pone a 0 las categorías inactivas.
         *
         * @param {Object} eleccion analitica, marketing y preferencias, con 1 o 0.
         */
        guardar(eleccion) {
            this.denegarSenalesGoogle(eleccion);
            this.borrarCookiesGoogle(eleccion);
            this.consentimiento.escribirCookie(eleccion);
            window.location.reload();
        }

        /**
         * Caduca las cookies de Google rechazadas.
         *
         * Google las escribe en el dominio principal (ejemplo.es aunque la
         * página esté en www.ejemplo.es). Sin domain el borrado solo alcanza
         * al servidor exacto, así que cada cookie se caduca sin domain y
         * también con cada sufijo del nombre del servidor. El navegador
         * ignora los domain que no valen.
         *
         * @param {Object} eleccion analitica, marketing y preferencias, con 1 o 0.
         */
        borrarCookiesGoogle(eleccion) {
            const reglas = [];
            if (eleccion.analitica !== 1) {
                reglas.push(PATRON_ANALITICA);
            }
            if (eleccion.marketing !== 1) {
                reglas.push(PATRON_ANUNCIOS);
            }
            if (reglas.length === 0) {
                return;
            }

            const nombres = document.cookie
                .split(';')
                .map((trozo) => trozo.split('=')[0].trim())
                .filter((nombre) => nombre !== '' && reglas.some((regla) => regla.test(nombre)));

            const partes = window.location.hostname.split('.');
            const sufijos = [];
            while (partes.length > 0) {
                const sufijo = partes.join('.');
                if (sufijo !== '') {
                    sufijos.push(sufijo);
                }
                partes.shift();
            }

            nombres.forEach((nombre) => {
                const caducada = `${nombre}=; max-age=0; path=/`;
                document.cookie = caducada;
                sufijos.forEach((sufijo) => {
                    document.cookie = `${caducada}; domain=${sufijo}`;
                });
            });
        }

        /**
         * Un solo manejador para los botones de la primera capa y los del diálogo.
         *
         * @param {MouseEvent} evento
         */
        pulsar(evento) {
            const origen = evento.target;
            if (!(origen instanceof Element)) {
                return;
            }

            const boton = origen.closest('[data-sjb-accion]');
            if (!(boton instanceof HTMLButtonElement) || !evento.currentTarget.contains(boton)) {
                return;
            }

            const accion = boton.getAttribute('data-sjb-accion');
            if (accion === 'configurar') {
                this.abrirConfiguracion();
                return;
            }

            if (accion === 'aceptar') {
                this.guardar({
                    analitica: 1,
                    marketing: 1,
                    preferencias: 1,
                });
                return;
            }

            if (accion === 'rechazar') {
                this.guardar({
                    analitica: 0,
                    marketing: 0,
                    preferencias: 0,
                });
                return;
            }

            if (accion !== 'guardar') {
                return;
            }

            const eleccion = {
                analitica: 0,
                marketing: 0,
                preferencias: 0,
            };
            this.dialogo.querySelectorAll('input[type="checkbox"]').forEach((casilla) => {
                if (Object.prototype.hasOwnProperty.call(eleccion, casilla.name)) {
                    eleccion[casilla.name] = casilla.checked ? 1 : 0;
                }
            });
            this.guardar(eleccion);
        }
    }

    const cfg = window.sjbWpCookies;
    const consentimiento = cfg && cfg.consentimiento;
    if (!consentimiento) {
        return;
    }

    if (!document.getElementById('sjb-cookies-banner') || !document.getElementById('sjb-cookies-configuracion')) {
        return;
    }

    new BannerSjb(consentimiento);
})();
