<?php
/**
 * Pantalla de ajustes, saneado y avisos de conflicto.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Enums\Pestana;
use SJB\WpCookies\Enums\Posicion;
use SJB\WpCookies\Enums\PosicionBoton;
use SJB\WpCookies\Enums\Retardo;
use SJB\WpCookies\Traits\Singleton;

defined('ABSPATH') || exit;

/**
 * Ajustes → SJB WP Cookies.
 */
class Admin {
    use Singleton;

    private const string GANCHO = 'settings_page_' . Plugin::SLUG;

    /**
     * Valor de ejemplo de la variable «ID Analytics» en los JSON de gtm/.
     */
    private const string ID_ANALYTICS_EJEMPLO = 'G-XXXXXXXXXX';

    /**
     * Formato de un ID de medición de GA4: exactamente 10 caracteres alfanuméricos después de G-.
     */
    private const string PATRON_ID_ANALYTICS = '/^G-[A-Z0-9]{10}$/';

    /**
     * Equivalente para el atributo pattern del navegador: exactamente 10 caracteres alfanuméricos después de G-.
     * Debe mantenerse alineado con PATRON_ID_ANALYTICS, que sigue siendo el que manda.
     */
    private const string PATRON_ID_ANALYTICS_HTML = '\s*[Gg]-[A-Za-z0-9]{10}\s*';

    /**
     * Acción de admin-post.php para descargar el contenedor.
     */
    private const string ACCION_DESCARGAR_GTM = 'sjb_wp_cookies_descargar_gtm';

    /**
     * Fichero de origen en gtm/ y nombre de la descarga, por variante.
     *
     * @var array<string, array{fichero: string, descarga: string}>
     */
    private const array CONTENEDORES_GTM = [
        'tienda' => [
            'fichero' => 'tienda.json',
            'descarga' => 'sjb-wp-cookies-tienda.json',
        ],
        'wordpress' => [
            'fichero' => 'base.json',
            'descarga' => 'sjb-wp-cookies-wordpress.json',
        ],
    ];

    /**
     * Último array ya saneado en esta petición.
     *
     * Si la opción aún no está en la base de datos, o sigue igual que los
     * valores por defecto, update_option() llama a add_option() y WordPress
     * vuelve a pasar el resultado por sanitize_option(). Esa segunda pasada
     * ya no trae _pestana ni _idioma: hay que devolver el mismo array, no los valores viejos.
     *
     * @var array<string, mixed>|null
     */
    private ?array $saneado = null;

    /**
     * Textos por defecto de la petición, leídos una sola vez.
     *
     * Sirven para saber qué claves son traducibles y, sin Polylang, para el
     * texto en gris. Con Polylang el placeholder sale en el idioma que se edita.
     *
     * @var array<string, string>|null
     */
    private ?array $textosPorDefecto = null;

    /**
     * HTML admitido en el mensaje del aviso y en las descripciones de las categorías.
     *
     * @var array<string, array<string, bool>>
     */
    public const array HTML_PERMITIDO = [
        'a' => [
            'href' => true,
            'target' => true,
            'rel' => true,
        ],
        'strong' => [],
        'em' => [],
        'br' => [],
    ];

    /**
     * Registra el menú, los ajustes, los avisos y la descarga del contenedor.
     */
    protected function inicializar(): void {
        add_action('admin_menu', [$this, 'anadirMenu']);
        add_action('admin_init', [$this, 'registrarAjustes']);
        add_action('admin_notices', [$this, 'avisosConflicto']);
        add_action('admin_enqueue_scripts', [$this, 'encolar']);
        add_action('admin_post_' . self::ACCION_DESCARGAR_GTM, [$this, 'descargarContenedor']);
        add_filter(
            'plugin_action_links_' . plugin_basename(Plugin::ruta()),
            [$this, 'enlaceAjustes']
        );
    }

    /**
     * Añade la página en Ajustes.
     */
    public function anadirMenu(): void {
        add_options_page(
            __('SJB WP Cookies', 'sjb-wp-cookies'),
            __('SJB WP Cookies', 'sjb-wp-cookies'),
            'manage_options',
            Plugin::SLUG,
            [$this, 'pantalla']
        );
    }

    /**
     * Añade «Ajustes» al principio de los enlaces del plugin.
     *
     * @param array<int|string, string> $enlaces
     * @return array<int|string, string>
     */
    public function enlaceAjustes(array $enlaces): array {
        $url = add_query_arg(
            ['page' => Plugin::SLUG],
            admin_url('options-general.php')
        );
        $enlace = '<a href="' . esc_url($url) . '">' . esc_html__('Ajustes', 'sjb-wp-cookies') . '</a>';
        array_unshift($enlaces, $enlace);

        return $enlaces;
    }

