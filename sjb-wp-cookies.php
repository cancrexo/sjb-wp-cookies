<?php
/**
 * Plugin Name: SJB WP Cookies
 * Plugin URI: https://www.sjbdixital.es
 * Description: Banner de cookies propio, Consent Mode v2 y carga condicional de Google Tag Manager.
 * Version: 1.1.0
 * Author: Daniel "Cancrexo" Prol
 * Author URI: https://www.sjbdixital.es
 * Requires at least: 6.0
 * Requires PHP: 8.3
 * Text Domain: sjb-wp-cookies
 * Domain Path: /languages
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

require_once __DIR__ . '/vendor/autoload.php';

register_uninstall_hook(__FILE__, [\SJB\WpCookies\Plugin::class, 'desinstalar']);

\SJB\WpCookies\Plugin::instancia();
