<?php
/**
 * Rutas REST del plugin.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Enums\Pestana;
use SJB\WpCookies\Traits\Singleton;

defined('ABSPATH') || exit;

/**
 * API REST sjb-wp-cookies/v1. Un solo formato de respuesta.
 */
class Api {
    use Singleton;

    public const string ESPACIO = 'sjb-wp-cookies/v1';

    /**
     * Registra las rutas al arrancar la API.
     */
    protected function inicializar(): void {
        add_action('rest_api_init', [$this, 'registrarRutas']);
    }

    /**
     * POST /ajustes: guarda la pestaña enviada.
     */
    public function registrarRutas(): void {
        $pestanas = [];
        foreach (Pestana::cases() as $caso) {
            if ($caso === Pestana::ESTADO) {
                continue;
            }

            $pestanas[] = $caso->value;
        }

        register_rest_route(self::ESPACIO, '/ajustes', [
            'methods' => \WP_REST_Server::CREATABLE,
            'permission_callback' => [$this, 'permiso'],
            'callback' => [$this, 'guardarAjustes'],
            'args' => [
                'pestana' => [
                    'type' => 'string',
                    'required' => true,
                    'enum' => $pestanas,
                ],
                'idioma' => [
                    'type' => 'string',
                    'required' => false,
                ],
                // additionalProperties en true para no perder claves: el esquema
                // no las enumera. Quien sanea es Admin::sanear().
                'valores' => [
                    'type' => 'object',
                    'required' => true,
                    'additionalProperties' => true,
                ],
            ],
        ]);
    }

    /**
     * Único control de permisos de las rutas de esta clase.
     */
    public function permiso(): bool {
        return current_user_can('manage_options');
    }

    /**
     * Sanea la pestaña con Admin::sanear() y guarda la opción.
     */
    public function guardarAjustes(\WP_REST_Request $peticion): \WP_REST_Response {
        if (!function_exists('add_settings_error') || !function_exists('get_settings_errors')) {
            require_once ABSPATH . 'wp-admin/includes/template.php';
        }

        $bruta = $peticion->get_param('pestana');
        $pestana = Pestana::tryFrom(is_string($bruta) ? $bruta : '');
        if (!$pestana instanceof Pestana || $pestana === Pestana::ESTADO) {
            return $this->responder(
                false,
                __('La pestaña no es válida.', 'sjb-wp-cookies'),
                [],
                [],
                400
            );
        }

        $valores = $peticion->get_param('valores');
        if (!is_array($valores)) {
            $valores = [];
        }

        $admin = Admin::instancia();
        $idioma = $admin->normalizarIdioma($peticion->get_param('idioma'));

        $entrada = $valores;
        $entrada['_pestana'] = $pestana->value;
        $entrada['_idioma'] = $idioma;

        $resultado = $admin->sanear($entrada);
        // false solo significa que la opción no ha cambiado.
        update_option(Plugin::OPCION, $resultado);

        $errores = [];
        foreach (get_settings_errors(Plugin::OPCION) as $aviso) {
            if (!is_array($aviso) || !isset($aviso['message']) || !is_string($aviso['message'])) {
                continue;
            }

            $errores[] = $aviso['message'];
        }

        $guardados = [];
        foreach ($admin->campos($pestana) as $campo) {
            $clave = (string) $campo['clave'];
            if (!array_key_exists($clave, $resultado)) {
                continue;
            }

            // El texto de otro idioma no está en la clave plana: si se devolviera,
            // el formulario se rellenaría con el del idioma principal.
            $guardados[$clave] = $admin->esTextoTraducible($campo)
                ? Ajustes::instancia()->texto($clave, $idioma)
                : $resultado[$clave];
        }

        if ($errores === []) {
            return $this->responder(
                true,
                __('Ajustes guardados.', 'sjb-wp-cookies'),
                [],
                ['valores' => $guardados]
            );
        }

        return $this->responder(
            false,
            __('Ajustes guardados con avisos.', 'sjb-wp-cookies'),
            $errores,
            ['valores' => $guardados]
        );
    }

    /**
     * Formato único de todas las rutas: ok, mensaje, errores y datos.
     *
     * @param list<string>         $errores
     * @param array<string, mixed> $datos
     */
    public function responder(
        bool $ok,
        string $mensaje,
        array $errores = [],
        array $datos = [],
        int $estado = 200
    ): \WP_REST_Response {
        return new \WP_REST_Response(
            [
                'ok' => $ok,
                'mensaje' => $mensaje,
                'errores' => array_values($errores),
                'datos' => $datos,
            ],
            $estado
        );
    }
}
