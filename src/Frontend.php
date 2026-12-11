<?php
/**
 * Parte pública: cabecera de Tag Manager, banner y shortcode.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Enums\Categoria;
use SJB\WpCookies\Enums\Posicion;
use SJB\WpCookies\Enums\PosicionBoton;
use SJB\WpCookies\Traits\Singleton;

defined('ABSPATH') || exit;

/**
 * Imprime la cabecera, el banner y el shortcode. El HTML es el mismo para todos los visitantes.
 */
class Frontend {
    use Singleton;

    /**
     * Nombre de la cookie de consentimiento.
     */
    public const string COOKIE = 'sjb_wp_cookies';

    /**
     * Shortcode del enlace a la política de cookies.
     */
    public const string SHORTCODE_POLITICA = 'sjb_cookies_politica';

    /**
     * Imprime el consentimiento al principio de la cabecera.
     */
    protected function inicializar(): void {
        add_action('wp_head', [$this, 'cabecera'], 0);
        add_action('wp_enqueue_scripts', [$this, 'encolar']);
        add_action('wp_footer', [$this, 'banner']);
        add_shortcode('sjb_cookies_ajustes', [$this, 'shortcodeAjustes']);
        add_shortcode(self::SHORTCODE_POLITICA, [$this, 'shortcodePolitica']);
        // Después de do_blocks (9) y wpautop (10): el HTML ya está montado.
        add_filter('the_content', [$this, 'etiquetarTablaPolitica'], 20);
    }

    /**
     * Configuración y script inline. Si no hay contenedor o no se puede leer el JS, no imprime nada.
     *
     * No lee la cookie: eso lo decide el navegador, para que la página se pueda cachear.
     */
    public function cabecera(): void {
        $ajustes = Ajustes::instancia();
        $contenedor = $ajustes->idContenedor();
        if ($contenedor === '') {
            return;
        }

        $ruta = plugin_dir_path(Plugin::ruta()) . 'assets/js/cabecera.js';
        $js = is_readable($ruta) ? file_get_contents($ruta) : false;
        if (!is_string($js) || $js === '') {
            return;
        }

        $activas = $ajustes->categoriasActivas();
        $categorias = [];
        foreach (Categoria::cases() as $caso) {
            $categorias[$caso->value] = [
                'senales' => $caso->senales(),
                'obligatoria' => $caso->obligatoria(),
                'activa' => in_array($caso, $activas, true),
            ];
        }

        $config = [
            'contenedor' => $contenedor,
            'cookie' => self::COOKIE,
            'version' => $ajustes->versionPolitica(),
            'meses' => $ajustes->mesesDuracion(),
            'retardo' => $ajustes->retardo()->value,
            'categorias' => $categorias,
        ];

        // Sin JSON_UNESCAPED_SLASHES: "</" queda escapado y no cierra el script.
        $json = wp_json_encode($config);
        if (!is_string($json)) {
            return;
        }

        wp_print_inline_script_tag(
            'window.sjbWpCookies = ' . $json . ";\n" . $js,
            [
                'id' => 'sjb-wp-cookies-cabecera',
                'data-cfasync' => 'false',
                'data-no-optimize' => '1',
                'data-no-defer' => '1',
            ]
        );
    }

    /**
     * Estilos y script del banner. El script va en la cabecera, con defer.
     */
    public function encolar(): void {
        $ajustes = Ajustes::instancia();
        if ($ajustes->idContenedor() === '') {
            return;
        }

        $manejador = Plugin::SLUG . '-banner';

        wp_enqueue_style(
            $manejador,
            plugins_url('assets/css/banner.css', Plugin::ruta()),
            [],
            Plugin::VERSION
        );

        // En un @media no valen las variables CSS: el ancho se escribe en el CSS.
        if (!empty($ajustes->todos()['tabla_fichas'])) {
            $ruta = dirname(Plugin::ruta()) . '/assets/css/tabla-fichas.css';
            if (is_readable($ruta)) {
                $css = file_get_contents($ruta);
                if (is_string($css) && $css !== '') {
                    $ancho = $ajustes->todos()['ancho_fichas'] ?? 767;
                    $ancho = is_numeric($ancho) ? (int) $ancho : 767;
                    if ($ancho < 320 || $ancho > 1440) {
                        $ancho = 767;
                    }

                    $css = preg_replace(
                        '/@media \(max-width: 767px\)/',
                        '@media (max-width: ' . $ancho . 'px)',
                        $css,
                        1
                    );
                    if (is_string($css)) {
                        wp_add_inline_style($manejador, $css);
                    }
                }
            }
        }

        wp_enqueue_script(
            $manejador,
            plugins_url('assets/js/banner.js', Plugin::ruta()),
            [],
            Plugin::VERSION,
            [
                'strategy' => 'defer',
                'in_footer' => false,
            ]
        );
    }

