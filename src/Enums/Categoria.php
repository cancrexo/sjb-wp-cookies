<?php
/**
 * Categorías de cookies y sus señales de Consent Mode.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies\Enums;

defined('ABSPATH') || exit;

/**
 * Categoría de consentimiento.
 */
enum Categoria: string {
    case NECESARIAS = 'necesarias';
    case ANALITICA = 'analitica';
    case MARKETING = 'marketing';
    case PREFERENCIAS = 'preferencias';

    /**
     * Texto visible de la categoría.
     */
    public function etiqueta(): string {
        return match ($this) {
            self::NECESARIAS => __('Necesarias', 'sjb-wp-cookies'),
            self::ANALITICA => __('Analítica', 'sjb-wp-cookies'),
            self::MARKETING => __('Marketing', 'sjb-wp-cookies'),
            self::PREFERENCIAS => __('Preferencias', 'sjb-wp-cookies'),
        };
    }

    /**
     * Señales de Consent Mode que controla esta categoría.
     *
     * @return list<string>
     */
    public function senales(): array {
        return match ($this) {
            self::NECESARIAS => ['functionality_storage', 'security_storage'],
            self::ANALITICA => ['analytics_storage'],
            self::MARKETING => ['ad_storage', 'ad_user_data', 'ad_personalization'],
            self::PREFERENCIAS => ['personalization_storage'],
        };
    }

    /**
     * La categoría no se puede desactivar.
     */
    public function obligatoria(): bool {
        return $this === self::NECESARIAS;
    }
}
