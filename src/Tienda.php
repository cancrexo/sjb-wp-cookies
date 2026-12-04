<?php
/**
 * Eventos de WooCommerce para Google Analytics 4.
 *
 * @package sjb-wp-cookies
 * @author  Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

declare(strict_types=1);

namespace SJB\WpCookies;

use SJB\WpCookies\Traits\Singleton;

defined('ABSPATH') || exit;

/**
 * Formatea productos y escribe eventos de tienda en el dataLayer.
 *
 * Siempre se escribe el dataLayer: sin consentimiento el navegador no envía nada a Google.
 */
class Tienda {
    use Singleton;

    /**
     * Plantillas que The7 pinta sin woocommerce_after_shop_loop_item.
     *
     * nombre es el del bucle de WooCommerce. clave es la de $args con los productos.
     *
     * @var array<string, array{nombre: string, clave: string}>
     */
    public const array PLANTILLAS_LISTADO = [
        'single-product/related.php' => [
            'nombre' => 'related',
            'clave' => 'related_products',
        ],
        'single-product/up-sells.php' => [
            'nombre' => 'up-sells',
            'clave' => 'upsells',
        ],
        'cart/cross-sells.php' => [
            'nombre' => 'cross-sells',
            'clave' => 'cross_sells',
        ],
    ];

    /**
     * Productos de los listados de esta página, agrupados por nombre de lista.
     *
     * @var array<string, list<array<string, mixed>>>
     */
    private array $listados = [];

    /**
     * Permalink de cada producto apuntado a la primera lista e índice de la página.
     *
     * La clave es la dirección tal como la da WooCommerce. El JavaScript
     * normaliza los dos lados; aquí no se toca.
     *
     * @var array<string, array{lista: string, indice: int}>
     */
    private array $enlaces = [];

    /**
     * Acumula los listados y escribe los eventos en el pie.
     *
     * El pie llega cuando ya se han pintado todos los listados de la página.
     */
    protected function inicializar(): void {
        add_action('woocommerce_after_shop_loop_item', [$this, 'acumularItemListado']);
        add_action('woocommerce_before_template_part', [$this, 'acumularDesdePlantilla'], 10, 4);
        add_action('wp_footer', [$this, 'emitirListado']);
        add_action('wp_footer', [$this, 'emitirProducto']);
    }

    /**
     * Guarda el producto global del listado. No escribe nada.
     *
     * El índice es el del bucle de WooCommerce (1 el primero) más el desplazamiento
     * de la página, igual que GTM4WP.
     */
    public function acumularItemListado(): void {
        global $product;

        if (!$product instanceof \WC_Product) {
            return;
        }

        $nombre = $this->nombreLista();
        $posicion = (int) wc_get_loop_prop('loop');

        $pagina = (int) get_query_var('paged');
        if ($pagina < 1) {
            $pagina = 1;
        }

        $porPagina = (int) get_query_var('posts_per_page');
        if ($porPagina < 1) {
            $porPagina = 1;
        }

        $this->guardarItemListado($product, $nombre, $posicion + ($porPagina * ($pagina - 1)));
    }

    /**
     * Acumula relacionados, recomendaciones y ventas cruzadas.
     *
     * The7 no llama a woocommerce_after_shop_loop_item en esas plantillas.
     * WooCommerce ya trae los productos en $args. $ruta y $localizada las pasa el hook.
     *
     * @param array<string, mixed> $args
     */
    public function acumularDesdePlantilla(string $plantilla, string $ruta, string $localizada, array $args): void {
        if (!isset(self::PLANTILLAS_LISTADO[$plantilla])) {
            return;
        }

        $mapa = self::PLANTILLAS_LISTADO[$plantilla];
        $productos = $args[$mapa['clave']] ?? null;
        if (!is_array($productos)) {
            return;
        }

        $indice = 0;
        foreach ($productos as $producto) {
            if (!$producto instanceof \WC_Product) {
                continue;
            }

            $indice++;
            $this->guardarItemListado($producto, $mapa['nombre'], $indice);
        }
    }

    /**
     * Guarda un producto en su lista. El mismo item_id en el mismo índice no se repite.
     *
     * La primera vez que aparece una dirección se queda con esa lista e índice.
     */
    private function guardarItemListado(\WC_Product $producto, string $nombre, int $indice): void {
        $datos = $this->datosProducto($producto, [
            'index' => $indice,
            'item_list_name' => $nombre,
        ]);

        foreach ($this->listados[$nombre] ?? [] as $guardado) {
            if (($guardado['item_id'] ?? null) === $datos['item_id'] && ($guardado['index'] ?? null) === $indice) {
                return;
            }
        }

        $this->listados[$nombre][] = $datos;

        $direccion = $producto->get_permalink();
        if (is_string($direccion) && $direccion !== '' && !isset($this->enlaces[$direccion])) {
            $this->enlaces[$direccion] = [
                'lista' => $nombre,
                'indice' => $indice,
            ];
        }
    }

