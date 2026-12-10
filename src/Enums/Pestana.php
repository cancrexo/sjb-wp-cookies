<?php
/**
 * Pestañas de la pantalla de ajustes.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies\Enums;

defined('ABSPATH') || exit;

/**
 * Pestaña de Ajustes → SJB WP Cookies.
 */
enum Pestana: string {
    case GENERAL = 'general';
    case BANNER = 'banner';
    case CATEGORIAS = 'categorias';
    case ESTADO = 'estado';

    /**
     * Texto visible de la pestaña.
     */
    public function etiqueta(): string {
        return match ($this) {
            self::GENERAL => __('General', 'sjb-wp-cookies'),
            self::BANNER => __('Banner', 'sjb-wp-cookies'),
            self::CATEGORIAS => __('Categorías', 'sjb-wp-cookies'),
            self::ESTADO => __('Estado', 'sjb-wp-cookies'),
        };
    }

    /**
     * Pestaña de la petición, o General si no es válida.
     */
    public static function desdePeticion(): self {
        $tab = $_GET['tab'] ?? '';
        if (!is_string($tab)) {
            return self::GENERAL;
        }

        return self::tryFrom(sanitize_key($tab)) ?? self::GENERAL;
    }
}
