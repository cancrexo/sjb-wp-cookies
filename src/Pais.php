<?php
/**
 * País del visitante sin cargar WordPress, para que lo use pais.php.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Enums\FuentePais;

/**
 * Fuente de país, regiones restringidas y respuesta JSON del endpoint.
 */
class Pais {
    /**
     * EEE, Reino Unido y Suiza.
     *
     * @var list<string>
     */
    public const array REGIONES_RESTRINGIDAS = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
        'DE', 'GR', 'HU', 'IS', 'IE', 'IT', 'LV', 'LI', 'LT', 'LU',
        'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
        'GB', 'CH',
    ];

    /**
     * Variables de servidor que pueden traer el código de país, por este orden.
     *
     * @var list<string>
     */
    public const array VARIABLES_SERVIDOR = [
        'GEOIP_COUNTRY_CODE',
        'MM_COUNTRY_CODE',
        'HTTP_X_COUNTRY_CODE',
    ];

    /**
     * De dónde puede leer el navegador el país en esta petición.
     *
     * El filtro sjb_wp_cookies_fuente solo se aplica si WordPress está cargado.
     * Si devuelve un valor que no es una fuente conocida, se usa la zona horaria.
     */
    public static function fuente(): FuentePais {
        if (!empty($_SERVER['HTTP_CF_RAY']) || !empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
            $fuente = FuentePais::CLOUDFLARE;
        } elseif (self::codigoServidor() !== '') {
            $fuente = FuentePais::SERVIDOR;
        } else {
            $fuente = FuentePais::ZONA;
        }

        if (!function_exists('apply_filters')) {
            return $fuente;
        }

        $filtrada = apply_filters('sjb_wp_cookies_fuente', $fuente->value);
        if (!is_string($filtrada)) {
            return FuentePais::ZONA;
        }

        return FuentePais::tryFrom($filtrada) ?? FuentePais::ZONA;
    }

    /**
     * Primer código de país válido de las variables del servidor, o una cadena vacía.
     *
     * Válido: dos letras A-Z, distinto de XX.
     */
    public static function codigoServidor(): string {
        foreach (self::VARIABLES_SERVIDOR as $clave) {
            $valor = $_SERVER[$clave] ?? null;
            if (!is_string($valor)) {
                continue;
            }

            $codigo = strtoupper(trim($valor));
            if (preg_match('/^[A-Z]{2}$/', $codigo) === 1 && $codigo !== 'XX') {
                return $codigo;
            }
        }

        return '';
    }

    /**
     * Países donde, sin decisión previa, no se carga Tag Manager.
     *
     * El filtro sjb_wp_cookies_regiones solo se aplica si WordPress está cargado.
     *
     * @return list<string>
     */
    public static function regiones(): array {
        $regiones = self::REGIONES_RESTRINGIDAS;

        if (function_exists('apply_filters')) {
            $filtradas = apply_filters('sjb_wp_cookies_regiones', self::REGIONES_RESTRINGIDAS);
            if (is_array($filtradas)) {
                $regiones = $filtradas;
            }
        }

        $limpias = [];
        foreach ($regiones as $codigo) {
            $codigo = strtoupper(trim((string) $codigo));
            if (preg_match('/^[A-Z]{2}$/', $codigo) === 1) {
                $limpias[] = $codigo;
            }
        }

        return array_values(array_unique($limpias));
    }

    /**
     * Envía el código de país en JSON, sin caché, y termina.
     */
    public static function responder(): never {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Robots-Tag: noindex');

        echo json_encode(
            ['pais' => self::codigoServidor()],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );

        exit;
    }
}