    /**
     * HTML del banner y de la configuración. No lee la cookie.
     */
    public function banner(): void {
        $ajustes = Ajustes::instancia();
        if ($ajustes->idContenedor() === '') {
            return;
        }

        $textos = Textos::instancia()->todos();
        $posicion = $ajustes->posicion();

        // El fondo solo existe en el centro. Arriba y abajo dejan la página visible.
        if ($posicion === Posicion::CENTRO) {
            echo '<div class="sjb-cookies-fondo" hidden></div>' . "\n";
        }

        echo '<div id="sjb-cookies-banner" class="sjb-cookies-banner sjb-cookies-banner--'
            . esc_attr($posicion->value)
            . '" role="region" aria-labelledby="sjb-cookies-titulo" hidden>' . "\n";
        echo '<p id="sjb-cookies-titulo" class="sjb-cookies-titulo">' . esc_html($textos['titulo']) . '</p>' . "\n";
        echo '<p class="sjb-cookies-mensaje">';
        $mensaje = wp_kses($textos['mensaje'], Admin::HTML_PERMITIDO);
        // Solo este shortcode: uno del tema pegado en el mensaje no se ejecuta en el banner.
        $procesado = preg_replace_callback(
            '/' . get_shortcode_regex([self::SHORTCODE_POLITICA]) . '/',
            'do_shortcode_tag',
            $mensaje
        );
        echo is_string($procesado) ? $procesado : $mensaje;
        echo '</p>' . "\n";
        echo '<div class="sjb-cookies-acciones">' . "\n";
        $this->boton('aceptar', $textos['boton_aceptar']);
        $this->boton('rechazar', $textos['boton_rechazar']);
        $this->boton('configurar', $textos['boton_configurar']);
        echo '</div>' . "\n";
        echo '</div>' . "\n";

        echo '<dialog id="sjb-cookies-configuracion" class="sjb-cookies-configuracion"'
            . ' aria-labelledby="sjb-cookies-titulo-configuracion">' . "\n";
        echo '<p id="sjb-cookies-titulo-configuracion" class="sjb-cookies-titulo">'
            . esc_html($textos['titulo_configuracion']) . '</p>' . "\n";

        foreach ($ajustes->categoriasActivas() as $categoria) {
            $valor = $categoria->value;
            $idDesc = 'sjb-cookies-desc-' . $valor;

            echo '<div class="sjb-cookies-categoria">';
            if ($categoria->obligatoria()) {
                echo '<p class="sjb-cookies-categoria-nombre">' . esc_html($categoria->etiqueta()) . '</p>';
                echo '<p class="sjb-cookies-siempre">' . esc_html($textos['siempre_activa']) . '</p>';
            } else {
                $id = 'sjb-cookies-' . $valor;
                echo '<label class="sjb-cookies-categoria-nombre" for="' . esc_attr($id) . '">'
                    . esc_html($categoria->etiqueta()) . '</label>';
                echo '<input type="checkbox" class="sjb-switch" role="switch" name="' . esc_attr($valor) . '" id="'
                    . esc_attr($id) . '" aria-describedby="' . esc_attr($idDesc) . '">';
            }
            echo '<p class="sjb-cookies-categoria-desc" id="' . esc_attr($idDesc) . '">'
                . wp_kses($textos['desc_' . $valor], Admin::HTML_PERMITIDO) . '</p>';
            echo '</div>' . "\n";
        }

        echo '<div class="sjb-cookies-acciones">' . "\n";
        $this->boton('guardar', $textos['boton_guardar']);
        $this->boton('aceptar', $textos['boton_aceptar_todo']);
        $this->boton('rechazar', $textos['boton_rechazar_todo']);
        echo '</div>' . "\n";
        echo '</dialog>' . "\n";

        $this->botonFlotante();
    }

