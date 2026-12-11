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
 * El texto por defecto lo traduce el fichero .po, en el locale de la página.
 * Con Polylang, el texto propio se guarda por idioma en los ajustes.
 * Sin Polylang, hay un solo texto por campo.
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
     * Slug del idioma de Polylang en esta petición, o cadena vacía.
     *
     * En la web es el idioma de la página. En el administrador, el de la barra
     * superior: con «Todos los idiomas» Polylang devuelve false y aquí queda vacío.
     */
    public function idioma(): string {
        if (!function_exists('pll_current_language')) {
            return '';
        }

        $idioma = pll_current_language();

        return is_string($idioma) && $idioma !== '' ? $idioma : '';
    }

    /**
     * Slug del idioma principal de Polylang, o cadena vacía.
     *
     * Sin la función, o si no devuelve un string, no hay idioma principal
     * y los textos se leen de las claves planas.
     */
    public function idiomaPrincipal(): string {
        if (!function_exists('pll_default_language')) {
            return '';
        }

        $idioma = pll_default_language();

        return is_string($idioma) && $idioma !== '' ? $idioma : '';
    }

    /**
     * Dato de un idioma de Polylang (locale, name), o cadena vacía.
     *
     * Polylang 3.9 no define pll_get_language(). Si existe, se usa; si no,
     * se lee el idioma del modelo, que sí lo devuelve por slug.
     */
    public function datoIdioma(string $idioma, string $campo): string {
        if ($idioma === '') {
            return '';
        }

        if (function_exists('pll_get_language')) {
            $valor = pll_get_language($idioma, $campo);

            return is_string($valor) ? $valor : '';
        }

        if (!function_exists('PLL')) {
            return '';
        }

        $lenguaje = PLL()->model->get_language($idioma);
        if (!$lenguaje instanceof \PLL_Language) {
            return '';
        }

        $valor = $lenguaje->get_prop($campo);

        return is_string($valor) ? $valor : '';
    }

    /**
     * Textos por defecto del banner, traducidos con el fichero .po.
     *
     * Sin idioma, usa el locale de la petición. Con un idioma de Polylang,
     * cambia a su locale solo para calcular la lista y lo restaura antes de devolver.
     * Si el cambio no llega a hacerse, no se restaura: no hay nada que deshacer.
     *
     * @return array<string, string>
     */
    public function porDefecto(string $idioma = ''): array {
        $locale = $idioma === '' ? '' : $this->datoIdioma($idioma, 'locale');
        $restaurar = $locale !== '' && switch_to_locale($locale);

        try {
            return [
                'titulo' => __('Usamos cookies', 'sjb-wp-cookies'),
                'mensaje' => __(
                    'Usamos cookies propias y de terceros para analizar cómo se usa la web. Puedes aceptarlas, rechazarlas o elegir cuáles permites. [sjb_cookies_politica texto="Consulta nuestra política de cookies."]',
                    'sjb-wp-cookies'
                ),
                'boton_aceptar' => __('Aceptar', 'sjb-wp-cookies'),
                'boton_rechazar' => __('Rechazar', 'sjb-wp-cookies'),
                'boton_configurar' => __('Configurar', 'sjb-wp-cookies'),
                'boton_guardar' => __('Guardar', 'sjb-wp-cookies'),
                'desc_necesarias' => __('Permiten que el sitio funcione y no se pueden desactivar.', 'sjb-wp-cookies'),
                'desc_analitica' => __('Google Analytics mide las visitas para saber cómo se usa el sitio.', 'sjb-wp-cookies'),
                'desc_marketing' => __('Sirven para mostrar anuncios y medir campañas.', 'sjb-wp-cookies'),
                'desc_preferencias' => __('Recuerdan opciones del sitio, como el idioma.', 'sjb-wp-cookies'),
                'titulo_configuracion' => __('Configuración de cookies', 'sjb-wp-cookies'),
                'boton_aceptar_todo' => __('Aceptar todo', 'sjb-wp-cookies'),
                'boton_rechazar_todo' => __('Rechazar todo', 'sjb-wp-cookies'),
                'enlace_politica' => __('Política de cookies', 'sjb-wp-cookies'),
                'enlace_ajustes' => __('Configurar cookies', 'sjb-wp-cookies'),
                'siempre_activa' => __('Siempre activa', 'sjb-wp-cookies'),
            ];
        } finally {
            if ($restaurar) {
                restore_previous_locale();
            }
        }
    }

    /**
     * Textos finales del banner.
     *
     * Sin idioma, usa el de la petición y guarda el resultado: en la web es el
     * de la página y en el escritorio el del usuario. Con un idioma de Polylang,
     * calcula ese idioma y no toca la caché.
     * Si el locale está cambiado (is_locale_switched), tampoco guarda la caché:
     * el texto de la política cambia al idioma de la web para no usar el del usuario.
     *
     * Las claves sin campo no están en la opción: texto() devuelve vacío y se queda el de por defecto.
     * El texto propio es el del idioma pedido. Si está vacío, se usa el de por defecto, ya traducido.
     *
     * @return array<string, string>
     */
    public function todos(string $idioma = ''): array {
        $cachear = $idioma === '' && !is_locale_switched();
        if ($cachear && $this->textos !== null) {
            return $this->textos;
        }

        $ajustes = Ajustes::instancia();
        $idiomaTexto = $idioma === '' ? $this->idioma() : $idioma;
        $textos = [];
        foreach ($this->porDefecto($idiomaTexto) as $clave => $texto) {
            $guardado = trim($ajustes->texto($clave, $idiomaTexto));
            $textos[$clave] = $guardado !== '' ? $guardado : $texto;
        }

        if ($cachear) {
            $this->textos = $textos;
        }

        return $textos;
    }
}