    /**
     * Definición única de los campos de una pestaña.
     *
     * Estado no tiene campos. Necesarias y analítica son fijas: no se guardan.
     * Banner y Categorías indican en cada campo la sección (id y título).
     * General no lleva esa clave: sigue en una sola sección sin título.
     * La clave opcional «depende» es el interruptor que muestra ese campo.
     *
     * @return list<array<string, mixed>>
     */
    public function campos(Pestana $pestana): array {
        $etiquetas = static function (array $casos): array {
            $opciones = [];
            foreach ($casos as $caso) {
                $opciones[$caso->value] = $caso->etiqueta();
            }

            return $opciones;
        };

        $shortcode = sprintf('[%s]', Frontend::SHORTCODE_POLITICA);
        $vacio = __('Vacío: se usa el texto de ejemplo que se ve en gris, en el idioma de cada página.', 'sjb-wp-cookies');
        $ayudaHtml = __('Admite enlaces, negrita, cursiva y saltos de línea.', 'sjb-wp-cookies') . ' ' . $vacio;
        $secTextos = [
            'id' => 'textos',
            'titulo' => __('Textos del aviso', 'sjb-wp-cookies'),
        ];
        $secTextosConfiguracion = [
            'id' => 'textos_configuracion',
            'titulo' => __('Textos de la ventana de configuración', 'sjb-wp-cookies'),
        ];
        $secAspecto = [
            'id' => 'aspecto',
            'titulo' => __('Aspecto del aviso', 'sjb-wp-cookies'),
        ];
        $secFlotante = [
            'id' => 'flotante',
            'titulo' => __('Botón flotante', 'sjb-wp-cookies'),
        ];
        $secNecesarias = [
            'id' => 'necesarias',
            'titulo' => __('Necesarias', 'sjb-wp-cookies'),
        ];
        $secAnalitica = [
            'id' => 'analitica',
            'titulo' => __('Analítica', 'sjb-wp-cookies'),
        ];
        $secMarketing = [
            'id' => 'marketing',
            'titulo' => __('Marketing', 'sjb-wp-cookies'),
        ];
        $secPreferencias = [
            'id' => 'preferencias',
            'titulo' => __('Preferencias', 'sjb-wp-cookies'),
        ];

        return match ($pestana) {
            Pestana::GENERAL => [
                [
                    'clave' => 'contenedor',
                    'tipo' => 'texto',
                    'clase' => 'sjb-wp-cookies-id-mayusculas',
                    'etiqueta' => __('ID del contenedor', 'sjb-wp-cookies'),
                    'descripcion' => __('Formato GTM-XXXXXXX. Sin un ID válido no se carga Tag Manager.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'pagina_politica',
                    'tipo' => 'pagina',
                    'etiqueta' => __('Página de la política de cookies', 'sjb-wp-cookies'),
                    'descripcion' => sprintf(
                        /* translators: %s: shortcode de la política de cookies, entre corchetes. */
                        __('El shortcode %s enlaza a esta página. Úsalo en el mensaje del banner.', 'sjb-wp-cookies'),
                        $shortcode
                    ) . ' ' . __(
                        'Con Polylang, elige la página en el idioma principal: en los demás idiomas se enlaza su traducción y, si no la tiene, esta.',
                        'sjb-wp-cookies'
                    ),
                ],
                [
                    'clave' => 'version_politica',
                    'tipo' => 'numero',
                    'etiqueta' => __('Versión de la política', 'sjb-wp-cookies'),
                    'descripcion' => __('Sube este número para volver a pedir el consentimiento a todos los visitantes.', 'sjb-wp-cookies'),
                    'min' => 1,
                ],
                [
                    'clave' => 'meses',
                    'tipo' => 'numero',
                    'etiqueta' => __('Duración de la elección (meses)', 'sjb-wp-cookies'),
                    'descripcion' => __('De 1 a 24 meses.', 'sjb-wp-cookies'),
                    'min' => 1,
                    'max' => 24,
                ],
                [
                    'clave' => 'retardo',
                    'tipo' => 'selector',
                    'etiqueta' => __('Carga diferida', 'sjb-wp-cookies'),
                    'opciones' => $etiquetas(Retardo::cases()),
                    'enum' => Retardo::class,
                ],
                [
                    'clave' => 'borrar_al_desinstalar',
                    'tipo' => 'interruptor',
                    'etiqueta' => __('Borrar los datos al desinstalar', 'sjb-wp-cookies'),
                    'descripcion' => __('Si lo activas, al desinstalar el plugin se borran todos sus ajustes y textos, de todos los idiomas. Si no, se conservan por si lo vuelves a instalar. Las cookies que ya tienen los visitantes en su navegador no se pueden borrar: caducan solas.', 'sjb-wp-cookies'),
                ],
            ],
            Pestana::CATEGORIAS => [
                [
                    'clave' => 'necesarias',
                    'tipo' => 'fijo',
                    'etiqueta' => __('Necesarias', 'sjb-wp-cookies'),
                    'texto' => __('Siempre activa: el visitante no puede desactivarla.', 'sjb-wp-cookies'),
                    'seccion' => $secNecesarias,
                ],
                [
                    'clave' => 'desc_necesarias',
                    'tipo' => 'html',
                    'etiqueta' => __('Descripción de las necesarias', 'sjb-wp-cookies'),
                    'descripcion' => $ayudaHtml,
                    'seccion' => $secNecesarias,
                ],
                [
                    'clave' => 'analitica',
                    'tipo' => 'fijo',
                    'etiqueta' => __('Analítica', 'sjb-wp-cookies'),
                    'texto' => __('Siempre se muestra en el banner: el visitante decide si la acepta.', 'sjb-wp-cookies'),
                    'seccion' => $secAnalitica,
                ],
                [
                    'clave' => 'desc_analitica',
                    'tipo' => 'html',
                    'etiqueta' => __('Descripción de la analítica', 'sjb-wp-cookies'),
                    'descripcion' => $ayudaHtml,
                    'seccion' => $secAnalitica,
                ],
                [
                    'clave' => 'marketing',
                    'tipo' => 'interruptor',
                    'etiqueta' => __('Marketing', 'sjb-wp-cookies'),
                    'descripcion' => __('Desactivada: las señales de anuncios quedan siempre denegadas.', 'sjb-wp-cookies'),
                    'seccion' => $secMarketing,
                ],
                [
                    'clave' => 'desc_marketing',
                    'tipo' => 'html',
                    'etiqueta' => __('Descripción del marketing', 'sjb-wp-cookies'),
                    'descripcion' => $ayudaHtml,
                    'seccion' => $secMarketing,
                    'depende' => 'marketing',
                ],
                [
                    'clave' => 'preferencias',
                    'tipo' => 'interruptor',
                    'etiqueta' => __('Preferencias', 'sjb-wp-cookies'),
                    'descripcion' => __('Desactivada: la señal de personalización queda siempre denegada.', 'sjb-wp-cookies'),
                    'seccion' => $secPreferencias,
                ],
                [
                    'clave' => 'desc_preferencias',
                    'tipo' => 'html',
                    'etiqueta' => __('Descripción de las preferencias', 'sjb-wp-cookies'),
                    'descripcion' => $ayudaHtml,
                    'seccion' => $secPreferencias,
                    'depende' => 'preferencias',
                ],
            ],
            Pestana::BANNER => [
                [
                    'clave' => 'titulo',
                    'tipo' => 'texto',
                    'etiqueta' => __('Título', 'sjb-wp-cookies'),
                    'descripcion' => $vacio,
                    'seccion' => $secTextos,
                ],
                [
                    'clave' => 'mensaje',
                    'tipo' => 'html',
                    'etiqueta' => __('Mensaje', 'sjb-wp-cookies'),
                    'descripcion' => sprintf(
                        /* translators: 1: shortcode de la política de cookies, entre corchetes. 2: aviso de texto vacío. */
                        __('Obligatorio: escribe %1$s donde quieras que salga el enlace a la política de cookies. Sin él, el banner no enlaza a la política, y la AEPD (Agencia Española de Protección de Datos) lo exige. Admite enlaces, negrita, cursiva y saltos de línea. %2$s', 'sjb-wp-cookies'),
                        $shortcode,
                        $vacio
                    ),
                    'seccion' => $secTextos,
                ],
                [
                    'clave' => 'boton_aceptar',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Aceptar', 'sjb-wp-cookies'),
                    'descripcion' => $vacio,
                    'seccion' => $secTextos,
                ],
                [
                    'clave' => 'boton_rechazar',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Rechazar', 'sjb-wp-cookies'),
                    'descripcion' => $vacio,
                    'seccion' => $secTextos,
                ],
                [
                    'clave' => 'boton_configurar',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Configurar', 'sjb-wp-cookies'),
                    'descripcion' => $vacio,
                    'seccion' => $secTextos,
                ],
                [
                    'clave' => 'titulo_configuracion',
                    'tipo' => 'texto',
                    'etiqueta' => __('Título', 'sjb-wp-cookies'),
                    'descripcion' => $vacio,
                    'seccion' => $secTextosConfiguracion,
                ],
                [
                    'clave' => 'boton_guardar',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Guardar', 'sjb-wp-cookies'),
                    'descripcion' => $vacio,
                    'seccion' => $secTextosConfiguracion,
                ],
                [
                    'clave' => 'boton_aceptar_todo',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Aceptar todo', 'sjb-wp-cookies'),
                    'descripcion' => $vacio,
                    'seccion' => $secTextosConfiguracion,
                ],
                [
                    'clave' => 'boton_rechazar_todo',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Rechazar todo', 'sjb-wp-cookies'),
                    'descripcion' => $vacio,
                    'seccion' => $secTextosConfiguracion,
                ],
                [
                    'clave' => 'siempre_activa',
                    'tipo' => 'texto',
                    'etiqueta' => __('Texto «Siempre activa»', 'sjb-wp-cookies'),
                    'descripcion' => __('Sale junto a las cookies necesarias.', 'sjb-wp-cookies') . ' ' . $vacio,
                    'seccion' => $secTextosConfiguracion,
                ],
                [
                    'clave' => 'posicion',
                    'tipo' => 'selector',
                    'etiqueta' => __('Posición del aviso', 'sjb-wp-cookies'),
                    'descripcion' => __('Barra arriba o abajo: la página sigue visible. Ventana en el centro: con un fondo semitransparente.', 'sjb-wp-cookies'),
                    'opciones' => $etiquetas(Posicion::cases()),
                    'enum' => Posicion::class,
                    'seccion' => $secAspecto,
                ],
                [
                    'clave' => 'boton_flotante',
                    'tipo' => 'interruptor',
                    'etiqueta' => __('Botón flotante', 'sjb-wp-cookies'),
                    'descripcion' => __('Muestra abajo un botón redondo con un icono de cookie para que el visitante pueda cambiar su elección. Solo sale cuando ya ha elegido. Si ya tienes el enlace «Configurar cookies» en el pie o en el menú, no hace falta.', 'sjb-wp-cookies'),
                    'seccion' => $secFlotante,
                ],
                [
                    'clave' => 'posicion_boton',
                    'tipo' => 'selector',
                    'etiqueta' => __('Posición del botón flotante', 'sjb-wp-cookies'),
                    'descripcion' => __('Abajo a la izquierda por defecto: a la derecha suele estar el botón de WhatsApp o del chat.', 'sjb-wp-cookies'),
                    'opciones' => $etiquetas(PosicionBoton::cases()),
                    'enum' => PosicionBoton::class,
                    'seccion' => $secFlotante,
                    'depende' => 'boton_flotante',
                ],
            ],
            Pestana::ESTADO => [],
        };
    }

    /**
     * Registra la opción y, en cada pestaña, sus secciones y campos.
     *
     * La sección sale de la clave opcional «seccion» del campo. Si no la trae,
     * como en General, todos los campos van a una sola sección con título vacío.
     * Se crea una sección nueva solo cuando cambia el id, en el orden de campos().
     */
    public function registrarAjustes(): void {
        register_setting(Plugin::SLUG, Plugin::OPCION, [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanear'],
            'default' => Ajustes::valoresPorDefecto(),
            'show_in_rest' => false,
        ]);

        foreach (Pestana::cases() as $pestana) {
            if ($pestana === Pestana::ESTADO) {
                continue;
            }

            $pagina = Plugin::SLUG . '-' . $pestana->value;
            $seccionRegistrada = '';

            foreach ($this->campos($pestana) as $campo) {
                $seccion = $campo['seccion'] ?? null;
                if (is_array($seccion) && is_string($seccion['id'] ?? null) && $seccion['id'] !== '') {
                    $idSeccion = $seccion['id'];
                    $tituloSeccion = is_string($seccion['titulo'] ?? null) ? $seccion['titulo'] : '';
                } else {
                    $idSeccion = $pestana->value;
                    $tituloSeccion = '';
                }

                if ($idSeccion !== $seccionRegistrada) {
                    add_settings_section(
                        $idSeccion,
                        esc_html($tituloSeccion),
                        static function (): void {
                        },
                        $pagina
                    );
                    $seccionRegistrada = $idSeccion;
                }

                $campo['label_for'] = Plugin::SLUG . '-' . $campo['clave'];
                add_settings_field(
                    $campo['clave'],
                    esc_html($campo['etiqueta']),
                    [$this, 'pintarCampo'],
                    $pagina,
                    $idSeccion,
                    $campo
                );
            }
        }
    }

    /**
     * Slug de idioma de la entrada, o cadena vacía si no vale.
     *
     * Sin Polylang se ignora. Con Polylang, solo se acepta un slug de la lista.
     */
    public function normalizarIdioma(mixed $bruto): string {
        if (!function_exists('pll_languages_list')) {
            return '';
        }

        $candidato = sanitize_key(is_string($bruto) ? $bruto : '');
        if ($candidato === '') {
            return '';
        }

        $slugs = pll_languages_list(['fields' => 'slug']);
        if (!is_array($slugs) || !in_array($candidato, $slugs, true)) {
            return '';
        }

        return $candidato;
    }

    /**
     * Valida la entrada y devuelve la opción completa, solo con claves conocidas.
     *
     * Con _pestana válida (el formulario): sanea todos los campos de esa pestaña.
     * Un interruptor que no llega vale false. El resto de pestañas no cambia.
     *
     * Sin _pestana, o con una que no existe (wp option update, update_option()):
     * recorre los campos de todas las pestañas y solo sanea las claves presentes.
     * Las que no llegan, interruptores incluidos, conservan su valor.
     *
     * Con Polylang, _idioma elige dónde se guardan los textos traducibles.
     * Vacío: no se tocan (un campo disabled no se envía y no debe borrar nada).
     * Idioma principal: clave plana. Otro idioma: traducciones[idioma][clave].
     * Sin Polylang, _idioma se ignora y el texto se guarda en la clave plana.
     * La clave traducciones no se lee de la entrada: se conserva y solo se
     * escribe desde esos campos.
     *
     * add_option() puede volver a llamar con el array ya saneado. Esa segunda
     * pasada se devuelve igual, sin pasar otra vez por los campos.
     *
     * Si la entrada no es un array, se devuelve la opción actual.
     * options.php ya aplica wp_unslash() antes de llegar aquí.
     *
     * @return array<string, mixed>
     */
    public function sanear(mixed $entrada): array {
        if (is_array($entrada) && is_array($this->saneado) && $entrada == $this->saneado) {
            return $this->saneado;
        }

        $defecto = Ajustes::valoresPorDefecto();
        $actual = Ajustes::instancia()->todos();

        if (!is_array($entrada)) {
            return $actual;
        }

        $bruta = $entrada['_pestana'] ?? '';
        $pestana = Pestana::tryFrom(sanitize_key(is_string($bruta) ? $bruta : ''));

        if ($pestana instanceof Pestana) {
            $campos = $this->campos($pestana);
            $soloPresentes = false;
        } else {
            $campos = [];
            foreach (Pestana::cases() as $caso) {
                $campos = array_merge($campos, $this->campos($caso));
            }
            $soloPresentes = true;
        }

        $resultado = $actual;
        $polylang = function_exists('pll_languages_list');
        $idioma = $polylang ? $this->normalizarIdioma($entrada['_idioma'] ?? null) : '';
        $principal = $polylang ? Textos::instancia()->idiomaPrincipal() : '';

        foreach ($campos as $campo) {
            $clave = $campo['clave'];
            if (!array_key_exists($clave, $defecto)) {
                continue;
            }

            if ($soloPresentes && !array_key_exists($clave, $entrada)) {
                continue;
            }

            if ($polylang && $this->esTextoTraducible($campo)) {
                // Un campo disabled no se envía. Tratarlo como vacío borraría el texto.
                if ($idioma === '') {
                    continue;
                }

                $saneado = $this->sanearValor($campo, $entrada[$clave] ?? null);
                if ($idioma === $principal) {
                    $resultado[$clave] = $saneado;
                    continue;
                }

                if (!is_array($resultado['traducciones'] ?? null)) {
                    $resultado['traducciones'] = [];
                }

                $delIdioma = $resultado['traducciones'][$idioma] ?? [];
                if (!is_array($delIdioma)) {
                    $delIdioma = [];
                }

                $delIdioma[$clave] = $saneado;
                $resultado['traducciones'][$idioma] = $delIdioma;
                continue;
            }

            $resultado[$clave] = $this->sanearValor($campo, $entrada[$clave] ?? null);
        }

        $this->saneado = array_intersect_key($resultado, $defecto);

        return $this->saneado;
    }

    /**
     * Pantalla de ajustes de la pestaña actual.
     */
    public function pantalla(): void {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('No tienes permiso para ver estos ajustes.', 'sjb-wp-cookies'),
                '',
                ['response' => 403]
            );
        }

