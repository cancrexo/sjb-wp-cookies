/**
 * Eventos de tienda en el navegador: select_item, add_to_cart por AJAX
 * y remove_from_cart al quitar del carrito clásico o del mini-carrito.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

(() => {
    'use strict';

    // Debe coincidir con Tienda::CLAVE_FRAGMENTO.
    const CLAVE_FRAGMENTO = 'div.sjb-wp-cookies-eventos';

    /**
     * Mira el enlace pulsado y, si está en el mapa, escribe select_item.
     * Recoge el add_to_cart que WooCommerce devuelve por AJAX y el
     * remove_from_cart que viaja en el enlace de quitar.
     */
    class EventosTiendaSjb {
        /**
         * @param {Object} enlaces Dirección tal como la da PHP → { lista, indice }.
         */
        constructor(enlaces) {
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
    }

    new EventosTiendaSjb(window.sjbTiendaEnlaces || {});
})();
