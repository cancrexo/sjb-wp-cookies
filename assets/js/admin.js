/**
 * Pantalla de ajustes: toasts, peticiones REST y guardado por AJAX.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

/* sjb-confirm, 2026-12-11 */
window.sjbConfirm = window.sjbConfirm || (() => {
    /* Una sola cadena: la siguiente llamada espera a que cierre el diálogo anterior. */
    let cola = Promise.resolve();
    let contador = 0;

    return (entrada) => {
        const opciones = typeof entrada === 'string'
            ? { texto: entrada }
            : (entrada && typeof entrada === 'object' ? entrada : {});

        const titulo = String(opciones.titulo ?? '');
        const texto = String(opciones.texto ?? '');
        const aceptar = String(opciones.aceptar ?? '') || 'Aceptar';
        const cancelar = String(opciones.cancelar ?? '') || 'Cancelar';
        const peligro = opciones.peligro === true;

        const tarea = cola.then(() => new Promise((resolver) => {
            contador += 1;
            const id = 'sjb-confirm-' + contador;
            const previo = document.activeElement;

            const dialogo = document.createElement('dialog');
            dialogo.className = 'sjb-confirm';

            const caja = document.createElement('div');
            caja.className = 'sjb-confirm__caja';

            if (titulo !== '') {
                const encabezado = document.createElement('h2');
                encabezado.className = 'sjb-confirm__titulo';
                encabezado.id = id + '-titulo';
                encabezado.textContent = titulo;
                caja.appendChild(encabezado);
                dialogo.setAttribute('aria-labelledby', encabezado.id);
            }

            if (texto !== '') {
                const parrafo = document.createElement('p');
                parrafo.className = 'sjb-confirm__texto';
                parrafo.id = id + '-texto';
                parrafo.textContent = texto;
                caja.appendChild(parrafo);
                /* Sin título, el texto es el nombre. Con título, solo la descripción. */
                if (titulo === '') {
                    dialogo.setAttribute('aria-labelledby', parrafo.id);
                } else {
                    dialogo.setAttribute('aria-describedby', parrafo.id);
                }
            }

            const formulario = document.createElement('form');
            formulario.className = 'sjb-confirm__botones';
            /* method="dialog": el value del botón pulsado pasa a returnValue. */
            formulario.setAttribute('method', 'dialog');

            const botonCancelar = document.createElement('button');
            botonCancelar.type = 'submit';
            botonCancelar.value = 'cancelar';
            botonCancelar.className = 'sjb-confirm__boton sjb-confirm__boton--cancelar';
            botonCancelar.textContent = cancelar;

            const botonAceptar = document.createElement('button');
            botonAceptar.type = 'submit';
            botonAceptar.value = 'aceptar';
            botonAceptar.className = 'sjb-confirm__boton sjb-confirm__boton--aceptar'
                + (peligro ? ' sjb-confirm__boton--peligro' : '');
            botonAceptar.textContent = aceptar;

            /* autofocus: el navegador enfoca ese botón al abrir. Enter lo pulsa, sin listener propio. */
            if (peligro) {
                botonCancelar.autofocus = true;
            } else {
                botonAceptar.autofocus = true;
            }

            formulario.appendChild(botonCancelar);
            formulario.appendChild(botonAceptar);
            caja.appendChild(formulario);
            dialogo.appendChild(caja);

            /* Solo cierra si el botón se pulsó y se soltó en el propio dialog. */
            let pulsadoEnFondo = false;

            dialogo.addEventListener('mousedown', (evento) => {
                pulsadoEnFondo = evento.target === dialogo;
            });

            dialogo.addEventListener('click', (evento) => {
                if (pulsadoEnFondo && evento.target === dialogo) {
                    dialogo.close();
                }
            });

            dialogo.addEventListener('close', () => {
                const aceptado = dialogo.returnValue === 'aceptar';
                dialogo.remove();
                if (previo && typeof previo.focus === 'function' && document.contains(previo)) {
                    previo.focus();
                }
                resolver(aceptado);
            }, { once: true });

            document.body.appendChild(dialogo);
            try {
                dialogo.showModal();
            } catch (error) {
                dialogo.remove();
                throw error;
            }
        }));

        /* Un fallo no deja la cola parada: la llamada que venga detrás sigue. */
        cola = tarea.then(() => {}, () => {});
        return tarea;
    };
})();

