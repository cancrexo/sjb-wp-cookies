<?php
/**
 * Cuándo se carga Tag Manager después de decidir que toca cargarlo.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies\Enums;

defined('ABSPATH') || exit;

/**
 * Modo de carga diferida.
 */
enum Retardo: string {
    case IDLE = 'idle';
    case INTERACCION = 'interaccion';

    /**
     * Texto visible del modo.
     */
    public function etiqueta(): string {
        return match ($this) {
            self::IDLE => __('Cuando el navegador queda libre, tras cargar la página', 'sjb-wp-cookies'),
            self::INTERACCION => __('A la primera interacción', 'sjb-wp-cookies'),
        };
    }
}
