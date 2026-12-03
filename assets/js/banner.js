/**
 * Banner y configuración de cookies. El texto está en el HTML.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

(() => {
    'use strict';

    const ANCLA = '#sjb-cookies-ajustes';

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
         * Escribe la cookie y recarga. escribirCookie() pone a 0 las categorías inactivas.
         *
         * @param {Object} eleccion analitica, marketing y preferencias, con 1 o 0.
         */
        guardar(eleccion) {
            this.consentimiento.escribirCookie(eleccion);
            window.location.reload();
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
