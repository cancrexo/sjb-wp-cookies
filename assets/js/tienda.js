/**
 * Clic en un producto de un listado: evento select_item para GA4.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

(() => {
    'use strict';

    /**
     * Mira el enlace pulsado y, si está en el mapa, escribe select_item.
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
        }

        /**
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
         * Vacía ecommerce y escribe select_item con un solo item.
         *
         * @param {string} lista
         * @param {Object} item
         */
        enviar(lista, item) {
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({ ecommerce: null });
            window.dataLayer.push({
                event: 'select_item',
                ecommerce: {
                    item_list_name: lista,
                    items: [item],
                },
            });
        }
    }

    if (window.sjbTiendaEnlaces) {
        new EventosTiendaSjb(window.sjbTiendaEnlaces);
    }
})();
