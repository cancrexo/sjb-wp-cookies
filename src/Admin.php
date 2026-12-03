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
     * Último array ya saneado en esta petición.
     *
     * Si la opción aún no está en la base de datos, o sigue igual que los
     * valores por defecto, update_option() llama a add_option() y WordPress
     * vuelve a pasar el resultado por sanitize_option(). Esa segunda pasada
     * ya no trae _pestana: hay que devolver el mismo array, no los valores viejos.
     *
     * @var array<string, mixed>|null
     */
    private ?array $saneado = null;

    /**
     * HTML admitido en el mensaje del banner.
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
     * Registra el menú, los ajustes, los avisos y el selector de color.
     */
    protected function inicializar(): void {
        add_action('admin_menu', [$this, 'anadirMenu']);
        add_action('admin_init', [$this, 'registrarAjustes']);
        add_action('admin_notices', [$this, 'avisosConflicto']);
        add_action('admin_enqueue_scripts', [$this, 'encolar']);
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

        return match ($pestana) {
            Pestana::GENERAL => [
                [
                    'clave' => 'contenedor',
                    'tipo' => 'texto',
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
                    ),
                ],
                [
                    'clave' => 'version_politica',
                    'tipo' => 'numero',
                    'etiqueta' => __('Versión de la política', 'sjb-wp-cookies'),
                    'descripcion' => __('Súbelo para volver a pedir el consentimiento a todos los visitantes.', 'sjb-wp-cookies'),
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
            ],
            Pestana::CATEGORIAS => [
                [
                    'clave' => 'necesarias',
                    'tipo' => 'fijo',
                    'etiqueta' => __('Necesarias', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'analitica',
                    'tipo' => 'fijo',
                    'etiqueta' => __('Analítica', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'marketing',
                    'tipo' => 'interruptor',
                    'etiqueta' => __('Marketing', 'sjb-wp-cookies'),
                    'descripcion' => __('Desactivada: las señales de anuncios quedan siempre denegadas.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'preferencias',
                    'tipo' => 'interruptor',
                    'etiqueta' => __('Preferencias', 'sjb-wp-cookies'),
                    'descripcion' => __('Desactivada: la señal de personalización queda siempre denegada.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'desc_necesarias',
                    'tipo' => 'area',
                    'etiqueta' => __('Descripción de las necesarias', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'desc_analitica',
                    'tipo' => 'area',
                    'etiqueta' => __('Descripción de la analítica', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'desc_marketing',
                    'tipo' => 'area',
                    'etiqueta' => __('Descripción del marketing', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'desc_preferencias',
                    'tipo' => 'area',
                    'etiqueta' => __('Descripción de las preferencias', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
            ],
            Pestana::BANNER => [
                [
                    'clave' => 'titulo',
                    'tipo' => 'texto',
                    'etiqueta' => __('Título', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'mensaje',
                    'tipo' => 'html',
                    'etiqueta' => __('Mensaje', 'sjb-wp-cookies'),
                    'descripcion' => sprintf(
                        /* translators: %s: shortcode de la política de cookies, entre corchetes. */
                        __('Obligatorio: escribe %s donde quieras que salga el enlace a la política de cookies. Sin él, el banner no enlaza a la política, y la AEPD lo exige. Admite enlaces, negrita, cursiva y saltos de línea. Vacío: texto por defecto, que ya lo incluye.', 'sjb-wp-cookies'),
                        $shortcode
                    ),
                ],
                [
                    'clave' => 'boton_aceptar',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Aceptar', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'boton_rechazar',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Rechazar', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'boton_configurar',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Configurar', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'boton_guardar',
                    'tipo' => 'texto',
                    'etiqueta' => __('Botón Guardar', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: texto por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'color',
                    'tipo' => 'color',
                    'etiqueta' => __('Color de acento', 'sjb-wp-cookies'),
                    'descripcion' => __('Vacío: color por defecto.', 'sjb-wp-cookies'),
                ],
                [
                    'clave' => 'posicion',
                    'tipo' => 'selector',
                    'etiqueta' => __('Posición', 'sjb-wp-cookies'),
                    'descripcion' => __('Arriba y abajo son una barra. Centro es una ventana con un fondo semitransparente.', 'sjb-wp-cookies'),
                    'opciones' => $etiquetas(Posicion::cases()),
                    'enum' => Posicion::class,
                ],
            ],
            Pestana::ESTADO => [],
        };
    }

    /**
     * Registra la opción, una sección por pestaña y sus campos.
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
            add_settings_section(
                $pestana->value,
                '',
                static function (): void {
                },
                $pagina
            );

            foreach ($this->campos($pestana) as $campo) {
                $campo['label_for'] = Plugin::SLUG . '-' . $campo['clave'];
                add_settings_field(
                    $campo['clave'],
                    esc_html($campo['etiqueta']),
                    [$this, 'pintarCampo'],
                    $pagina,
                    $pestana->value,
                    $campo
                );
            }
        }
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
        foreach ($campos as $campo) {
            $clave = $campo['clave'];
            if (!array_key_exists($clave, $defecto)) {
                continue;
            }

            if ($soloPresentes && !array_key_exists($clave, $entrada)) {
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

        echo '<form class="sjb-wp-cookies-form" action="' . esc_url(admin_url('options.php')) . '" method="post">';
        settings_fields(Plugin::SLUG);
        echo '<input type="hidden" name="' . esc_attr(Plugin::OPCION . '[_pestana]') . '" value="'
            . esc_attr($pestana->value) . '">';
        do_settings_sections(Plugin::SLUG . '-' . $pestana->value);
        submit_button();
        echo '</form>';
        echo '</div>';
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

        $html = match ($tipo) {
            'texto' => sprintf(
                '<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s">',
                esc_attr($id),
                esc_attr($nombre),
                esc_attr(is_string($valor) ? $valor : '')
            ),
            'area', 'html' => sprintf(
                '<textarea class="large-text" rows="%1$d" id="%2$s" name="%3$s">%4$s</textarea>',
                $tipo === 'html' ? 8 : 4,
                esc_attr($id),
                esc_attr($nombre),
                esc_textarea(is_string($valor) ? $valor : '')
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
            'pagina' => (string) (wp_dropdown_pages([
                'name' => $nombre,
                'id' => $id,
                'selected' => is_numeric($valor) ? (int) $valor : 0,
                'show_option_none' => __('— Ninguna —', 'sjb-wp-cookies'),
                'option_none_value' => '0',
                'echo' => 0,
            ]) ?: ''),
            'color' => sprintf(
                '<input type="text" class="sjb-wp-cookies-color" id="%1$s" name="%2$s" value="%3$s" data-default-color="">',
                esc_attr($id),
                esc_attr($nombre),
                esc_attr(is_string($valor) ? $valor : '')
            ),
            'fijo' => sprintf(
                '<span id="%1$s">%2$s</span>',
                esc_attr($id),
                esc_html__('Siempre activa', 'sjb-wp-cookies')
            ),
            default => '',
        };

        echo $html;

        if (!empty($campo['descripcion']) && is_string($campo['descripcion'])) {
            echo '<p class="description">' . esc_html($campo['descripcion']) . '</p>';
        }
    }

    /**
     * Plugins que también insertan consentimiento o Tag Manager.
     *
     * @return list<string>
     */
    public function conflictos(): array {
        $lista = [];

        if (class_exists('Moove_GDPR_Content')) {
            $lista[] = __(
                'GDPR Cookie Compliance está activo. Desactívalo: este plugin sustituye su banner.',
                'sjb-wp-cookies'
            );
        }

        if (class_exists('SJB_RGPD_GTM')) {
            $lista[] = __(
                'sjb-rgpd-gtm está activo. Desactívalo: este plugin lo sustituye.',
                'sjb-wp-cookies'
            );
        }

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
        echo esc_html__('SJB WP Cookies ha detectado conflictos con otros plugins.', 'sjb-wp-cookies');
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
     * El selector de color se arranca en admin.js.
     */
    public function encolar(string $hook): void {
        if ($hook !== self::GANCHO) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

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
            ['wp-color-picker'],
            Plugin::VERSION,
            true
        );

        $shortcode = sprintf('[%s]', Frontend::SHORTCODE_POLITICA);

        $config = [
            'raiz' => rest_url(Api::ESPACIO . '/'),
            'nonce' => wp_create_nonce('wp_rest'),
            'tiempo' => 15000,
            'shortcodePolitica' => Frontend::SHORTCODE_POLITICA,
            'textos' => [
                'guardando' => __('Guardando…', 'sjb-wp-cookies'),
                'errorRed' => __('No se ha podido conectar con el servidor.', 'sjb-wp-cookies'),
                'errorTiempo' => __('El servidor ha tardado demasiado en responder.', 'sjb-wp-cookies'),
                'errorPermiso' => __('No tienes permiso para hacer esto o la sesión ha caducado. Recarga la página.', 'sjb-wp-cookies'),
                'errorDesconocido' => __('Se ha producido un error inesperado.', 'sjb-wp-cookies'),
                'cerrar' => __('Cerrar', 'sjb-wp-cookies'),
                'avisoPolitica' => sprintf(
                    /* translators: %s: shortcode de la política de cookies, entre corchetes. */
                    __('El mensaje no incluye %s, así que el banner no enlazará a la política de cookies, y la AEPD lo exige. ¿Guardar igualmente?', 'sjb-wp-cookies'),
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
            'color' => is_string($color = sanitize_hex_color(is_string($bruto) ? $bruto : '')) ? $color : '',
            default => is_string($defecto) || is_int($defecto) || is_bool($defecto) ? $defecto : '',
        };
    }

    /**
     * Información de solo lectura de la pestaña Estado.
     */
    private function pintarEstado(): void {
        $contenedor = Ajustes::instancia()->idContenedor();
        $conflictos = $this->conflictos();

        echo '<table class="form-table" role="presentation"><tbody>';

        echo '<tr><th scope="row">' . esc_html__('Contenedor', 'sjb-wp-cookies') . '</th><td>';
        if ($contenedor === '') {
            echo '<div class="notice notice-warning inline"><p>';
            echo esc_html__('No hay un contenedor válido. Sin un ID GTM- no se carga Tag Manager.', 'sjb-wp-cookies');
            echo '</p></div>';
        } else {
            echo '<p><code>' . esc_html($contenedor) . '</code></p>';
        }
        echo '</td></tr>';

        echo '<tr><th scope="row">' . esc_html__('Fuente de país en esta petición', 'sjb-wp-cookies') . '</th><td><p>';
        echo esc_html(Pais::fuente()->etiqueta());
        echo '</p></td></tr>';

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
}
