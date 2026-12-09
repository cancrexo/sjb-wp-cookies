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
 * Carga los textos, la API REST y, según el contexto, la pantalla de ajustes o la parte pública.
 */
class Plugin {
    use Singleton;

    public const string VERSION = '1.2.0';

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
     * Carga los textos, registra la API y crea la pantalla de ajustes o la cabecera pública.
     *
     * En la parte pública prepara la tienda cuando WooCommerce ya está cargado.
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
        } else {
            Frontend::instancia();

            // Este plugin carga antes que WooCommerce. En plugins_loaded ya están todos.
            add_action('plugins_loaded', static function (): void {
                if (class_exists('WooCommerce')) {
                    Tienda::instancia();
                }
            });
        }
    }

    /**
     * Borra la opción al desinstalar solo si el usuario lo ha pedido.
     *
     * Antes se borraba siempre. En la desinstalación Ajustes no está cargado,
     * así que se lee la opción directamente. sanearValor() guarda el interruptor
     * como bool: solo true provoca el borrado. Si no existe, no es un array o
     * no trae la clave, se conserva.
     */
    public static function desinstalar(): void {
        $opcion = get_option(self::OPCION, []);
        if (is_array($opcion) && ($opcion['borrar_al_desinstalar'] ?? null) === true) {
            delete_option(self::OPCION);
        }
    }
}
