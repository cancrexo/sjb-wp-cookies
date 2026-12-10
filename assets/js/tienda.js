/**
 * Eventos de tienda en el navegador: select_item, add_to_cart por AJAX,
 * remove_from_cart al quitar del carrito clásico o del mini-carrito,
 * remove_from_cart y add_to_cart al cambiar cantidades en el carrito de bloques,
 * y add_shipping_info y add_payment_info en la página de finalizar compra.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

(() => {
    'use strict';

    // Debe coincidir con Tienda::CLAVE_FRAGMENTO.
    const CLAVE_FRAGMENTO = 'div.sjb-wp-cookies-eventos';

    // Un evento por paso de la caja. El selector es el del formulario clásico.
    const PASOS_CAJA = {
        envio: {
            selector: 'input[name^="shipping_method"]',
            evento: 'add_shipping_info',
            clave: 'shipping_tier',
        },
        pago: {
            selector: 'input[name="payment_method"]',
            evento: 'add_payment_info',
            clave: 'payment_type',
        },
    };

    /**
     * Mira el enlace pulsado y, si está en el mapa, escribe select_item.
     * Recoge el add_to_cart que WooCommerce devuelve por AJAX, el
     * remove_from_cart que viaja en el enlace de quitar, los cambios de
     * cantidad del carrito de bloques y los pasos de envío y pago de la caja.
     */
    class EventosTiendaSjb {
        /**
         * @param {Object} enlaces Dirección tal como la da PHP → { lista, indice }.
         * @param {Object|null} carrito Datos de begin_checkout, o null fuera de la caja.
         */
        constructor(enlaces, carrito) {
            /** @type {Map<string, {lista: string, indice: number}>} */
            this.mapa = new Map();

            const tabla = enlaces && typeof enlaces === 'object' ? enlaces : {};
            Object.keys(tabla).forEach((direccion) => {
                const clave = this.normalizarUrl(direccion);
                if (clave === null || this.mapa.has(clave)) {
                    return;
                }
                this.mapa.set(clave, tabla[direccion]);
            });

            document.addEventListener('click', (evento) => {
                this.alHacerClic(evento);
            }, true);

            // added_to_cart lo dispara WooCommerce con jQuery: un addEventListener no lo ve.
            if (window.jQuery) {
                window.jQuery(document.body).on('added_to_cart', (evento, fragmentos) => {
                    this.alAnadirPorAjax(fragmentos);
                });
            }

            /** @type {Set<string>} */
            this.pasosCaja = new Set();
            // null y los arrays son object en JS; el carrito es un objeto plano.
            this.carrito = carrito && typeof carrito === 'object' && !Array.isArray(carrito) ? carrito : null;

            if (this.carrito !== null) {
                document.addEventListener('change', (evento) => {
                    this.alCambiarCampo(evento);
                });

                // checkout_place_order no sube por el DOM: hay que engancharlo al formulario.
                if (window.jQuery) {
                    window.jQuery('form.checkout').on('checkout_place_order', () => {
                        this.alEnviarPedido();
                    });
                }
            }

            /** @type {Map<string, number>|null} Cantidad de cada línea al terminar de cargar. */
            this.cantidadesBloques = null;
            this.vigilarCarritoDeBloques();
        }

        /**
         * Si el enlace trae data-sjb-item, escribe remove_from_cart y no sigue.
         * Si el clic cae en un enlace del mapa, escribe select_item.
         * No frena la navegación.
         *
         * @param {MouseEvent} evento
         */
        alHacerClic(evento) {
            let nodo = evento.target;
            if (!nodo) {
                return;
            }

            // Un nodo de texto no tiene closest(); el elemento que lo contiene sí.
            if (typeof nodo.closest !== 'function') {
                nodo = nodo.parentElement || null;
            }
            if (!nodo || typeof nodo.closest !== 'function') {
                return;
            }

            const enlace = nodo.closest('a[href]');
            if (!enlace) {
                return;
            }

            // El enlace de quitar trae el evento. No se confunde con uno de producto.
            if (typeof enlace.dataset.sjbItem === 'string' && enlace.dataset.sjbItem !== '') {
                this.alQuitarDelCarrito(enlace.dataset.sjbItem);
                return;
            }

            const bruto = typeof enlace.href === 'string' ? enlace.href : '';
            const clave = this.normalizarUrl(bruto);
            if (clave === null || !this.mapa.has(clave)) {
                return;
            }

            const apuntado = this.mapa.get(clave);
            const item = this.buscarItem(apuntado.lista, apuntado.indice);
            if (!item) {
                return;
            }

            this.enviar(apuntado.lista, item);
        }

        /**
         * Dirección sin parámetros, ancla ni barra final (origen + ruta).
         * Se resuelve contra location.href. Si no es válida, null.
         *
         * @param {string} url
         * @returns {string|null}
         */
        normalizarUrl(url) {
            try {
                const absoluta = new URL(url, window.location.href);
                let ruta = absoluta.pathname;
                if (ruta.length > 1 && ruta.endsWith('/')) {
                    ruta = ruta.slice(0, -1);
                }
                return absoluta.origin + ruta;
            } catch (error) {
                return null;
            }
        }

        /**
         * Item del view_item_list de esa lista con ese índice.
         * Recorre el dataLayer de atrás hacia delante.
         *
         * @param {string} lista
         * @param {number} indice
         * @returns {Object|null}
         */
        buscarItem(lista, indice) {
            const capa = window.dataLayer;
            if (!Array.isArray(capa)) {
                return null;
            }

            for (let i = capa.length - 1; i >= 0; i--) {
                const entrada = capa[i];
                if (!entrada || entrada.event !== 'view_item_list') {
                    continue;
                }

                const ecommerce = entrada.ecommerce;
                if (!ecommerce || ecommerce.item_list_name !== lista || !Array.isArray(ecommerce.items)) {
                    continue;
                }

                for (let j = 0; j < ecommerce.items.length; j++) {
                    const item = ecommerce.items[j];
                    if (item && item.index === indice) {
                        return item;
                    }
                }
            }

            return null;
        }

        /**
         * Vacía ecommerce y escribe el evento en el dataLayer.
         *
         * @param {string} evento
         * @param {Object} ecommerce
         */
        empujar(evento, ecommerce) {
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({ ecommerce: null });
            window.dataLayer.push({
                event: evento,
                ecommerce: ecommerce,
            });
        }

        /**
         * Vacía ecommerce y escribe select_item con un solo item.
         *
         * @param {string} lista
         * @param {Object} item
         */
        enviar(lista, item) {
            this.empujar('select_item', {
                item_list_name: lista,
                items: [item],
            });
        }

        /**
         * Escribe remove_from_cart con el JSON que trae el enlace de quitar.
         * No frena el clic: WooCommerce sigue quitando el producto.
         *
         * @param {string} texto
         */
        alQuitarDelCarrito(texto) {
            let datos;
            try {
                datos = JSON.parse(texto);
            } catch (error) {
                return;
            }

            // null y los arrays son object en JS; un objeto vacío no es un evento.
            if (!datos || typeof datos !== 'object' || Array.isArray(datos) || Object.keys(datos).length === 0) {
                return;
            }

            this.empujar('remove_from_cart', datos);
        }

        /**
         * Lee los add_to_cart que el servidor metió en los fragmentos.
         *
         * @param {Object} fragmentos
         */
        alAnadirPorAjax(fragmentos) {
            if (!fragmentos || typeof fragmentos !== 'object' || typeof fragmentos[CLAVE_FRAGMENTO] !== 'string') {
                return;
            }

            let eventos;
            try {
                eventos = JSON.parse(fragmentos[CLAVE_FRAGMENTO]);
            } catch (error) {
                return;
            }

            if (!Array.isArray(eventos)) {
                return;
            }

            eventos.forEach((elemento) => {
                if (elemento && typeof elemento === 'object') {
                    this.empujar('add_to_cart', elemento);
                }
            });
        }

        /**
         * Si el cambio es de envío o de pago, escribe ese paso de la caja.
         *
         * @param {Event} evento
         */
        alCambiarCampo(evento) {
            let nodo = evento.target;
            if (!nodo) {
                return;
            }

            // Un nodo de texto no tiene closest(); el elemento que lo contiene sí.
            if (typeof nodo.closest !== 'function') {
                nodo = nodo.parentElement || null;
            }
            if (!nodo || typeof nodo.closest !== 'function') {
                return;
            }

            if (nodo.closest('input[name^="shipping_method"]')) {
                this.enviarPasoCaja('envio');
            }
            if (nodo.closest('input[name="payment_method"]')) {
                this.enviarPasoCaja('pago');
            }
        }

        /**
         * Escribe add_shipping_info o add_payment_info una sola vez.
         *
         * No escribe mientras la página carga, ni si el paso ya salió, ni si
         * no hay un campo con valor. En ese caso tampoco lo marca como enviado.
         *
         * @param {string} paso envio o pago.
         */
        enviarPasoCaja(paso) {
            const definicion = PASOS_CAJA[paso];
            if (!definicion || !this.carrito || this.pasosCaja.has(paso) || document.readyState !== 'complete') {
                return;
            }

            let campo = document.querySelector(definicion.selector + ':checked');
            if (!campo) {
                campo = document.querySelector(definicion.selector);
            }
            if (!campo || typeof campo.value !== 'string' || campo.value === '') {
                return;
            }

            this.pasosCaja.add(paso);
            this.empujar(definicion.evento, Object.assign({}, this.carrito, {
                [definicion.clave]: campo.value,
            }));
        }

        /**
         * Al pulsar «Realizar pedido», escribe los pasos que aún no han salido.
         * No devuelve nada: false frenaría el pedido.
         */
        alEnviarPedido() {
            this.enviarPasoCaja('envio');
            this.enviarPasoCaja('pago');
        }

        /**
         * Vigila el carrito de bloques (almacén wc/store/cart).
         *
         * Solo si el servidor pasó el mapa, el bloque está en la página y
         * existe el almacén. Si wp.data aún no está, reintenta unas pocas
         * veces y desiste en silencio. La línea de partida se toma cuando el
         * carrito termina de cargar: abrir la página no escribe ningún evento.
         */
        vigilarCarritoDeBloques() {
            try {
                const mapa = window.sjbTiendaCarritoBloques;
                if (!mapa || typeof mapa !== 'object' || Array.isArray(mapa)) {
                    return;
                }
                if (!document.querySelector('.wp-block-woocommerce-cart')) {
                    return;
                }

                // Primer intento al momento y hasta 8 reintentos, cada 100 ms.
                let quedan = 8;

                const partir = (tienda) => {
                    if (typeof tienda.isResolving === 'function' && tienda.isResolving('getCartData')) {
                        return false;
                    }
                    if (typeof tienda.hasFinishedResolution !== 'function' || !tienda.hasFinishedResolution('getCartData')) {
                        return false;
                    }
                    const datos = tienda.getCartData();
                    if (!datos || !Array.isArray(datos.items)) {
                        return false;
                    }

                    const cantidades = new Map();
                    datos.items.forEach((linea) => {
                        if (!linea || typeof linea.key !== 'string' || linea.key === '') {
                            return;
                        }
                        const cantidad = Number(linea.quantity);
                        cantidades.set(linea.key, Number.isFinite(cantidad) ? cantidad : 0);
                    });
                    this.cantidadesBloques = cantidades;
                    return true;
                };

                let vigilando = false;
                const vigilar = () => {
                    if (vigilando || typeof window.wp?.data?.subscribe !== 'function') {
                        return;
                    }
                    vigilando = true;
                    window.wp.data.subscribe(() => {
                        this.compararCarrito();
                    });
                };

                const buscar = () => {
                    try {
                        const tienda = window.wp?.data?.select?.('wc/store/cart');
                        const sirve = Boolean(
                            tienda
                            && typeof tienda.getCartData === 'function'
                            && typeof tienda.hasFinishedResolution === 'function'
                            && typeof window.wp?.data?.subscribe === 'function'
                        );
                        if (!sirve) {
                            if (quedan > 0) {
                                quedan -= 1;
                                window.setTimeout(buscar, 100);
                            }
                            return;
                        }

                        if (partir(tienda)) {
                            vigilar();
                            return;
                        }

                        // Sigue en escucha hasta el primer carrito ya cargado.
                        // Después no vuelve a tomar la línea de partida.
                        let enEspera = true;
                        window.wp.data.subscribe(() => {
                            try {
                                if (!enEspera) {
                                    return;
                                }
                                const actual = window.wp?.data?.select?.('wc/store/cart');
                                if (!actual || typeof actual.getCartData !== 'function' || !partir(actual)) {
                                    return;
                                }
                                enEspera = false;
                                vigilar();
                            } catch (error) {
                                // Un fallo del almacén no debe romper la página ni escribir en la consola.
                            }
                        });
                    } catch (error) {
                        // Un fallo del almacén no debe romper la página ni escribir en la consola.
                    }
                };

                buscar();
            } catch (error) {
                // Un fallo del almacén no debe romper la página ni escribir en la consola.
            }
        }

        /**
         * Compara el carrito de bloques con la línea de partida.
         *
         * Una línea que desaparece o baja de cantidad es remove_from_cart por
         * la diferencia; una que sube es add_to_cart por la diferencia. Las
         * claves que no estén en el mapa del servidor se ignoran. Si el
         * almacén está cargando, no compara y no mueve la línea de partida.
         */
        compararCarrito() {
            try {
                if (!(this.cantidadesBloques instanceof Map)) {
                    return;
                }

                const tienda = window.wp?.data?.select?.('wc/store/cart');
                if (!tienda || typeof tienda.getCartData !== 'function') {
                    return;
                }
                if (typeof tienda.isResolving === 'function' && tienda.isResolving('getCartData')) {
                    return;
                }
                if (typeof tienda.hasFinishedResolution === 'function' && !tienda.hasFinishedResolution('getCartData')) {
                    return;
                }

                const datos = tienda.getCartData();
                if (!datos || !Array.isArray(datos.items)) {
                    return;
                }

                const actual = new Map();
                datos.items.forEach((linea) => {
                    if (!linea || typeof linea.key !== 'string' || linea.key === '') {
                        return;
                    }
                    const cantidad = Number(linea.quantity);
                    actual.set(linea.key, Number.isFinite(cantidad) ? cantidad : 0);
                });

                const mapa = window.sjbTiendaCarritoBloques;
                const items = mapa && typeof mapa === 'object' && mapa.items && typeof mapa.items === 'object'
                    ? mapa.items
                    : null;
                const moneda = mapa && typeof mapa.currency === 'string' ? mapa.currency : '';

                const emitir = (evento, clave, diferencia) => {
                    if (!items) {
                        return;
                    }
                    const item = items[clave];
                    if (!item || typeof item !== 'object' || Array.isArray(item)) {
                        return;
                    }
                    const precio = Number(item.price);
                    if (!Number.isFinite(precio)) {
                        return;
                    }
                    // El mismo redondeo a 2 decimales que eventoCarrito() en PHP.
                    this.empujar(evento, {
                        currency: moneda,
                        value: Math.round(precio * diferencia * 100) / 100,
                        items: [Object.assign({}, item, { quantity: diferencia })],
                    });
                };

                this.cantidadesBloques.forEach((cantidadAntes, clave) => {
                    const cantidadAhora = actual.has(clave) ? actual.get(clave) : 0;
                    if (cantidadAhora < cantidadAntes) {
                        emitir('remove_from_cart', clave, cantidadAntes - cantidadAhora);
                    }
                });

                actual.forEach((cantidadAhora, clave) => {
                    const cantidadAntes = this.cantidadesBloques.has(clave) ? this.cantidadesBloques.get(clave) : 0;
                    if (cantidadAhora > cantidadAntes) {
                        emitir('add_to_cart', clave, cantidadAhora - cantidadAntes);
                    }
                });

                this.cantidadesBloques = actual;
            } catch (error) {
                // Un fallo del almacén no debe romper la página ni escribir en la consola.
            }
        }
    }

    new EventosTiendaSjb(window.sjbTiendaEnlaces || {}, window.sjbTiendaCarrito || null);
})();
