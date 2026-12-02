<?php
/**
 * De dónde puede salir el país del visitante.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies\Enums;

/**
 * Fuente del país en la petición actual.
 */
enum FuentePais: string {
    case CLOUDFLARE = 'cloudflare';
    case SERVIDOR = 'servidor';
    case ZONA = 'zona';

    /**
     * Texto visible de la fuente.
     *
     * Usa __(), así que solo se llama con WordPress cargado (pantalla de ajustes).
     */
    public function etiqueta(): string {
        return match ($this) {
            self::CLOUDFLARE => __('Cloudflare', 'sjb-wp-cookies'),
            self::SERVIDOR => __('Variables del servidor', 'sjb-wp-cookies'),
            self::ZONA => __('Zona horaria del navegador', 'sjb-wp-cookies'),
        };
    }
}
