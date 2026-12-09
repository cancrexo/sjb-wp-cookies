<?php
/**
 * Posición del banner en la pantalla.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies\Enums;

defined('ABSPATH') || exit;

/**
 * Dónde se muestra la primera capa del banner.
 */
enum Posicion: string {
    case ARRIBA = 'arriba';
    case CENTRO = 'centro';
    case ABAJO = 'abajo';

    /**
     * Texto visible de la posición.
     */
    public function etiqueta(): string {
        return match ($this) {
            self::ARRIBA => __('Barra arriba', 'sjb-wp-cookies'),
            self::CENTRO => __('Ventana en el centro', 'sjb-wp-cookies'),
            self::ABAJO => __('Barra abajo', 'sjb-wp-cookies'),
        };
    }
}
