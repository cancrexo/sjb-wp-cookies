/**
 * Consentimiento y carga de Tag Manager. Se imprime inline en wp_head.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

(() => {
    'use strict';

    /**
     * Lee la cookie, fija el consent default y carga Tag Manager si toca.
     */
    class ConsentimientoSjb {
        /**
         * @param {Object} cfg Configuración impresa por PHP en window.sjbWpCookies.
         */
        constructor(cfg) {
            this.cfg = cfg;
            this.cargado = false;
            this.decision = this.leerCookie();
        }

        /**
         * Objeto c de la cookie, o null si no hay, no se lee o la versión no coincide.
         *
         * @returns {Object|null}
         */
        leerCookie() {
            let valor = null;
            try {
                const nombre = String(this.cfg.cookie).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const coincidencia = document.cookie.match(new RegExp('(?:^|;\\s*)' + nombre + '=([^;]*)'));
                if (!coincidencia) {
                    return null;
                }
                valor = JSON.parse(decodeURIComponent(coincidencia[1]));
            } catch (error) {
                return null;
            }

            if (!valor || typeof valor !== 'object' || Array.isArray(valor) || valor.v !== this.cfg.version) {
                return null;
            }

            const c = valor.c;
            if (!c || typeof c !== 'object' || Array.isArray(c)) {
                return null;
            }

            return c;
        }

        /**
         * Escribe la cookie y actualiza la decisión. No recarga la página.
         * Una categoría que no está activa en la web se guarda siempre a 0.
         *
         * @param {Object} categorias analitica, marketing y preferencias, con 1 o 0.
         */
        escribirCookie(categorias) {
            const pedido = categorias && typeof categorias === 'object' ? categorias : {};
            const c = {
                analitica: 0,
                marketing: 0,
                preferencias: 0,
            };

            Object.keys(c).forEach((clave) => {
                const categoria = this.cfg.categorias ? this.cfg.categorias[clave] : null;
                if (categoria && categoria.activa && pedido[clave] === 1) {
                    c[clave] = 1;
                }
            });

            const datos = {
                v: this.cfg.version,
                f: new Date().toISOString(),
                c: c,
            };

            let cadena = this.cfg.cookie + '=' + encodeURIComponent(JSON.stringify(datos));
            cadena += '; path=/';
            cadena += '; max-age=' + String(this.cfg.meses * 30 * 24 * 60 * 60);
            cadena += '; SameSite=Lax';
            if (window.location.protocol === 'https:') {
                cadena += '; Secure';
            }

            document.cookie = cadena;
            this.decision = c;
        }

        /**
         * Un solo consent default, con las señales que manda la configuración.
         *
         * Obligatoria: granted. Inactiva en la web: denied.
         * Con decisión: según la decisión. Sin decisión: denied.
         */
        emitirConsentimiento() {
            const consentimiento = {};
            const categorias = this.cfg.categorias || {};

            Object.keys(categorias).forEach((clave) => {
                const categoria = categorias[clave] || {};
                let valor = 'denied';

                if (categoria.obligatoria) {
                    valor = 'granted';
                } else if (!categoria.activa) {
                    valor = 'denied';
                } else if (this.decision) {
                    valor = this.decision[clave] === 1 ? 'granted' : 'denied';
                } else {
                    valor = 'denied';
                }

                const senales = Array.isArray(categoria.senales) ? categoria.senales : [];
                senales.forEach((senal) => {
                    consentimiento[senal] = valor;
                });
            });

            window.gtag('consent', 'default', consentimiento);
        }

        /**
         * Inserta gtm.js una sola vez.
         */
        cargarGtm() {
            if (this.cargado || !this.cfg.contenedor || !document.head) {
                return;
            }

            this.cargado = true;
            window.dataLayer.push({
                'gtm.start': Date.now(),
                event: 'gtm.js',
            });

            const etiqueta = document.createElement('script');
            etiqueta.async = true;
            etiqueta.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(this.cfg.contenedor);
            document.head.appendChild(etiqueta);
        }

        /**
         * Tras load: en idle (2 s como máximo) o a la primera interacción (5 s como máximo).
         */
        programarCarga() {
            const esperarIdle = () => {
                if (typeof window.requestIdleCallback === 'function') {
                    window.requestIdleCallback(() => {
                        this.cargarGtm();
                    }, { timeout: 2000 });
                    return;
                }
                window.setTimeout(() => {
                    this.cargarGtm();
                }, 1);
            };

            const esperarInteraccion = () => {
                const eventos = ['scroll', 'pointerdown', 'keydown', 'touchstart'];
                let disparado = false;
                const disparar = () => {
                    if (disparado) {
                        return;
                    }
                    disparado = true;
                    this.cargarGtm();
                };
                eventos.forEach((evento) => {
                    window.addEventListener(evento, disparar, { passive: true, once: true });
                });
                window.setTimeout(disparar, 5000);
            };

            const arrancar = () => {
                if (this.cfg.retardo === 'interaccion') {
                    esperarInteraccion();
                    return;
                }
                esperarIdle();
            };

            if (document.readyState === 'complete') {
                arrancar();
                return;
            }
            window.addEventListener('load', arrancar);
        }

        /**
         * Emite el consent default y programa la carga solo si la decisión lo permite.
         * Sin decisión no se carga Tag Manager.
         */
        iniciar() {
            this.emitirConsentimiento();

            if (!this.decision) {
                return;
            }

            const marketing = this.cfg.categorias ? this.cfg.categorias.marketing : null;
            const aceptaMarketing = !!(marketing && marketing.activa && this.decision.marketing === 1);
            if (this.decision.analitica === 1 || aceptaMarketing) {
                this.programarCarga();
            }
        }
    }

    const cfg = window.sjbWpCookies;
    if (!cfg || !cfg.contenedor) {
        return;
    }

    window.dataLayer = window.dataLayer || [];
    // Function clásica: Consent Mode necesita arguments, y una función flecha no lo tiene.
    window.gtag = window.gtag || function () {
        window.dataLayer.push(arguments);
    };

    cfg.consentimiento = new ConsentimientoSjb(cfg);
    cfg.consentimiento.iniciar();
})();
