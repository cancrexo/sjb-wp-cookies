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
            self::IZQUIERDA => __('Abajo a la izquierda', 'sjb-wp-cookies'),
            self::CENTRO => __('Abajo en el centro', 'sjb-wp-cookies'),
            self::DERECHA => __('Abajo a la derecha', 'sjb-wp-cookies'),
        };
    }
}
