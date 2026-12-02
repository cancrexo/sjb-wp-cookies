/**
 * Consentimiento, país y carga de Tag Manager. Se imprime inline en wp_head.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

(() => {
    'use strict';

    // Territorios del EEE cuya zona no empieza por Europe/. La misma lista que sjb-rgpd-gtm.
    const ZONAS_ESPECIALES = [
        'Atlantic/Canary',
        'Atlantic/Madeira',
        'Atlantic/Azores',
        'Atlantic/Reykjavik',
        'Atlantic/Faroe',
        'Asia/Nicosia',
        'Asia/Famagusta',
        'America/Guadeloupe',
        'America/Martinique',
        'America/Cayenne',
        'America/St_Barthelemy',
        'America/Marigot',
        'Indian/Reunion',
        'Indian/Mayotte',
        'Arctic/Longyearbyen',
    ];

    /**
     * Código ISO de dos letras, o cadena vacía. XX no cuenta como país.
     *
     * @param {string} valor
     * @returns {string}
     */
    function codigoIso(valor) {
        if (typeof valor !== 'string') {
            return '';
        }
        const codigo = valor.trim().toUpperCase();
        if (!/^[A-Z]{2}$/.test(codigo) || codigo === 'XX') {
            return '';
        }
        return codigo;
    }

    /**
     * Marca guardada en esta pestaña: EU, XX o un código ISO.
     *
     * @param {Object} cfg
     * @returns {string}
     */
    function leerPaisGuardado(cfg) {
        try {
            const valor = window.sessionStorage.getItem(cfg.clavePais) || '';
            if (valor === 'EU' || valor === 'XX') {
                return valor;
            }
            return codigoIso(valor);
        } catch (error) {
            return '';
        }
    }

    /**
     * Recuerda la marca para no volver a pedirla en esta pestaña.
     *
     * @param {Object} cfg
     * @param {string} valor
     */
    function guardarPais(cfg, valor) {
        try {
            window.sessionStorage.setItem(cfg.clavePais, valor);
        } catch (error) {
            // sessionStorage puede estar bloqueado. La página sigue con la marca ya resuelta.
        }
    }

    /**
     * Código loc= de la traza de Cloudflare.
     *
     * @param {string} texto
     * @returns {string}
     */
    function locDeTrace(texto) {
        if (!texto) {
            return '';
        }
        const lineas = String(texto).split('\n');
        for (let i = 0; i < lineas.length; i += 1) {
            const linea = lineas[i].trim();
            if (linea.indexOf('loc=') === 0) {
                return codigoIso(linea.substring(4));
            }
        }
        return '';
    }

    /**
     * Código del JSON {"pais":"XX"}. Vacío o XX no valen.
     *
     * @param {string} texto
     * @returns {string}
     */
    function paisDeJson(texto) {
        try {
            const json = JSON.parse(texto);
            if (!json || typeof json.pais !== 'string') {
                return '';
            }
            return codigoIso(json.pais);
        } catch (error) {
            return '';
        }
    }

    /**
     * Pide un texto con un tope de 1500 ms. Si falla, devuelve una cadena vacía.
     *
     * @param {string} url
     * @returns {Promise<string>}
     */
    async function pedirTexto(url) {
        if (typeof fetch !== 'function') {
            return '';
        }

        const controlador = typeof AbortController === 'function' ? new AbortController() : null;
        const opciones = { cache: 'no-store' };
        if (controlador) {
            opciones.signal = controlador.signal;
        }

        let temporizador = 0;
        const limite = new Promise((resolver) => {
            temporizador = window.setTimeout(() => {
                if (controlador) {
                    controlador.abort();
                }
                resolver(null);
            }, 1500);
        });

        try {
            const respuesta = await Promise.race([
                fetch(url, opciones).catch(() => null),
                limite,
            ]);
            if (!respuesta || !respuesta.ok) {
                return '';
            }
            const texto = await respuesta.text();
            return typeof texto === 'string' ? texto : '';
        } catch (error) {
            return '';
        } finally {
            window.clearTimeout(temporizador);
        }
    }

    /**
     * EU si la zona es europea, especial, UTC, Etc/ o vacía. XX en el resto.
     *
     * @param {Object} cfg
     * @returns {string}
     */
    function porZona(cfg) {
        let zona = '';
        try {
            zona = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
        } catch (error) {
            zona = '';
        }

        let marca = 'XX';
        if (!zona || zona === 'UTC' || zona.indexOf('Etc/') === 0 || zona.indexOf('Europe/') === 0) {
            marca = 'EU';
        } else if (ZONAS_ESPECIALES.indexOf(zona) !== -1) {
            marca = 'EU';
        }

        guardarPais(cfg, marca);
        return marca;
    }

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
         * Marca de país: sessionStorage, Cloudflare, el servidor o la zona horaria.
         *
         * @returns {Promise<string>}
         */
        async resolverPais() {
            const guardado = leerPaisGuardado(this.cfg);
            if (guardado) {
                return guardado;
            }

            if (this.cfg.fuente === 'cloudflare') {
                const codigo = locDeTrace(await pedirTexto('/cdn-cgi/trace'));
                if (codigo) {
                    guardarPais(this.cfg, codigo);
                    return codigo;
                }
                return porZona(this.cfg);
            }

            if (this.cfg.fuente === 'servidor' && this.cfg.paisUrl) {
                const codigo = paisDeJson(await pedirTexto(this.cfg.paisUrl));
                if (codigo) {
                    guardarPais(this.cfg, codigo);
                    return codigo;
                }
                return porZona(this.cfg);
            }

            return porZona(this.cfg);
        }

        /**
         * EU, marca vacía o un país de la lista restringida.
         *
         * @param {string} marca
         * @returns {boolean}
         */
        restringido(marca) {
            if (!marca || marca === 'EU') {
                return true;
            }
            if (!Array.isArray(this.cfg.regiones)) {
                return true;
            }
            return this.cfg.regiones.indexOf(marca) !== -1;
        }

        /**
         * Un solo consent default, con las señales que manda la configuración.
         *
         * @param {boolean} zonaRestringida Sin decisión, denied en zona restringida.
         */
        emitirConsentimiento(zonaRestringida) {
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
                    valor = zonaRestringida ? 'denied' : 'granted';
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
         * Con decisión no pide el país. El consent default va siempre antes de Tag Manager.
         */
        async iniciar() {
            if (this.decision) {
                this.emitirConsentimiento(false);
                const marketing = this.cfg.categorias ? this.cfg.categorias.marketing : null;
                const aceptaMarketing = !!(marketing && marketing.activa && this.decision.marketing === 1);
                if (this.decision.analitica === 1 || aceptaMarketing) {
                    this.programarCarga();
                }
                return;
            }

            const marca = await this.resolverPais();
            const zonaRestringida = this.restringido(marca);
            this.emitirConsentimiento(zonaRestringida);
            if (!zonaRestringida) {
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
