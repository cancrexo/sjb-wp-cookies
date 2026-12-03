<?php
/**
 * Textos finales del banner.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Traits\Singleton;

defined('ABSPATH') || exit;

/**
 * Texto guardado en los ajustes, si no está vacío, o el de por defecto.
 *
 * Polylang se añade en F1-4: registrarCadenas() y la traducción dentro de todos().
 */
class Textos {
    use Singleton;

    /**
     * Textos ya calculados en esta petición.
     *
     * @var array<string, string>|null
     */
    private ?array $textos = null;

    /**
     * Textos finales del banner, calculados una vez por petición.
     *
     * Las claves sin campo no están en la opción: texto() devuelve vacío y se queda el de por defecto.
     *
     * @return array<string, string>
     */
    public function todos(): array {
        if ($this->textos !== null) {
            return $this->textos;
        }

        $defecto = [
            'titulo' => __('Usamos cookies', 'sjb-wp-cookies'),
            'mensaje' => __(
                'Usamos cookies de analítica y, si hace falta, de otras categorías. Puedes aceptarlas, rechazarlas o configurarlas. Más información en nuestra [sjb_cookies_politica].',
                'sjb-wp-cookies'
            ),
            'boton_aceptar' => __('Aceptar', 'sjb-wp-cookies'),
            'boton_rechazar' => __('Rechazar', 'sjb-wp-cookies'),
            'boton_configurar' => __('Configurar', 'sjb-wp-cookies'),
            'boton_guardar' => __('Guardar', 'sjb-wp-cookies'),
            'desc_necesarias' => __('Permiten que el sitio funcione y no se pueden desactivar.', 'sjb-wp-cookies'),
            'desc_analitica' => __('Miden las visitas para saber cómo se usa el sitio.', 'sjb-wp-cookies'),
            'desc_marketing' => __('Sirven para mostrar anuncios y medir campañas.', 'sjb-wp-cookies'),
            'desc_preferencias' => __('Recuerdan opciones del sitio, como el idioma.', 'sjb-wp-cookies'),
            'titulo_configuracion' => __('Configuración de cookies', 'sjb-wp-cookies'),
            'boton_aceptar_todo' => __('Aceptar todo', 'sjb-wp-cookies'),
            'boton_rechazar_todo' => __('Rechazar todo', 'sjb-wp-cookies'),
            'enlace_politica' => __('Política de cookies', 'sjb-wp-cookies'),
            'enlace_ajustes' => __('Configurar cookies', 'sjb-wp-cookies'),
            'siempre_activa' => __('Siempre activa', 'sjb-wp-cookies'),
        ];

        $ajustes = Ajustes::instancia();
        $textos = [];
        foreach ($defecto as $clave => $texto) {
            $guardado = trim($ajustes->texto($clave));
            $textos[$clave] = $guardado !== '' ? $guardado : $texto;
        }

        $this->textos = $textos;

        return $this->textos;
    }
}