    /**
     * Botón redondo para volver a abrir la configuración. Solo se imprime si está activo.
     *
     * Sale oculto: el script lo muestra cuando el visitante ya ha elegido.
     */
    private function botonFlotante(): void {
        $ajustes = Ajustes::instancia()->todos();
        if (empty($ajustes['boton_flotante'])) {
            return;
        }

        $valor = $ajustes['posicion_boton'] ?? '';
        $posicion = PosicionBoton::tryFrom(is_string($valor) ? $valor : '') ?? PosicionBoton::IZQUIERDA;
        $texto = Textos::instancia()->todos()['enlace_ajustes'];

        echo '<button type="button" id="sjb-cookies-flotante" class="sjb-cookies-flotante sjb-cookies-flotante--'
            . esc_attr($posicion->value)
            . '" aria-label="' . esc_attr($texto) . '" title="' . esc_attr($texto) . '" hidden>' . "\n";
        // Círculo con mordisco y pepitas recortadas (evenodd) para que se vean sobre el fondo.
        echo '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">'
            . '<path fill-rule="evenodd" d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5z'
            . 'M7.35 8.5a1.15 1.15 0 1 0 2.3 0 1.15 1.15 0 1 0-2.3 0z'
            . 'M10.8 12a1.2 1.2 0 1 0 2.4 0 1.2 1.2 0 1 0-2.4 0z'
            . 'M7 16.1a1 1 0 1 0 2 0 1 1 0 1 0-2 0z'
            . 'M14.65 15.45a1.15 1.15 0 1 0 2.3 0 1.15 1.15 0 1 0-2.3 0z"/>'
            . '</svg>' . "\n";
        echo '</button>' . "\n";
    }

    /**
     * Enlace para volver a abrir la configuración. Vacío si no hay contenedor.
     *
     * @param array<string, string>|string $atributos
     */
    public function shortcodeAjustes(array|string $atributos = []): string {
        if (Ajustes::instancia()->idContenedor() === '') {
            return '';
        }

        if (!is_array($atributos)) {
            $atributos = [];
        }

        $atributos = shortcode_atts(
            ['texto' => ''],
            $atributos,
            'sjb_cookies_ajustes'
        );

        $texto = is_string($atributos['texto']) ? trim($atributos['texto']) : '';
        if ($texto === '') {
            $texto = Textos::instancia()->todos()['enlace_ajustes'];
        }

        return '<a href="#sjb-cookies-ajustes" class="sjb-cookies-ajustes">' . esc_html($texto) . '</a>';
    }

    /**
     * Enlace a la página de la política. Vacío si no hay página o no tiene URL.
     *
     * No depende del contenedor de Tag Manager: sirve en cualquier página.
     *
     * @param array<string, string>|string $atributos Atributo opcional texto.
     */
    public function shortcodePolitica(array|string $atributos = []): string {
        if (!is_array($atributos)) {
            $atributos = [];
        }

        $atributos = shortcode_atts(
            ['texto' => ''],
            $atributos,
            self::SHORTCODE_POLITICA
        );

        $texto = is_string($atributos['texto']) ? trim($atributos['texto']) : '';
        if ($texto === '') {
            $texto = Textos::instancia()->todos()['enlace_politica'];
        }

        $pagina = Ajustes::instancia()->paginaPolitica();
        if ($pagina === 0) {
            return '';
        }

        // Traducción de la página en el idioma actual. Si no hay, se queda la original.
        if (function_exists('pll_get_post')) {
            $traducida = pll_get_post($pagina);
            if (is_int($traducida) && $traducida > 0) {
                $pagina = $traducida;
            }
        }

        $url = get_permalink($pagina);
        if (!is_string($url) || $url === '') {
            return '';
        }

        return '<a class="sjb-cookies-politica" href="' . esc_url($url) . '">' . esc_html($texto) . '</a>';
    }