    /**
     * Un view_item_list por cada nombre de lista.
     *
     * Con productos, antes encola tienda.js y el mapa de enlaces. Sin productos,
     * no escribe nada. El script se imprime en el pie, en la prioridad 20.
     */
    public function emitirListado(): void {
        if ($this->listados !== []) {
            $manejador = Plugin::SLUG . '-tienda';

            wp_enqueue_script(
                $manejador,
                plugins_url('assets/js/tienda.js', Plugin::ruta()),
                [],
                Plugin::VERSION,
                [
                    'strategy' => 'defer',
                    'in_footer' => true,
                ]
            );

            $json = wp_json_encode(
                $this->enlaces,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );
            if (is_string($json)) {
                wp_add_inline_script($manejador, 'window.sjbTiendaEnlaces = ' . $json . ';', 'before');
            }
        }

        foreach ($this->listados as $nombre => $items) {
            $this->imprimir('view_item_list', [
                'item_list_name' => $nombre,
                'items' => $items,
            ]);
        }
    }

    /**
     * view_item de la ficha. En un variable, los datos son los del producto padre.
     */
    public function emitirProducto(): void {
        if (!is_product()) {
            return;
        }

        $producto = wc_get_product(get_queried_object_id());
        if (!$producto instanceof \WC_Product) {
            return;
        }

        $datos = $this->datosProducto($producto, ['quantity' => 1]);

        $this->imprimir('view_item', [
            'currency' => get_woocommerce_currency(),
            'value' => $datos['price'],
            'items' => [$datos],
        ]);
    }

    /**
     * Nombre del listado: el del bucle, o el título de la tienda, categoría o página.
     */
    private function nombreLista(): string {
        $nombre = wc_get_loop_prop('name');
        if (is_string($nombre) && $nombre !== '') {
            return $nombre;
        }

        if (function_exists('woocommerce_page_title')) {
            $titulo = woocommerce_page_title(false);
            if (is_string($titulo) && $titulo !== '') {
                return $titulo;
            }
        }

        $consultada = get_queried_object();
        if ($consultada instanceof \WP_Post) {
            return get_the_title($consultada);
        }

        return get_the_title();
    }

    /**
     * Datos de un producto en formato GA4.
     *
     * En una variación, el nombre y las categorías salen del producto padre
     * y el identificador es el de la variación.
     *
     * @param array<string, mixed> $extra Claves que añade quien llama (quantity, index, item_list_name…).
     * @return array<string, mixed>
     */
    public function datosProducto(\WC_Product $producto, array $extra = []): array {
        $esVariacion = $producto instanceof \WC_Product_Variation;
        $idCategorias = $producto->get_id();
        $nombre = $producto->get_title();

        if ($esVariacion) {
            $idCategorias = $producto->get_parent_id();
            $padre = wc_get_product($idCategorias);
            if ($padre instanceof \WC_Product) {
                $nombre = $padre->get_title();
            }
        }

        $datos = [
            'item_id' => $producto->get_id(),
            'item_name' => $nombre,
        ];

        if ($esVariacion) {
            $datos['item_variant'] = implode(',', $producto->get_variation_attributes());
        }

        $nivel = 0;
        foreach ($this->categorias($idCategorias) as $categoria) {
            $clave = $nivel === 0 ? 'item_category' : 'item_category' . ($nivel + 1);
            $datos[$clave] = $categoria;
            $nivel++;
        }

        $datos['price'] = round((float) wc_get_price_to_display($producto), 2);

        return array_merge($datos, $extra);
    }

    /**
     * Escribe el evento en la página.
     *
     * Primero vacía ecommerce y después empuja el evento. Los indicadores HEX
     * impiden que un nombre con <, > o comillas cierre el script.
     *
     * @param array<string, mixed> $ecommerce Objeto ecommerce del evento.
     */
    public function imprimir(string $evento, array $ecommerce): void {
        $opciones = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

        $limpieza = wp_json_encode(['ecommerce' => null], $opciones);
        $envio = wp_json_encode(
            [
                'event' => $evento,
                'ecommerce' => $ecommerce,
            ],
            $opciones
        );
        if (!is_string($limpieza) || !is_string($envio)) {
            return;
        }

        echo "<script>\n";
        echo "window.dataLayer = window.dataLayer || [];\n";
        echo 'dataLayer.push(' . $limpieza . ");\n";
        echo 'dataLayer.push(' . $envio . ");\n";
        echo "</script>\n";
    }

    /**
     * Ruta de la primera categoría, de la raíz a la hoja, con cinco niveles como máximo.
     *
     * @return list<string>
     */
    private function categorias(int $idProducto): array {
        $terminos = wp_get_post_terms($idProducto, 'product_cat');
        if (is_wp_error($terminos) || $terminos === []) {
            return [];
        }

        $termino = $terminos[0];
        if (!$termino instanceof \WP_Term) {
            return [];
        }

        // get_ancestors() va del padre a la raíz y no incluye el propio término.
        $ids = array_reverse(get_ancestors($termino->term_id, 'product_cat', 'taxonomy'));
        $ids[] = $termino->term_id;

        $nombres = [];
        foreach ($ids as $id) {
            if (count($nombres) >= 5) {
                break;
            }

            if ($id === $termino->term_id) {
                $nombres[] = $termino->name;
                continue;
            }

            $ancestro = get_term($id, 'product_cat');
            if ($ancestro instanceof \WP_Term) {
                $nombres[] = $ancestro->name;
            }
        }

        return $nombres;
    }
}