(() => {
    'use strict';

    /**
     * Avisos flotantes de la pantalla de ajustes.
     */
    class AvisosSjb {
        /**
         * Crea el contenedor único de toasts.
         *
         * @param {Object} textos Textos traducidos. Usa cerrar.
         */
        constructor(textos) {
            this.textos = textos;
            this.contenedor = document.createElement('div');
            this.contenedor.className = 'sjb-avisos';
            this.contenedor.setAttribute('role', 'status');
            this.contenedor.setAttribute('aria-live', 'polite');
            document.body.appendChild(this.contenedor);
        }

        /**
         * Pinta un aviso. Éxito y aviso se cierran solos; el error, no.
         *
         * @param {'exito'|'aviso'|'error'} tipo
         * @param {string} mensaje
         * @param {string[]} detalles
         * @returns {HTMLElement}
         */
        mostrar(tipo, mensaje, detalles = []) {
            const aviso = document.createElement('div');
            aviso.className = 'sjb-aviso sjb-aviso-' + tipo;

            const texto = document.createElement('p');
            texto.className = 'sjb-aviso-mensaje';
            texto.textContent = mensaje;
            aviso.appendChild(texto);

            if (Array.isArray(detalles) && detalles.length > 0) {
                const lista = document.createElement('ul');
                lista.className = 'sjb-aviso-detalles';
                detalles.forEach((detalle) => {
                    const item = document.createElement('li');
                    item.textContent = String(detalle);
                    lista.appendChild(item);
                });
                aviso.appendChild(lista);
            }

            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'sjb-aviso-cerrar';
            boton.setAttribute('aria-label', this.textos.cerrar);
            boton.textContent = '\u00d7';
            boton.addEventListener('click', () => {
                this.cerrar(aviso);
            });
            aviso.appendChild(boton);

            this.contenedor.appendChild(aviso);
            aviso.getBoundingClientRect();
            aviso.classList.add('sjb-aviso-visible');

            const esperas = {
                exito: 4000,
                aviso: 8000,
            };
            if (Object.prototype.hasOwnProperty.call(esperas, tipo)) {
                window.setTimeout(() => {
                    this.cerrar(aviso);
                }, esperas[tipo]);
            }

            return aviso;
        }

        /**
         * Quita un aviso con una transición corta de salida.
         *
         * @param {HTMLElement} nodo
         */
        cerrar(nodo) {
            if (!(nodo instanceof HTMLElement) || nodo.dataset.cerrando === '1') {
                return;
            }

            nodo.dataset.cerrando = '1';
            nodo.classList.remove('sjb-aviso-visible');
            nodo.classList.add('sjb-aviso-sale');

            const quitar = () => {
                nodo.remove();
            };

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                quitar();
                return;
            }

            nodo.addEventListener('transitionend', quitar, { once: true });
            window.setTimeout(quitar, 300);
        }
    }

    /**
     * Peticiones REST de la pantalla de ajustes, con estado de carga.
     */
    class PeticionesSjb {
        /**
         * @param {Object} config raiz, nonce, tiempo y textos.
         * @param {AvisosSjb} avisos
         */
        constructor(config, avisos) {
            this.raiz = config.raiz;
            this.nonce = config.nonce;
            this.tiempo = config.tiempo;
            this.textos = config.textos;
            this.avisos = avisos;
            this.spinners = new WeakMap();
        }

        /**
         * POST JSON. Devuelve el JSON de la respuesta, o null si no llega.
         *
         * @param {string} ruta
         * @param {Object} datos
         * @param {HTMLElement|null} boton
         * @returns {Promise<Object|null>}
         */
        async enviar(ruta, datos, boton = null) {
            this.estadoCarga(boton, true);
            const controlador = new AbortController();
            const temporizador = window.setTimeout(() => {
                controlador.abort();
            }, this.tiempo);

            try {
                const respuesta = await fetch(this.raiz + ruta, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': this.nonce,
                    },
                    body: JSON.stringify(datos),
                    signal: controlador.signal,
                });

                let json = null;
                try {
                    json = await respuesta.json();
                } catch (errorLectura) {
                    json = null;
                }

                if (respuesta.status === 401 || respuesta.status === 403) {
                    this.avisos.mostrar('error', this.textos.errorPermiso);
                    return json;
                }

                if (respuesta.ok && json && json.ok === true) {
                    const mensaje = typeof json.mensaje === 'string' ? json.mensaje : '';
                    this.avisos.mostrar('exito', mensaje);
                    return json;
                }

                if (respuesta.ok && json && json.ok === false) {
                    const mensaje = typeof json.mensaje === 'string' ? json.mensaje : '';
                    const detalles = Array.isArray(json.errores)
                        ? json.errores.map((item) => String(item))
                        : [];
                    this.avisos.mostrar('aviso', mensaje, detalles);
                    return json;
                }

                let mensajeError = this.textos.errorDesconocido;
                if (json && typeof json.mensaje === 'string' && json.mensaje !== '') {
                    mensajeError = json.mensaje;
                } else if (json && typeof json.message === 'string' && json.message !== '') {
                    mensajeError = json.message;
                }
                this.avisos.mostrar('error', mensajeError);
                return json;
            } catch (error) {
                const esTiempo = !!error && error.name === 'AbortError';
                this.avisos.mostrar('error', esTiempo ? this.textos.errorTiempo : this.textos.errorRed);
                return null;
            } finally {
                window.clearTimeout(temporizador);
                this.estadoCarga(boton, false);
            }
        }

        /**
         * Desactiva el botón, cambia su texto y muestra el spinner de WordPress.
         *
         * @param {HTMLElement|null} boton
         * @param {boolean} activo
         */
        estadoCarga(boton, activo) {
            if (boton === null) {
                return;
            }

            const esEntrada = boton instanceof HTMLInputElement;
            const escribir = (texto) => {
                if (esEntrada) {
                    boton.value = texto;
                    return;
                }
                boton.textContent = texto;
            };

            if (activo) {
                if (!('textoOriginal' in boton.dataset)) {
                    boton.dataset.textoOriginal = esEntrada ? boton.value : boton.textContent;
                }
                boton.disabled = true;
                escribir(this.textos.guardando);

                if (!this.spinners.has(boton)) {
                    const spinner = document.createElement('span');
                    spinner.className = 'spinner is-active';
                    // El .spinner del núcleo flota a la derecha. Aquí va junto al botón.
                    spinner.style.float = 'none';
                    spinner.style.marginTop = '0';
                    spinner.setAttribute('aria-hidden', 'true');
                    boton.insertAdjacentElement('afterend', spinner);
                    this.spinners.set(boton, spinner);
                }
                return;
            }

            boton.disabled = false;
            if ('textoOriginal' in boton.dataset) {
                escribir(boton.dataset.textoOriginal);
                delete boton.dataset.textoOriginal;
            }

            const spinner = this.spinners.get(boton);
            if (spinner) {
                spinner.remove();
                this.spinners.delete(boton);
            }
        }
    }

    /**
     * Muestra u oculta la fila de un campo según el interruptor del que depende.
     *
     * El atributo hidden no saca el campo del formulario: se sigue enviando.
     */
    class DependenciasSjb {
        /**
         * @param {Object<string, string[]>} dependencias Interruptor y campos que dependen de él.
         */
        constructor(dependencias) {
            this.dependencias = dependencias && typeof dependencias === 'object' ? dependencias : {};
            this.aplicar();

            Object.keys(this.dependencias).forEach((clave) => {
                const interruptor = document.getElementById('sjb-wp-cookies-' + clave);
                if (!interruptor || interruptor.type !== 'checkbox') {
                    return;
                }

                interruptor.addEventListener('change', () => {
                    this.aplicar();
                });
            });
        }

        /**
         * Pone o quita hidden en la fila de cada campo dependiente.
         */
        aplicar() {
            Object.keys(this.dependencias).forEach((clave) => {
                const interruptor = document.getElementById('sjb-wp-cookies-' + clave);
                if (!interruptor || interruptor.type !== 'checkbox') {
                    return;
                }

                const campos = this.dependencias[clave];
                if (!Array.isArray(campos)) {
                    return;
                }

                campos.forEach((claveCampo) => {
                    if (typeof claveCampo !== 'string' || claveCampo === '') {
                        return;
                    }

                    const campo = document.getElementById('sjb-wp-cookies-' + claveCampo);
                    const fila = campo && typeof campo.closest === 'function' ? campo.closest('tr') : null;
                    if (!fila) {
                        return;
                    }

                    if (interruptor.checked) {
                        fila.removeAttribute('hidden');
                    } else {
                        fila.setAttribute('hidden', '');
                    }
                });
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Si la página ya tiene texto, el formulario trae el mensaje en data-confirmar.
        // Cancelar no envía. Una página vacía no pregunta. submit() no vuelve a disparar este listener.
        document.querySelectorAll('form.sjb-wp-cookies-insertar-politica').forEach((formulario) => {
            formulario.addEventListener('submit', async (evento) => {
                const mensaje = formulario.dataset.confirmar;
                if (typeof mensaje !== 'string' || mensaje === '') {
                    return;
                }

                evento.preventDefault();

                const textos = window.sjbWpCookiesAdmin && window.sjbWpCookiesAdmin.textos
                    ? window.sjbWpCookiesAdmin.textos
                    : {};
                const aceptado = await sjbConfirm({
                    titulo: textos.insertarTitulo,
                    texto: mensaje,
                    aceptar: textos.insertarAceptar,
                    cancelar: textos.cancelar,
                    peligro: true,
                });
                if (aceptado) {
                    formulario.submit();
                }
            });
        });

        const config = window.sjbWpCookiesAdmin;
        if (!config) {
            return;
        }

        const avisos = new AvisosSjb(config.textos);
        const peticiones = new PeticionesSjb(config, avisos);
        new DependenciasSjb(config.dependencias);
        const prefijo = 'sjb_wp_cookies[';

        /**
         * Escribe en el campo el valor ya guardado.
         *
         * @param {HTMLInputElement|HTMLTextAreaElement|HTMLSelectElement} campo
         * @param {*} valor
         */
        const aplicarValor = (campo, valor) => {
            if (campo.type === 'checkbox') {
                campo.checked = valor === true || valor === 1 || valor === '1';
                return;
            }

            campo.value = valor === null || valor === undefined ? '' : String(valor);
        };

        document.querySelectorAll('form.sjb-wp-cookies-form').forEach((formulario) => {
            formulario.addEventListener('submit', async (evento) => {
                evento.preventDefault();

                const datos = new FormData(formulario);
                let pestana = '';
                let idioma = '';
                const valores = {};

                datos.forEach((valor, nombre) => {
                    if (typeof valor !== 'string' || !nombre.startsWith(prefijo) || !nombre.endsWith(']')) {
                        return;
                    }

                    const clave = nombre.slice(prefijo.length, -1);
                    if (clave === '_pestana') {
                        pestana = valor;
                        return;
                    }

                    if (clave === '_idioma') {
                        idioma = valor;
                        return;
                    }

                    valores[clave] = valor;
                });

                // El enlace a la política solo sale donde esté el shortcode. Un mensaje
                // propio que no lo lleve pide confirmación: Cancelar no envía nada.
                // El campo vacío usa el texto por defecto, que ya lo incluye.
                if (
                    pestana === 'banner'
                    && typeof config.shortcodePolitica === 'string'
                    && config.shortcodePolitica !== ''
                ) {
                    const mensaje = typeof valores.mensaje === 'string' ? valores.mensaje.trim() : '';
                    if (mensaje !== '' && !mensaje.includes('[' + config.shortcodePolitica)) {
                        if (!await sjbConfirm({
                            titulo: config.textos.avisoTitulo,
                            texto: config.textos.avisoPolitica,
                            aceptar: config.textos.avisoAceptar,
                            cancelar: config.textos.cancelar,
                        })) {
                            return;
                        }
                    }
                }

                const boton = formulario.querySelector('[type="submit"]');
                const respuesta = await peticiones.enviar('ajustes', { pestana, idioma, valores }, boton);
                if (!respuesta || !respuesta.datos || typeof respuesta.datos.valores !== 'object' || respuesta.datos.valores === null) {
                    return;
                }

                Object.entries(respuesta.datos.valores).forEach(([clave, valor]) => {
                    const campo = formulario.elements.namedItem(prefijo + clave + ']');
                    const nodo = campo instanceof RadioNodeList ? campo[0] : campo;
                    if (!(nodo instanceof HTMLInputElement || nodo instanceof HTMLTextAreaElement || nodo instanceof HTMLSelectElement)) {
                        return;
                    }

                    aplicarValor(nodo, valor);
                });
            });
        });
    });
})();