        $pestana = Pestana::desdePeticion();

        echo '<div class="wrap">';
        echo '<h1>' . esc_html(get_admin_page_title()) . '</h1>';

        echo '<nav class="nav-tab-wrapper">';
        foreach (Pestana::cases() as $caso) {
            $url = add_query_arg(
                [
                    'page' => Plugin::SLUG,
                    'tab' => $caso->value,
                ],
                admin_url('options-general.php')
            );
            $clase = 'nav-tab' . ($caso === $pestana ? ' nav-tab-active' : '');
            echo '<a href="' . esc_url($url) . '" class="' . esc_attr($clase) . '">'
                . esc_html($caso->etiqueta())
                . '</a>';
        }
        echo '</nav>';
        settings_errors();

        if ($pestana === Pestana::ESTADO) {
            $this->pintarEstado();
            echo '</div>';

            return;
        }

        if (function_exists('pll_languages_list')) {
            $hayTraducibles = false;
            foreach ($this->campos($pestana) as $campo) {
                if ($this->esTextoTraducible($campo)) {
                    $hayTraducibles = true;
                    break;
                }
            }

            if ($hayTraducibles) {
                $idioma = Textos::instancia()->idioma();
                if ($idioma === '') {
                    echo '<div class="notice notice-warning inline"><p>';
                    echo esc_html__(
                        'Estás viendo todos los idiomas. Elige un idioma en la barra superior para editar los textos.',
                        'sjb-wp-cookies'
                    );
                    echo '</p></div>';
                } else {
                    $nombre = Textos::instancia()->datoIdioma($idioma, 'name');
                    if ($nombre === '') {
                        $nombre = $idioma;
                    }

                    echo '<div class="notice notice-info inline"><p>';
                    echo esc_html(sprintf(
                        /* translators: %s: nombre del idioma. */
                        __('Textos del idioma: %s.', 'sjb-wp-cookies'),
                        $nombre
                    ));
                    echo '</p></div>';
                }
            }
        }

