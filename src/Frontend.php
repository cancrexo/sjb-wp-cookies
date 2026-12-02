<?php
/**
 * Cabecera pública: consentimiento, país y carga de Tag Manager.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Enums\Categoria;
use SJB\WpCookies\Traits\Singleton;

defined('ABSPATH') || exit;

/**
 * Imprime en wp_head la configuración y cabecera.js, iguales para todos los visitantes.
 */
class Frontend {
    use Singleton;

    /**
     * Nombre de la cookie de consentimiento.
     */
    public const string COOKIE = 'sjb_wp_cookies';

    /**
     * Clave de sessionStorage con la marca de país.
     */
    public const string CLAVE_PAIS = 'sjb_wp_cookies_pais';

    /**
     * Imprime el consentimiento al principio de la cabecera.
     */
    protected function inicializar(): void {
        add_action('wp_head', [$this, 'cabecera'], 0);
    }

    /**
     * Configuración y script inline. Si no hay contenedor o no se puede leer el JS, no imprime nada.
     *
     * No lee la cookie ni el país: eso lo decide el navegador, para que la página se pueda cachear.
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
            'fuente' => Pais::fuente()->value,
            'regiones' => Pais::regiones(),
            'paisUrl' => esc_url_raw(plugins_url('pais.php', Plugin::ruta())),
            'clavePais' => self::CLAVE_PAIS,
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
}
