<?php
/**
 * Opción única del plugin y sus valores por defecto.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Enums\Categoria;
use SJB\WpCookies\Enums\Posicion;
use SJB\WpCookies\Enums\PosicionBoton;
use SJB\WpCookies\Enums\Retardo;
use SJB\WpCookies\Traits\Singleton;

defined('ABSPATH') || exit;

/**
 * Lee la opción sjb_wp_cookies y expone valores tipados.
 */
class Ajustes {
    use Singleton;

    /**
     * Un ID de contenedor válido: GTM- y letras o números.
     */
    public const string PATRON_CONTENEDOR = '/^GTM-[A-Z0-9]+$/';

    /**
     * Copia en memoria de la opción. Se invalida al crearla o actualizarla.
     *
     * @var array<string, mixed>|null
     */
    private ?array $leidos = null;

    /**
     * Valores por defecto de la opción.
     *
     * traducciones guarda los textos de los idiomas que no son el principal:
     * idioma => [ clave => texto ]. El principal sigue en las claves planas.
     * titular, cif, domicilio, email e id_analytics son datos de la política,
     * los mismos para todos los idiomas. tabla_fichas y ancho_fichas son
     * las fichas de la tabla de cookies en el móvil.
     *
     * @return array<string, mixed>
     */
    public static function valoresPorDefecto(): array {
        return [
            'contenedor' => '',
            'pagina_politica' => 0,
            'version_politica' => 1,
            'meses' => 12,
            'retardo' => Retardo::IDLE->value,
            'borrar_al_desinstalar' => false,
            'titular' => '',
            'cif' => '',
            'domicilio' => '',
            'email' => '',
            'id_analytics' => '',
            'tabla_fichas' => true,
            'ancho_fichas' => 767,
            'marketing' => false,
            'preferencias' => false,
            'desc_necesarias' => '',
            'desc_analitica' => '',
            'desc_marketing' => '',
            'desc_preferencias' => '',
            'titulo' => '',
            'mensaje' => '',
            'boton_aceptar' => '',
            'boton_rechazar' => '',
            'boton_configurar' => '',
            'boton_guardar' => '',
            'titulo_configuracion' => '',
            'boton_aceptar_todo' => '',
            'boton_rechazar_todo' => '',
            'siempre_activa' => '',
            'posicion' => Posicion::ABAJO->value,
            'boton_flotante' => true,
            'posicion_boton' => PosicionBoton::IZQUIERDA->value,
            'traducciones' => [],
        ];
    }

    /**
     * Invalida la copia en memoria cuando WordPress escribe la opción.
     *
     * La primera vez la opción no existe y update_option() acaba en add_option(),
     * que no dispara el hook update_option_. Por eso se escuchan los dos.
     */
    protected function inicializar(): void {
        $olvidar = function (): void {
            $this->leidos = null;
        };

        add_action('update_option_' . Plugin::OPCION, $olvidar);
        add_action('add_option_' . Plugin::OPCION, $olvidar);
    }

    /**
     * Opción guardada, completada con los valores por defecto y sin claves ajenas.
     *
     * @return array<string, mixed>
     */
    public function todos(): array {
        if ($this->leidos !== null) {
            return $this->leidos;
        }

        $guardados = get_option(Plugin::OPCION, []);
        if (!is_array($guardados)) {
            $guardados = [];
        }

        $defecto = self::valoresPorDefecto();
        $this->leidos = array_intersect_key(array_merge($defecto, $guardados), $defecto);

        return $this->leidos;
    }

    /**
     * ID GTM- válido, o una cadena vacía.
     */
    public function idContenedor(): string {
        $id = $this->todos()['contenedor'] ?? '';
        if (!is_string($id)) {
            return '';
        }

        $id = strtoupper(trim($id));

        return preg_match(self::PATRON_CONTENEDOR, $id) === 1 ? $id : '';
    }

    /**
     * Categorías que el banner debe mostrar.
     *
     * @return list<Categoria>
     */
    public function categoriasActivas(): array {
        $valores = $this->todos();
        $activas = [Categoria::NECESARIAS, Categoria::ANALITICA];

        if (!empty($valores['marketing'])) {
            $activas[] = Categoria::MARKETING;
        }

        if (!empty($valores['preferencias'])) {
            $activas[] = Categoria::PREFERENCIAS;
        }

        return $activas;
    }

    /**
     * Modo de carga diferida. Si el valor guardado no es válido, idle.
     */
    public function retardo(): Retardo {
        $valor = $this->todos()['retardo'] ?? Retardo::IDLE->value;

        return is_string($valor) ? (Retardo::tryFrom($valor) ?? Retardo::IDLE) : Retardo::IDLE;
    }

    /**
     * Posición del banner. Si el valor guardado no es válido, abajo.
     */
    public function posicion(): Posicion {
        $valor = $this->todos()['posicion'] ?? Posicion::ABAJO->value;

        return is_string($valor) ? (Posicion::tryFrom($valor) ?? Posicion::ABAJO) : Posicion::ABAJO;
    }

    /**
     * Meses que dura la elección. Fuera de 1-24, el valor por defecto.
     */
    public function mesesDuracion(): int {
        $meses = $this->todos()['meses'] ?? 12;
        $meses = is_numeric($meses) ? (int) $meses : 12;

        if ($meses < 1 || $meses > 24) {
            return 12;
        }

        return $meses;
    }

    /**
     * Versión de la política. Como mínimo, 1.
     */
    public function versionPolitica(): int {
        $version = $this->todos()['version_politica'] ?? 1;
        $version = is_numeric($version) ? (int) $version : 1;

        return max(1, $version);
    }

    /**
     * ID de la página de la política, o 0 si no hay ninguna.
     */
    public function paginaPolitica(): int {
        $id = $this->todos()['pagina_politica'] ?? 0;

        return is_numeric($id) ? abs((int) $id) : 0;
    }

    /**
     * Texto guardado en esa clave, o una cadena vacía si no existe.
     *
     * Sin idioma, o con el idioma principal, lee la clave plana.
     * Con otro idioma, lee traducciones de ese idioma. Si lo guardado
     * no es un array de strings, se trata como vacío.
     */
    public function texto(string $clave, string $idioma = ''): string {
        if ($idioma !== '' && $idioma !== Textos::instancia()->idiomaPrincipal()) {
            $traducciones = $this->todos()['traducciones'] ?? null;
            if (!is_array($traducciones)) {
                return '';
            }

            $delIdioma = $traducciones[$idioma] ?? null;
            if (!is_array($delIdioma)) {
                return '';
            }

            $valor = $delIdioma[$clave] ?? '';

            return is_string($valor) ? $valor : '';
        }

        $valor = $this->todos()[$clave] ?? '';

        return is_string($valor) ? $valor : '';
    }
}
