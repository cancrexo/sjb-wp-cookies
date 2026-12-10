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
     * Lista de add_to_cart guardada en la sesión de WooCommerce.
     *
     * La usa el pie cuando la petición no es AJAX.
     */
    public const string CLAVE_SESION = 'sjb_wp_cookies_eventos';

    /**
     * Selector del fragmento AJAX.
     *
     * WooCommerce hace $(clave) con cada fragmento, así que tiene que ser un
     * selector CSS válido. Debe coincidir con CLAVE_FRAGMENTO en tienda.js.
     */
    public const string CLAVE_FRAGMENTO = 'div.sjb-wp-cookies-eventos';

    /**
     * Marca de que purchase ya se escribió, en los metadatos del pedido.
     *
     * Se guarda con save_meta_data(), así que vale con HPOS.
     */
    public const string META_COMPRA = '_sjb_wp_cookies_purchase';

    /**
     * add_to_cart de la petición AJAX en curso, a la espera de los fragmentos.
     *
     * @var list<array<string, mixed>>
     */
    private array $pendientes = [];

    /**
     * Acumula los listados, recoge los añadidos al carrito y escribe los eventos.
     *
     * El pie llega cuando ya se han pintado todos los listados de la página.
     * add_to_cart lo decide WooCommerce: en AJAX viaja en los fragmentos y, si no,
     * se guarda en la sesión y lo escribe el pie de esta página o de la siguiente.
     * remove_from_cart lo decide el navegador: en el carrito clásico los datos van
     * en el enlace de quitar; en el de bloques, el script compara el almacén.
     * view_cart y begin_checkout se escriben en el pie, con el carrito ya cargado
     * en el servidor. En begin_checkout esos datos pasan al script para
     * add_shipping_info y add_payment_info. En el carrito de bloques, el mapa
     * por clave de línea pasa al script para quitar y cambiar cantidades.
     * purchase se escribe al mostrarse el pedido recibido, una sola vez por pedido.
     */
    protected function inicializar(): void {
        add_action('woocommerce_after_shop_loop_item', [$this, 'acumularItemListado']);
        add_action('woocommerce_before_template_part', [$this, 'acumularDesdePlantilla'], 10, 4);
        add_action('wp_footer', [$this, 'emitirListado']);
        add_action('wp_footer', [$this, 'emitirProducto']);
        add_action('wp_enqueue_scripts', [$this, 'encolarScript']);
        add_action('woocommerce_add_to_cart', [$this, 'registrarAnadido'], 20, 6);
        add_filter('woocommerce_add_to_cart_fragments', [$this, 'anadirEventosAFragmentos']);
        add_action('wp_footer', [$this, 'emitirPendientes']);
        add_action('wp_footer', [$this, 'emitirCarrito']);
        add_filter('woocommerce_cart_item_remove_link', [$this, 'anadirDatosAlEnlaceQuitar'], 10, 2);
        add_action('woocommerce_thankyou', [$this, 'emitirCompra']);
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
     * Pasa un array al script de la tienda como variable global.
     *
     * Los indicadores HEX son los de imprimir(): un nombre con <, > o comillas
     * no puede cerrar el script. Si la codificación falla, no escribe nada.
     *
     * @param array<string, mixed> $datos
     */
    private function pasarAlScript(string $variable, array $datos): void {
        $json = wp_json_encode(
            $datos,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        if (!is_string($json)) {
            return;
        }

        wp_add_inline_script(
            Plugin::SLUG . '-tienda',
            'window.' . $variable . ' = ' . $json . ';',
            'before'
        );
    }

    /**
     * Un view_item_list por cada nombre de lista.
     *
     * Con productos, añade el mapa de enlaces al script ya encolado. Sin productos,
     * no escribe nada. El script se imprime en el pie, en la prioridad 20.
     */
    public function emitirListado(): void {
        if ($this->listados !== []) {
            $this->pasarAlScript('sjbTiendaEnlaces', $this->enlaces);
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
     * Carga tienda.js en todas las páginas públicas.
     *
     * Hace falta aunque no haya listados: el botón de añadir y el mini-carrito
     * pueden estar en cualquier página. El mapa de enlaces lo añade emitirListado().
     * El carrito de la caja lo añade emitirCarrito().
     */
    public function encolarScript(): void {
        wp_enqueue_script(
            Plugin::SLUG . '-tienda',
            plugins_url('assets/js/tienda.js', Plugin::ruta()),
            [],
            Plugin::VERSION,
            [
                'strategy' => 'defer',
                'in_footer' => true,
            ]
        );
    }

    /**
     * Guarda un add_to_cart cuando WooCommerce añade el producto de verdad.
     *
     * $claveCarrito es la del ítem en el carrito. $datosCarrito lo pasa el hook
     * y no se usa: el evento sale del producto y de la cantidad añadida.
     * Las peticiones REST (Store API y bloques) se ignoran.
     *
     * @param array<string, mixed> $variacion
     * @param array<string, mixed> $datosCarrito
     */
    public function registrarAnadido(string $claveCarrito, int $idProducto, int|float $cantidad, int $idVariacion, array $variacion, array $datosCarrito): void {
        if (defined('REST_REQUEST') && REST_REQUEST) {
            return;
        }

        $producto = wc_get_product($idVariacion > 0 ? $idVariacion : $idProducto);
        if (!$producto instanceof \WC_Product) {
            return;
        }

        $evento = $this->eventoCarrito($producto, $cantidad, $variacion);

        if (wp_doing_ajax()) {
            $this->pendientes[] = $evento;
            return;
        }

        // La cookie del invitado la pone WooCommerce en este mismo hook, en la
        // prioridad 10, antes de llegar aquí. save_data (shutdown, prioridad 20)
        // ya ve la sesión y guarda esta lista junto con el carrito.
        if (!WC()->session) {
            return;
        }

        $guardados = WC()->session->get(self::CLAVE_SESION, []);
        if (!is_array($guardados)) {
            $guardados = [];
        }
        $guardados[] = $evento;
        WC()->session->set(self::CLAVE_SESION, $guardados);
    }

    /**
     * Arma el evento de carrito: currency, value e items.
     *
     * El producto lo arma itemCarrito(). value es el precio que ve el cliente
     * multiplicado por la cantidad.
     *
     * @param array<string, mixed> $variacion
     * @return array<string, mixed>
     */
    private function eventoCarrito(\WC_Product $producto, int|float $cantidad, array $variacion): array {
        $datos = $this->itemCarrito($producto, $cantidad, $variacion);

        return [
            'currency' => get_woocommerce_currency(),
            'value' => round($datos['price'] * $cantidad, 2),
            'items' => [$datos],
        ];
    }

    /**
     * Un producto del carrito, con su cantidad y la variación si la hay.
     *
     * Lo comparten add_to_cart, remove_from_cart y el carrito completo.
     *
     * @param array<string, mixed> $variacion
     * @return array<string, mixed>
     */
    private function itemCarrito(\WC_Product $producto, int|float $cantidad, array $variacion): array {
        $extra = [
            'quantity' => $cantidad,
        ];
        if ($variacion !== []) {
            $extra['item_variant'] = implode(',', array_values($variacion));
        }

        return $this->datosProducto($producto, $extra);
    }

    /**
     * Evento del carrito completo.
     *
     * value es la suma, línea a línea, del precio que ve el cliente por la
     * cantidad, redondeada al final y sin envío ni impuestos. coupon solo
     * aparece si hay cupones aplicados. Sin carrito o sin productos válidos
     * devuelve un array vacío.
     *
     * Con $conClaves, items queda indexado por la clave de cada línea (la misma
     * de WC()->cart->get_cart()). Sin él, items es la lista de siempre, en el
     * mismo orden y con los mismos valores.
     *
     * @param bool $conClaves Indexar items por la clave de la línea del carrito.
     * @return array<string, mixed>
     */
    private function eventoDelCarrito(bool $conClaves = false): array {
        if (!function_exists('WC') || !WC()->cart) {
            return [];
        }

        $carrito = WC()->cart;
        $items = [];
        $total = 0;

        foreach ($carrito->get_cart() as $clave => $linea) {
            if (!is_array($linea)) {
                continue;
            }

            $producto = $linea['data'] ?? null;
            if (!$producto instanceof \WC_Product) {
                continue;
            }

            $cantidad = $linea['quantity'] ?? null;
            if (!is_int($cantidad) && !is_float($cantidad)) {
                continue;
            }

            $variacion = $linea['variation'] ?? [];
            if (!is_array($variacion)) {
                $variacion = [];
            }

            $item = $this->itemCarrito($producto, $cantidad, $variacion);
            if ($conClaves) {
                $items[$clave] = $item;
            } else {
                $items[] = $item;
            }
            $total += $item['price'] * $linea['quantity'];
        }

        if ($items === []) {
            return [];
        }

        $evento = [
            'currency' => get_woocommerce_currency(),
            'value' => round($total, 2),
        ];

        $cupones = $carrito->get_applied_coupons();
        if ($cupones !== []) {
            $evento['coupon'] = implode(',', $cupones);
        }

        $evento['items'] = $items;

        return $evento;
    }

    /**
     * Escribe view_cart en el carrito y begin_checkout en la caja.
     *
     * El carrito ya está cargado en el servidor, así que no depende del HTML
     * del tema. No escribe en pedido recibido, al pagar un pedido, ni si el
     * carrito no tiene productos. En begin_checkout, antes de imprimir, pasa
     * los mismos datos al script (window.sjbTiendaCarrito) para add_shipping_info
     * y add_payment_info. En el carrito de bloques pasa el mapa por clave de
     * línea (window.sjbTiendaCarritoBloques). El view_cart impreso sigue siendo
     * la lista sin claves.
     */
    public function emitirCarrito(): void {
        if (!function_exists('WC') || !WC()->cart) {
            return;
        }

        if (is_cart()) {
            $evento = 'view_cart';
        } elseif (is_checkout() && !is_wc_endpoint_url('order-received') && !is_wc_endpoint_url('order-pay')) {
            $evento = 'begin_checkout';
        } else {
            return;
        }

        $ecommerce = $this->eventoDelCarrito();
        if ($ecommerce === []) {
            return;
        }

        if ($evento === 'begin_checkout') {
            $this->pasarAlScript('sjbTiendaCarrito', $ecommerce);
        }

        // Solo la página del carrito cuando esa página usa el bloque. El evento
        // impreso sale de la llamada de arriba, sin claves.
        if ($evento === 'view_cart') {
            $esBloques = false;
            if (class_exists(\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils::class)) {
                $esBloques = \Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils::is_cart_block_default();
            } elseif (function_exists('has_block') && function_exists('wc_get_page_id')) {
                $idPagina = (int) wc_get_page_id('cart');
                $esBloques = $idPagina > 0 && has_block('woocommerce/cart', $idPagina);
            }

            if ($esBloques) {
                $mapa = $this->eventoDelCarrito(true);
                $items = $mapa['items'] ?? null;
                if (is_array($items) && $items !== []) {
                    $this->pasarAlScript('sjbTiendaCarritoBloques', [
                        'currency' => $mapa['currency'],
                        'items' => $items,
                    ]);
                }
            }
        }

        $this->imprimir($evento, $ecommerce);
    }

    /**
     * Escribe purchase al mostrarse la página de pedido recibido.
     *
     * Una sola vez por pedido: si ya hay marca, no escribe. Los pedidos
     * fallidos o cancelados tampoco. La marca se guarda después de imprimir.
     */
    public function emitirCompra(int|string $idPedido): void {
        $pedido = wc_get_order((int) $idPedido);
        if (!$pedido instanceof \WC_Order) {
            return;
        }

        $estado = $pedido->get_status();
        if ($estado === 'failed' || $estado === 'cancelled') {
            return;
        }

        if ($pedido->get_meta(self::META_COMPRA) !== '') {
            return;
        }

        $evento = $this->eventoDelPedido($pedido);
        if ($evento === []) {
            return;
        }

        $this->imprimir('purchase', $evento);

        $pedido->update_meta_data(self::META_COMPRA, (string) time());
        $pedido->save_meta_data();
    }

    /**
     * Arma el evento purchase de un pedido.
     *
     * value es el total (productos, envío e impuestos). shipping es el envío
     * más su IVA. coupon solo aparece si hay cupones. El precio de cada línea
     * es el vendido, con IVA si la tienda muestra los precios con IVA.
     * Sin líneas de producto devuelve un array vacío.
     *
     * @return array<string, mixed>
     */
    private function eventoDelPedido(\WC_Order $pedido): array {
        $conIva = get_option('woocommerce_tax_display_shop') === 'incl';
        $items = [];

        foreach ($pedido->get_items() as $linea) {
            if (!$linea instanceof \WC_Order_Item_Product) {
                continue;
            }

            $cantidad = $linea->get_quantity();
            $precio = round((float) $pedido->get_item_subtotal($linea, $conIva), 2);
            $producto = $linea->get_product();

            if ($producto instanceof \WC_Product) {
                $items[] = $this->datosProducto($producto, [
                    'price' => $precio,
                    'quantity' => $cantidad,
                ]);
                continue;
            }

            $items[] = [
                'item_id' => $linea->get_product_id(),
                'item_name' => $linea->get_name(),
                'price' => $precio,
                'quantity' => $cantidad,
            ];
        }

        if ($items === []) {
            return [];
        }

        $evento = [
            'currency' => $pedido->get_currency(),
            'transaction_id' => $pedido->get_order_number(),
            'value' => round((float) $pedido->get_total(), 2),
            'tax' => round((float) $pedido->get_total_tax(), 2),
            'shipping' => round((float) $pedido->get_shipping_total() + (float) $pedido->get_shipping_tax(), 2),
        ];

        $cupones = $pedido->get_coupon_codes();
        if ($cupones !== []) {
            $evento['coupon'] = implode(',', $cupones);
        }

        $evento['items'] = $items;

        return $evento;
    }

    /**
     * Añade al enlace de quitar el JSON del remove_from_cart.
     *
     * El carrito clásico y el mini-carrito quitan por AJAX o por redirección,
     * sin página donde el servidor pueda escribir el evento. El navegador lo
     * lee del atributo data-sjb-item al hacer clic.
     */
    public function anadirDatosAlEnlaceQuitar(string $enlace, string $claveCarrito): string {
        $carrito = function_exists('WC') ? WC()->cart : null;
        if (!$carrito) {
            return $enlace;
        }

        $linea = $carrito->get_cart_item($claveCarrito);
        if (!is_array($linea) || $linea === [] || !isset($linea['data']) || !$linea['data'] instanceof \WC_Product) {
            return $enlace;
        }

        $cantidad = $linea['quantity'] ?? null;
        if (is_string($cantidad) && is_numeric($cantidad)) {
            $cantidad = str_contains($cantidad, '.') ? (float) $cantidad : (int) $cantidad;
        }
        if (!is_int($cantidad) && !is_float($cantidad)) {
            return $enlace;
        }

        $variacion = $linea['variation'] ?? [];
        if (!is_array($variacion)) {
            $variacion = [];
        }

        $json = wp_json_encode($this->eventoCarrito($linea['data'], $cantidad, $variacion));
        if (!is_string($json)) {
            return $enlace;
        }

        $posicion = strpos($enlace, 'href="');
        if ($posicion === false) {
            return $enlace;
        }

        $atributo = 'data-sjb-item="' . esc_attr($json) . '" ';

        return substr_replace($enlace, $atributo, $posicion, 0);
    }

    /**
     * Mete los add_to_cart de esta petición AJAX en los fragmentos de WooCommerce.
     *
     * La clave es un selector: si no hay ningún nodo, jQuery no pinta nada.
     * tienda.js lee el JSON en el evento added_to_cart.
     *
     * @param array<string, mixed> $fragmentos
     * @return array<string, mixed>
     */
    public function anadirEventosAFragmentos(array $fragmentos): array {
        if ($this->pendientes === []) {
            return $fragmentos;
        }

        $json = wp_json_encode($this->pendientes);
        if (!is_string($json)) {
            return $fragmentos;
        }

        $this->pendientes = [];
        $fragmentos[self::CLAVE_FRAGMENTO] = $json;

        return $fragmentos;
    }

    /**
     * Escribe los add_to_cart guardados en la sesión y los borra.
     *
     * Solo corre en el pie, así que no actúa en las peticiones AJAX.
     */
    public function emitirPendientes(): void {
        if (!WC()->session) {
            return;
        }

        $lista = WC()->session->get(self::CLAVE_SESION);
        if (!is_array($lista) || $lista === []) {
            return;
        }

        foreach ($lista as $elemento) {
            if (!is_array($elemento)) {
                continue;
            }
            $this->imprimir('add_to_cart', $elemento);
        }

        WC()->session->set(self::CLAVE_SESION, null);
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
        $idCategorias = $producto->get_id();
        $nombre = $producto->get_title();

        // instanceof en cada if, sin variable intermedia: así el editor sabe que es una variación.
        if ($producto instanceof \WC_Product_Variation) {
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

        if ($producto instanceof \WC_Product_Variation) {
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
