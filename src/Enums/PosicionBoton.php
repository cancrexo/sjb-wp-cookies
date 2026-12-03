<?php
/**
 * Posición del botón flotante en la pantalla.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies\Enums;

defined('ABSPATH') || exit;

/**
 * Dónde se muestra el botón flotante para volver a abrir la configuración.
 */
enum PosicionBoton: string {
    case IZQUIERDA = 'izquierda';
    case CENTRO = 'centro';
    case DERECHA = 'derecha';

    /**
     * Texto visible de la posición.
     */
    public function etiqueta(): string {
        return match ($this) {
            self::IZQUIERDA => __('Izquierda', 'sjb-wp-cookies'),
            self::CENTRO => __('Centro', 'sjb-wp-cookies'),
            self::DERECHA => __('Derecha', 'sjb-wp-cookies'),
        };
    }
}