    /**
     * Botón de la primera capa o de la configuración. El mismo marcado en los seis.
     */
    private function boton(string $accion, string $texto): void {
        echo '<button type="button" class="sjb-cookies-boton" data-sjb-accion="'
            . esc_attr($accion) . '">' . esc_html($texto) . '</button>' . "\n";
    }

    /**
     * Añade data-label a las celdas de la tabla de cookies, para verla como fichas en el móvil.
     *
     * Si las fichas están desactivadas, el HTML se devuelve igual.
     * Gutenberg no guarda data-label en el bloque de tabla: si va en la plantilla, el bloque
     * queda inválido. Se añade aquí, al mostrar la página. El resto del HTML no se toca.
     *
     * El patrón basta porque el bloque es un figure (o un table) con la clase y, dentro,
     * una sola tabla plana: no hay figure ni table anidados, así que el primer cierre es el bueno.
     * El comentario wp:table empieza por <!-- y no coincide.
     */
    public function etiquetarTablaPolitica(string $contenido): string {
        if (empty(Ajustes::instancia()->todos()['tabla_fichas'])) {
            return $contenido;
        }

        if (!str_contains($contenido, 'sjb-cookies-tabla')) {
            return $contenido;
        }

        $resultado = preg_replace_callback(
            '/<(figure|table)\b[^>]*\bclass=(["\'])[^"\']*\bsjb-cookies-tabla\b[^"\']*\2[^>]*>.*?<\/\1>/is',
            function (array $coincidencia): string {
                return $this->etiquetarCeldasTabla($coincidencia[0]);
            },
            $contenido
        );

        return is_string($resultado) ? $resultado : $contenido;
    }

    /**
     * Pone en cada td del tbody el texto del th de su columna. La tabla vuelve igual si
     * no hay thead o th: las filas de grupo no tienen td, y un td que ya trae data-label se queda.
     */
    private function etiquetarCeldasTabla(string $tabla): string {
        if (preg_match('/<thead\b[^>]*>(.*?)<\/thead>/is', $tabla, $cabecera) !== 1) {
            return $tabla;
        }

        if (preg_match_all('/<th\b[^>]*>(.*?)<\/th>/is', $cabecera[1], $celdas) === false || $celdas[1] === []) {
            return $tabla;
        }

        $etiquetas = [];
        foreach ($celdas[1] as $html) {
            $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $etiquetas[] = trim($texto);
        }

        $resultado = preg_replace_callback(
            '/<tbody\b[^>]*>.*?<\/tbody>/is',
            static function (array $cuerpo) use ($etiquetas): string {
                $filas = preg_replace_callback(
                    '/<tr\b[^>]*>.*?<\/tr>/is',
                    static function (array $fila) use ($etiquetas): string {
                        if (preg_match('/<td\b/i', $fila[0]) !== 1) {
                            return $fila[0];
                        }

                        $indice = 0;
                        $cambiada = preg_replace_callback(
                            '/<td\b[^>]*>/i',
                            static function (array $td) use ($etiquetas, &$indice): string {
                                $actual = $indice;
                                $indice++;
                                if (preg_match('/\bdata-label\s*=/i', $td[0]) === 1) {
                                    return $td[0];
                                }
                                if (!isset($etiquetas[$actual]) || $etiquetas[$actual] === '') {
                                    return $td[0];
                                }

                                $cierre = strrpos($td[0], '>');
                                if ($cierre === false) {
                                    return $td[0];
                                }

                                return substr($td[0], 0, $cierre)
                                    . ' data-label="' . esc_attr($etiquetas[$actual]) . '">';
                            },
                            $fila[0]
                        );

                        return is_string($cambiada) ? $cambiada : $fila[0];
                    },
                    $cuerpo[0]
                );

                return is_string($filas) ? $filas : $cuerpo[0];
            },
            $tabla
        );

        return is_string($resultado) ? $resultado : $tabla;
    }
}
