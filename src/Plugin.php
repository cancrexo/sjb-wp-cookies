<?php
/**
 * Arranque del plugin.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Traits\Singleton;

defined('ABSPATH') || exit;

/**
 * Carga los textos, la API REST y, en el administrador, la pantalla de ajustes.
 */
class Plugin {
    use Singleton;

    public const string VERSION = '0.1.0';

    public const string SLUG = 'sjb-wp-cookies';

    public const string OPCION = 'sjb_wp_cookies';

    /**
     * Ruta del fichero principal, calculada desde src/.
     * Contiene "..": plugin_basename() no lo resuelve; usar ruta().
     */
    public const string FICHERO = __DIR__ . '/../sjb-wp-cookies.php';

    /**
     * Ruta real del fichero principal.
     */
    public static function ruta(): string {
        $ruta = realpath(self::FICHERO);

        return $ruta === false ? self::FICHERO : $ruta;
    }

    /**
     * Carga los textos, registra la API y crea la pantalla de ajustes en el administrador.
     */
    protected function inicializar(): void {
        add_action('init', static function (): void {
            load_plugin_textdomain(
                'sjb-wp-cookies',
                false,
                dirname(plugin_basename(self::ruta())) . '/languages'
            );
        });

        // Las peticiones REST no pasan por is_admin().
        Api::instancia();

        if (is_admin()) {
            Admin::instancia();
        }
    }

    /**
     * Borra la opción al desinstalar el plugin.
     */
    public static function desinstalar(): void {
        delete_option(self::OPCION);
    }
}
