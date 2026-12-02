<?php
/**
 * Instancia única, independiente en cada clase que usa el rasgo.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies\Traits;

defined('ABSPATH') || exit;

/**
 * Una sola instancia por clase, con el arranque en inicializar().
 */
trait Singleton {
    /**
     * PHP 8.3 no admite `static` como tipo de propiedad.
     * `self` se copia en cada clase que usa el rasgo, así que no se comparte.
     */
    private static ?self $instancia = null;

    /**
     * Devuelve la instancia única de la clase que usa el rasgo.
     */
    public static function instancia(): static {
        if (self::$instancia === null) {
            self::$instancia = new static();
        }

        return self::$instancia;
    }

    /**
     * Arranca la clase. El trabajo propio va en inicializar().
     */
    private function __construct() {
        $this->inicializar();
    }

    /**
     * Registra los hooks de la clase que usa el rasgo.
     */
    protected function inicializar(): void {
    }

    /**
     * Impide clonar la instancia.
     */
    private function __clone() {
    }

    /**
     * Impide deserializar la instancia.
     */
    public function __wakeup(): never {
        throw new \LogicException('No se puede deserializar una instancia única.');
    }
}