        echo '<form class="sjb-wp-cookies-form" action="' . esc_url(admin_url('options.php')) . '" method="post">';
        settings_fields(Plugin::SLUG);
        echo '<input type="hidden" name="' . esc_attr(Plugin::OPCION . '[_pestana]') . '" value="'
            . esc_attr($pestana->value) . '">';
        if (function_exists('pll_languages_list')) {
            echo '<input type="hidden" name="' . esc_attr(Plugin::OPCION . '[_idioma]') . '" value="'
                . esc_attr(Textos::instancia()->idioma()) . '">';
        }
        do_settings_sections(Plugin::SLUG . '-' . $pestana->value);
        submit_button();
        echo '</form>';
        echo '</div>';
    }

    /**
     * True si el campo es un texto que, con Polylang, se guarda por idioma.
     *
     * Basta con las claves de porDefecto(): el idioma no cambia qué campos lo son.
     * El contenedor es texto, pero no está en esa lista.
     *
     * @param array<string, mixed> $campo
     */
    public function esTextoTraducible(array $campo): bool {
        $tipo = (string) ($campo['tipo'] ?? '');
        if ($tipo !== 'texto' && $tipo !== 'area' && $tipo !== 'html') {
            return false;
        }

        if ($this->textosPorDefecto === null) {
            $this->textosPorDefecto = Textos::instancia()->porDefecto();
        }

        return array_key_exists((string) ($campo['clave'] ?? ''), $this->textosPorDefecto);
    }

    /**
     * Pinta un campo según su tipo.
     *
     * @param array<string, mixed> $campo
     */
    public function pintarCampo(array $campo): void {
        $clave = (string) $campo['clave'];
        $tipo = (string) $campo['tipo'];
        $id = Plugin::SLUG . '-' . $clave;
        $nombre = Plugin::OPCION . '[' . $clave . ']';
        $valor = Ajustes::instancia()->todos()[$clave] ?? '';
        $opcionesHtml = '';
        $desactivado = '';
        $placeholder = '';

        if ($this->esTextoTraducible($campo)) {
            if (function_exists('pll_languages_list')) {
                $textos = Textos::instancia();
                $idioma = $textos->idioma();
                if ($idioma === '') {
                    $valor = Ajustes::instancia()->texto($clave);
                    $idiomaPlaceholder = $textos->idiomaPrincipal();
                    $desactivado = ' disabled';
                } else {
                    $valor = Ajustes::instancia()->texto($clave, $idioma);
                    $idiomaPlaceholder = $idioma;
                }

                $defecto = $textos->porDefecto($idiomaPlaceholder);
                if (isset($defecto[$clave])) {
                    $placeholder = ' placeholder="' . esc_attr($defecto[$clave]) . '"';
                }
            } elseif (isset($this->textosPorDefecto[$clave])) {
                $placeholder = ' placeholder="' . esc_attr($this->textosPorDefecto[$clave]) . '"';
            }
        }

        if ($tipo === 'selector' && is_array($campo['opciones'] ?? null)) {
            foreach ($campo['opciones'] as $opcion => $etiqueta) {
                $opcionesHtml .= sprintf(
                    '<option value="%1$s"%2$s>%3$s</option>',
                    esc_attr((string) $opcion),
                    selected(is_scalar($valor) ? (string) $valor : '', (string) $opcion, false),
                    esc_html((string) $etiqueta)
                );
            }
        }

        $argumentosPagina = [];
        if ($tipo === 'pagina') {
            $argumentosPagina = [
                'name' => $nombre,
                'id' => $id,
                'selected' => is_numeric($valor) ? (int) $valor : 0,
                'show_option_none' => __('— Ninguna —', 'sjb-wp-cookies'),
                'option_none_value' => '0',
                'echo' => 0,
            ];
            $idiomaPrincipal = Textos::instancia()->idiomaPrincipal();
            if ($idiomaPrincipal !== '') {
                // Siempre las páginas del idioma principal: si no, al guardar se pierde la elegida.
                $argumentosPagina['lang'] = $idiomaPrincipal;
            }
        }

        $html = match ($tipo) {
            'texto' => sprintf(
                '<input type="text" class="regular-text%6$s" id="%1$s" name="%2$s" value="%3$s"%4$s%5$s>',
                esc_attr($id),
                esc_attr($nombre),
                esc_attr(is_string($valor) ? $valor : ''),
                $placeholder,
                $desactivado,
                is_string($campo['clase'] ?? null) && $campo['clase'] !== '' ? ' ' . esc_attr($campo['clase']) : ''
            ),
            'area', 'html' => sprintf(
                '<textarea class="large-text" rows="%1$d" id="%2$s" name="%3$s"%5$s%6$s>%4$s</textarea>',
                $tipo === 'html' ? 8 : 4,
                esc_attr($id),
                esc_attr($nombre),
                esc_textarea(is_string($valor) ? $valor : ''),
                $placeholder,
                $desactivado
            ),
            'numero' => sprintf(
                '<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$d" min="%4$d"%5$s step="1">',
                esc_attr($id),
                esc_attr($nombre),
                is_numeric($valor) ? (int) $valor : 0,
                (int) ($campo['min'] ?? 0),
                isset($campo['max']) ? ' max="' . esc_attr((string) (int) $campo['max']) . '"' : ''
            ),
            'selector' => '<select id="' . esc_attr($id) . '" name="' . esc_attr($nombre) . '">'
                . $opcionesHtml
                . '</select>',
            'interruptor' => sprintf(
                '<input type="checkbox" class="sjb-switch" role="switch" id="%1$s" name="%2$s" value="1"%3$s>',
                esc_attr($id),
                esc_attr($nombre),
                checked(!empty($valor), true, false)
            ),
            'pagina' => (string) (wp_dropdown_pages($argumentosPagina) ?: ''),
            'fijo' => sprintf(
                '<span id="%1$s">%2$s</span>',
                esc_attr($id),
                esc_html(
                    is_string($campo['texto'] ?? null)
                        ? $campo['texto']
                        : __('Siempre activa', 'sjb-wp-cookies')
                )
            ),
            default => '',
        };

        echo $html;

        if (!empty($campo['descripcion']) && is_string($campo['descripcion'])) {
            echo '<p class="description">' . esc_html($campo['descripcion']) . '</p>';
        }
    }

    /**
     * Avisos de configuración: otros plugins y WooCommerce con un tema que no es The7.
     *
     * @return list<string>
     */
    public function conflictos(): array {
        $lista = [];

        if (defined('GTM4WP_OPTIONS')) {
            $opcion = get_option(GTM4WP_OPTIONS);
            $claveColocacion = defined('GTM4WP_OPTION_GTM_PLACEMENT')
                ? GTM4WP_OPTION_GTM_PLACEMENT
                : 'gtm-code-placement';
            $apagado = defined('GTM4WP_PLACEMENT_OFF') ? GTM4WP_PLACEMENT_OFF : 3;
            $colocacion = is_array($opcion) ? ($opcion[$claveColocacion] ?? null) : null;

            // GTM4WP guarda la colocación como entero o como cadena. Las dos valen.
            if (!is_array($opcion) || (int) $colocacion !== (int) $apagado) {
                $lista[] = __(
                    'GTM4WP tiene el contenedor activado. Pon la colocación del código en Off: el contenedor lo carga este plugin.',
                    'sjb-wp-cookies'
                );
            }

            $claveConsent = defined('GTM4WP_OPTION_INTEGRATE_CONSENTMODE')
                ? GTM4WP_OPTION_INTEGRATE_CONSENTMODE
                : 'integrate-consent-mode';
            $consent = is_array($opcion) ? ($opcion[$claveConsent] ?? false) : false;

            if ($consent === true || $consent === 1 || $consent === '1') {
                $lista[] = __(
                    'GTM4WP tiene su Consent Mode activo. Desactívalo: el consentimiento lo gestiona este plugin.',
                    'sjb-wp-cookies'
                );
            }
        }

        if (defined('GOOGLESITEKIT_VERSION')) {
            $lista[] = __(
                'Site Kit está activo: comprueba que no inserta las etiquetas de Analytics ni de Tag Manager.',
                'sjb-wp-cookies'
            );
        }

        // get_template() es el tema padre: un hijo de The7 (dt-the7) no avisa.
        if (class_exists('WooCommerce') && get_template() !== 'dt-the7') {
            $lista[] = __(
                'WooCommerce está activo y el tema no es The7. Los eventos de tienda de este plugin están pensados para las plantillas de The7: comprueba que los listados, la ficha, el carrito y la caja envían bien los eventos.',
                'sjb-wp-cookies'
            );
        }

        return $lista;
    }

    /**
     * Aviso en el escritorio si hay conflictos. No se muestra en esta pantalla.
     */
    public function avisosConflicto(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        $pantalla = get_current_screen();
        if ($pantalla instanceof \WP_Screen && $pantalla->id === self::GANCHO) {
            return;
        }

        $conflictos = $this->conflictos();
        if ($conflictos === []) {
            return;
        }

        $url = add_query_arg(
            [
                'page' => Plugin::SLUG,
                'tab' => Pestana::ESTADO->value,
            ],
            admin_url('options-general.php')
        );

        echo '<div class="notice notice-warning"><p>';
        echo esc_html__('SJB WP Cookies ha detectado avisos de configuración.', 'sjb-wp-cookies');
        echo '</p><ul class="ul-disc">';
        foreach ($conflictos as $conflicto) {
            echo '<li>' . esc_html($conflicto) . '</li>';
        }
        echo '</ul><p><a href="' . esc_url($url) . '">';
        echo esc_html__('Ver la pestaña Estado', 'sjb-wp-cookies');
        echo '</a></p></div>';
    }

    /**
     * Estilos, script y configuración de esta pantalla.
     */
    public function encolar(string $hook): void {
        if ($hook !== self::GANCHO) {
            return;
        }

        $manejador = Plugin::SLUG . '-admin';

        wp_enqueue_style(
            $manejador,
            plugins_url('assets/css/admin.css', Plugin::ruta()),
            [],
            Plugin::VERSION
        );

        wp_enqueue_script(
            $manejador,
            plugins_url('assets/js/admin.js', Plugin::ruta()),
            [],
            Plugin::VERSION,
            true
        );

        $shortcode = sprintf('[%s]', Frontend::SHORTCODE_POLITICA);

        // El mapa sale de la clave «depende» de campos(): no se escribe a mano.
        $dependencias = [];
        foreach (Pestana::cases() as $pestana) {
            foreach ($this->campos($pestana) as $campo) {
                $de = $campo['depende'] ?? '';
                $clave = (string) ($campo['clave'] ?? '');
                if (!is_string($de) || $de === '' || $clave === '') {
                    continue;
                }

                if (!isset($dependencias[$de])) {
                    $dependencias[$de] = [];
                }

                $dependencias[$de][] = $clave;
            }
        }

        $config = [
            'raiz' => rest_url(Api::ESPACIO . '/'),
            'nonce' => wp_create_nonce('wp_rest'),
            'tiempo' => 15000,
            'shortcodePolitica' => Frontend::SHORTCODE_POLITICA,
            'dependencias' => $dependencias,
            'textos' => [
                'guardando' => __('Guardando…', 'sjb-wp-cookies'),
                'errorRed' => __('No se ha podido conectar con el servidor.', 'sjb-wp-cookies'),
                'errorTiempo' => __('El servidor ha tardado demasiado en responder.', 'sjb-wp-cookies'),
                'errorPermiso' => __('No tienes permiso para hacer esto o la sesión ha caducado. Recarga la página.', 'sjb-wp-cookies'),
                'errorDesconocido' => __('Se ha producido un error inesperado.', 'sjb-wp-cookies'),
                'cerrar' => __('Cerrar', 'sjb-wp-cookies'),
                'avisoPolitica' => sprintf(
                    /* translators: %s: shortcode de la política de cookies, entre corchetes. */
                    __('El mensaje no incluye %s, así que el banner no enlazará a la política de cookies, y la AEPD (Agencia Española de Protección de Datos) lo exige. ¿Guardar igualmente?', 'sjb-wp-cookies'),
                    $shortcode
                ),
            ],
        ];

        $json = wp_json_encode($config);
        if (!is_string($json)) {
            return;
        }

        wp_add_inline_script($manejador, 'window.sjbWpCookiesAdmin = ' . $json . ';', 'before');
    }

    /**
     * Sanea un campo según su tipo.
     *
     * El contenedor inválido tiene que registrar un error y devolver un valor:
     * eso no cabe en una sola expresión.
     */
    private function sanearValor(array $campo, mixed $bruto): string|int|bool {
        $clave = (string) $campo['clave'];
        $tipo = (string) $campo['tipo'];
        $defecto = Ajustes::valoresPorDefecto()[$clave];

        if ($clave === 'contenedor') {
            $id = strtoupper(sanitize_text_field(is_string($bruto) ? $bruto : ''));
            if ($id === '') {
                return '';
            }

            if (preg_match(Ajustes::PATRON_CONTENEDOR, $id) !== 1) {
                add_settings_error(
                    Plugin::OPCION,
                    'contenedor_invalido',
                    __('El ID del contenedor no es válido. Usa el formato GTM-XXXXXXX.', 'sjb-wp-cookies')
                );

                return '';
            }

            return $id;
        }

        if ($tipo === 'selector') {
            $clase = $campo['enum'] ?? '';
            $candidato = sanitize_key(is_string($bruto) ? $bruto : '');
            if (is_string($clase) && enum_exists($clase)) {
                $caso = $clase::tryFrom($candidato);
                if ($caso instanceof \BackedEnum) {
                    return $caso->value;
                }
            }

            return is_string($defecto) ? $defecto : '';
        }

        return match ($tipo) {
            'interruptor' => $bruto === true || $bruto === 1 || $bruto === '1',
            'numero' => min(
                (int) ($campo['max'] ?? PHP_INT_MAX),
                max((int) ($campo['min'] ?? 0), absint(is_scalar($bruto) ? (string) $bruto : '0'))
            ),
            'pagina' => absint(is_scalar($bruto) ? (string) $bruto : '0'),
            'texto' => sanitize_text_field(is_string($bruto) ? $bruto : ''),
            'area' => sanitize_textarea_field(is_string($bruto) ? $bruto : ''),
            'html' => wp_kses(is_string($bruto) ? $bruto : '', self::HTML_PERMITIDO),
            default => is_string($defecto) || is_int($defecto) || is_bool($defecto) ? $defecto : '',
        };
    }

    /**
     * Información de solo lectura de la pestaña Estado.
     */
    private function pintarEstado(): void {
        $ajustes = Ajustes::instancia();
        $contenedor = $ajustes->idContenedor();
        $conflictos = $this->conflictos();

        echo '<table class="form-table" role="presentation"><tbody>';

        echo '<tr><th scope="row">' . esc_html__('Contenedor', 'sjb-wp-cookies') . '</th><td>';
        if ($contenedor === '') {
            echo '<div class="notice notice-warning inline"><p>';
            echo esc_html__('No hay un contenedor válido. Tag Manager no se carga hasta que haya un ID con el formato GTM-XXXXXXX.', 'sjb-wp-cookies');
            echo '</p></div>';
        } else {
            echo '<p><code>' . esc_html($contenedor) . '</code></p>';
        }
        echo '</td></tr>';

        echo '<tr><th scope="row">' . esc_html__('Contenedor de Tag Manager para importar', 'sjb-wp-cookies') . '</th><td>';
        $this->pintarTagManager();
        echo '</td></tr>';

        $pagina = $ajustes->paginaPolitica();
        $url = $pagina === 0 ? '' : get_permalink($pagina);

        echo '<tr><th scope="row">' . esc_html__('Página de la política de cookies', 'sjb-wp-cookies') . '</th><td>';
        if ($pagina === 0 || !is_string($url) || $url === '') {
            echo '<div class="notice notice-warning inline"><p>';
            echo esc_html__('No hay página de la política de cookies. El banner no enlazará a la política: elígela en la pestaña General.', 'sjb-wp-cookies');
            echo '</p></div>';
        } else {
            $idiomas = function_exists('pll_languages_list') ? pll_languages_list(['fields' => 'slug']) : [];
            if (!is_array($idiomas) || $idiomas === []) {
                echo '<p><a href="' . esc_url($url) . '">' . esc_html(get_the_title($pagina)) . '</a></p>';
            } else {
                foreach ($idiomas as $slug) {
                    if (!is_string($slug) || $slug === '') {
                        continue;
                    }

                    $traducida = function_exists('pll_get_post') ? pll_get_post($pagina, $slug) : 0;
                    echo '<p><code>' . esc_html($slug) . '</code> ';
                    if (is_int($traducida) && $traducida > 0) {
                        $urlIdioma = get_permalink($traducida);
                        $titulo = get_the_title($traducida);
                        if (is_string($urlIdioma) && $urlIdioma !== '') {
                            echo '<a href="' . esc_url($urlIdioma) . '">' . esc_html($titulo) . '</a>';
                        } else {
                            echo esc_html($titulo);
                        }
                    } else {
                        echo esc_html__('Sin traducción: se enlaza la página original.', 'sjb-wp-cookies');
                    }
                    echo '</p>';
                }
            }
        }
        echo '</td></tr>';

        echo '<tr><th scope="row">' . esc_html__('Conflictos', 'sjb-wp-cookies') . '</th><td>';
        if ($conflictos === []) {
            echo '<p>' . esc_html__('Sin conflictos detectados.', 'sjb-wp-cookies') . '</p>';
        } else {
            echo '<ul class="ul-disc">';
            foreach ($conflictos as $conflicto) {
                echo '<li>' . esc_html($conflicto) . '</li>';
            }
            echo '</ul>';
        }
        echo '</td></tr>';

        echo '<tr><th scope="row">' . esc_html__('Recordatorio', 'sjb-wp-cookies') . '</th><td><p>';
        echo esc_html__('El contenedor de Tag Manager no debe tener etiquetas de Consent Mode ni de banner de cookies: el consentimiento lo gestiona este plugin.', 'sjb-wp-cookies');
        echo '</p></td></tr>';

        echo '</tbody></table>';
    }

    /**
     * Formulario de descarga del contenedor, dentro de la fila de Estado.
     *
     * Estado no va dentro del formulario de options.php: este formulario es el suyo.
     */
    private function pintarTagManager(): void {
        $variante = class_exists('WooCommerce') ? 'tienda' : 'wordpress';
        $idCampo = Plugin::SLUG . '-id-analytics';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field(self::ACCION_DESCARGAR_GTM);
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACCION_DESCARGAR_GTM) . '">';

        echo '<p>' . esc_html__('¿Qué tipo de web es?', 'sjb-wp-cookies') . '</p>';
        echo '<p><label><input type="radio" name="variante" value="tienda"'
            . checked($variante, 'tienda', false) . '> '
            . esc_html__('Tienda', 'sjb-wp-cookies') . '</label><br>';
        echo '<label><input type="radio" name="variante" value="wordpress"'
            . checked($variante, 'wordpress', false) . '> '
            . esc_html__('WordPress (sin tienda)', 'sjb-wp-cookies') . '</label></p>';

        echo '<p><label for="' . esc_attr($idCampo) . '">'
            . esc_html__('ID de Analytics (opcional)', 'sjb-wp-cookies') . '</label><br>';
        echo '<input type="text" class="regular-text sjb-wp-cookies-id-mayusculas" id="' . esc_attr($idCampo)
            . '" name="id_analytics" value="" pattern="' . esc_attr(self::PATRON_ID_ANALYTICS_HTML)
            . '" title="' . esc_attr(sprintf(
                /* translators: %s: ID de ejemplo, con el formato G-XXXXXXXXXX. */
                __('El ID de Analytics no es válido. Usa el formato %s.', 'sjb-wp-cookies'),
                self::ID_ANALYTICS_EJEMPLO
            )) . '"></p>';
        echo '<p class="description">' . esc_html(sprintf(
            /* translators: %s: ID de ejemplo, con el formato G-XXXXXXXXXX. */
            __('Formato %1$s. Si lo dejas vacío, el JSON se descarga con %1$s y se escribe después en la variable «ID Analytics» de Tag Manager. El ID no se guarda en el plugin.', 'sjb-wp-cookies'),
            self::ID_ANALYTICS_EJEMPLO
        )) . '</p>';

        submit_button(__('Descargar JSON', 'sjb-wp-cookies'), 'secondary', 'submit', false);

        echo '<p class="description">' . esc_html__(
            'En Tag Manager, Administrador → Importar contenedor → elige el fichero → «Sobrescribir».',
            'sjb-wp-cookies'
        ) . '</p>';
        echo '</form>';
    }

    /**
     * Descarga el JSON del contenedor de Tag Manager.
     *
     * Comprueba el permiso y el nonce, la variante y el formato del ID antes de
     * enviar cabeceras. El ID no se guarda. Si el nonce falla, check_admin_referer()
     * termina la petición con wp_die y 403.
     */
    public function descargarContenedor(): void {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('No tienes permiso para descargar el contenedor.', 'sjb-wp-cookies'),
                '',
                ['response' => 403]
            );
        }

        check_admin_referer(self::ACCION_DESCARGAR_GTM);

        $varianteBruta = $_POST['variante'] ?? '';
        $variante = is_string($varianteBruta) ? wp_unslash($varianteBruta) : '';
        if (!array_key_exists($variante, self::CONTENEDORES_GTM)) {
            wp_die(
                esc_html__('El tipo de web no es válido.', 'sjb-wp-cookies'),
                '',
                ['response' => 400]
            );
        }

        $idBruto = $_POST['id_analytics'] ?? '';
        $idAnalytics = strtoupper(trim(sanitize_text_field(wp_unslash(is_string($idBruto) ? $idBruto : ''))));
        if ($idAnalytics !== '' && preg_match(self::PATRON_ID_ANALYTICS, $idAnalytics) !== 1) {
            $url = add_query_arg(
                [
                    'page' => Plugin::SLUG,
                    'tab' => Pestana::ESTADO->value,
                ],
                admin_url('options-general.php')
            );
            wp_die(
                esc_html(sprintf(
                    /* translators: %s: ID de ejemplo, con el formato G-XXXXXXXXXX. */
                    __('El ID de Analytics no es válido. Usa el formato %s.', 'sjb-wp-cookies'),
                    self::ID_ANALYTICS_EJEMPLO
                )) . ' <a href="' . esc_url($url) . '">'
                    . esc_html__('Volver a la pestaña Estado', 'sjb-wp-cookies')
                    . '</a>',
                '',
                ['response' => 400]
            );
        }

        $json = $this->contenedorConId($variante, $idAnalytics);
        if ($json === '') {
            wp_die(
                esc_html__('No se ha podido leer el contenedor de Tag Manager.', 'sjb-wp-cookies'),
                '',
                ['response' => 400]
            );
        }

        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . self::CONTENEDORES_GTM[$variante]['descarga'] . '"');
        echo $json;
        exit;
    }

    /**
     * Lee el JSON de la variante y, si hay ID, sustituye el valor de ejemplo.
     *
     * Es un reemplazo de texto: no se recodifica el JSON. Cadena vacía si la
     * variante no existe o el fichero no se puede leer.
     */
    public function contenedorConId(string $variante, string $idAnalytics): string {
        if (!array_key_exists($variante, self::CONTENEDORES_GTM)) {
            return '';
        }

        $ruta = dirname(Plugin::ruta()) . '/gtm/' . self::CONTENEDORES_GTM[$variante]['fichero'];
        if (!is_readable($ruta)) {
            return '';
        }

        $contenido = file_get_contents($ruta);
        if (!is_string($contenido) || $contenido === '') {
            return '';
        }

        if ($idAnalytics === '') {
            return $contenido;
        }

        return str_replace(self::ID_ANALYTICS_EJEMPLO, $idAnalytics, $contenido);
    }
}
