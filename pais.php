<?php
/**
 * País del visitante según las variables del servidor.
 *
 * No carga WordPress: la página puede ir cacheada y esta respuesta no.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) !== __FILE__) {
    return;
}

require_once __DIR__ . '/vendor/autoload.php';

\SJB\WpCookies\Pais::responder();
