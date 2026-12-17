<?php
/**
 * Estado y posición del cliente (cookies + sesión de WooCommerce).
 *
 * Cookies propias:  ts_estado (código), ts_estado_src (gps|manual|account)
 *                   ts_tienda (tienda elegida, legible desde JS), ts_tienda_src (manual|auto),
 *                   ts_det (ya se hizo la detección automática; legible desde JS)
 * Cookies de MLI reutilizadas: wcmlim_user_lat, wcmlim_user_lng, wcmlim_selected_location, wcmlim_selected_location_termid
 * Sesión WC: ts_coords => array(lat, lng, source)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TS_Customer {

	const COOKIE_STATE  = 'ts_estado';
	const COOKIE_SOURCE = 'ts_estado_src';
	/** Copia legible desde JS de la tienda elegida: las páginas en caché no saben cuál es. */
	const COOKIE_STORE  = 'ts_tienda';
	/** manual (la eligió el cliente) | auto (por defecto, GPS, IP). */
	const COOKIE_STORE_SOURCE = 'ts_tienda_src';
	/** La detección automática ya se hizo (o el cliente ya eligió): no se repite en cada página. */
	const COOKIE_DETECTED = 'ts_det';
	const SESSION_COORDS = 'ts_coords';

	public static function init() {
		// Usuarios con dirección guardada: fijar estado si no hay cookie.
		add_action( 'wp', array( __CLASS__, 'maybe_state_from_account' ), 5 );
		// Después del estado: la sucursal por defecto sólo vale si el filtro por estado la deja ver.
		add_action( 'wp', array( __CLASS__, 'maybe_default_location' ), 6 );
		add_action( 'wp_login', array( __CLASS__, 'on_login' ), 10, 2 );
		// Multi Locations cambia la tienda desde la ficha (su desplegable o su lista) por AJAX.
		foreach ( array( 'wp_ajax_wcmlim_set_location_on_change', 'wp_ajax_nopriv_wcmlim_set_location_on_change' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'on_mli_location_change' ), 0 );
		}
		add_action( 'init', array( __CLASS__, 'mark_detected_if_chosen' ), 20 );
		// Visitante sin tienda que llega por AJAX (la primera página se pintó sin enviar cookies): la
		// tienda se le asigna antes de que respondan Multi Locations o el plugin. admin_init corre antes
		// de las acciones wp_ajax_*, con la taxonomía de tiendas ya registrada.
		add_action( 'admin_init', array( __CLASS__, 'ensure_store_for_ajax' ), 1 );
	}

	/** @var bool La página actual se pintó con la tienda por defecto sin enviar sus cookies. */
	private static $deferred = false;

	/** @var bool Esta petición AJAX le asignó tienda a un visitante que no tenía. */
	private static $assigned_by_ajax = false;

	/**
	 * Cookies que, si existen (aunque valgan "-1" o estén vacías), significan que el visitante ya no es
	 * "limpio": su página puede depender de ellas.
	 */
	const CLEAN_VISIT_COOKIES = array(
		'wcmlim_selected_location', 'wcmlim_selected_location_termid', 'wcmlim_nearby_location',
		'wcmlim_user_lat', 'wcmlim_user_lng',
		'ts_tienda', 'ts_tienda_src', 'ts_det', 'ts_estado', 'ts_estado_src', 'ts_geo',
		'woocommerce_items_in_cart',
	);

	/** Prefijos de cookie con el mismo efecto. */
	const CLEAN_VISIT_PREFIXES = array( 'ts_ip', 'wp_woocommerce_session_' );

	/**
	 * ¿Primera visita "limpia" cuya página puede guardar la caché? Entonces se pinta con la tienda por
	 * defecto, igual que siempre, pero sin enviar las cookies de tienda: LiteSpeed no guarda una
	 * respuesta que pone su propia cookie de variación, así que la primera página de cada visitante
	 * nuevo (y la de los buscadores y el recalentado de la caché) nunca salía de la caché. Las cookies
	 * las pone el servidor enseguida, con las mismas propiedades, en ts_init_store (o en la primera
	 * petición AJAX de la página).
	 *
	 * Sólo con "Todas las tiendas", GET/HEAD, sin sesión iniciada, fuera del carrito, el pago y la
	 * cuenta, sin ninguna cookie de tienda, ubicación, carrito o sesión de WooCommerce y sin
	 * coordenadas: así la página es la misma para todos los visitantes nuevos.
	 */
	public static function can_defer_default_cookies() {
		/**
		 * Apaga la primera visita sin cookies (y vuelve al comportamiento de 0.11.0).
		 *
		 * @param bool $on Activa.
		 */
		if ( ! apply_filters( 'ts_defer_default_cookies', true ) || 'all' !== TS_Settings::visibility_mode() ) {
			return false;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) || is_user_logged_in() ) {
			return false;
		}
		if ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
			return false;
		}
		foreach ( self::CLEAN_VISIT_COOKIES as $name ) {
			if ( isset( $_COOKIE[ $name ] ) ) {
				return false;
			}
		}
		foreach ( array_keys( $_COOKIE ) as $name ) {
			foreach ( self::CLEAN_VISIT_PREFIXES as $prefix ) {
				if ( 0 === strpos( (string) $name, $prefix ) ) {
					return false;
				}
			}
		}
		return null === self::get_coords();
	}

	/**
	 * ¿Esta página se pintó sin enviar las cookies de tienda? (El JavaScript pide entonces ts_init_store.)
	 */
	public static function deferred_init() {
		return self::$deferred;
	}

	/**
	 * Petición AJAX de un visitante sin tienda (en "Todas las tiendas", con tienda por defecto): se le
	 * asigna como lo haría la página (resync_mli_selection), con Set-Cookie normal. Así "Añadir al
	 * carrito" o el cambio de tienda de Multi Locations pulsados antes de que termine ts_init_store ya
	 * llevan tienda, y las peticiones que hace Multi Locations al cargar la página ven la misma tienda
	 * que vería con las cookies puestas.
	 */
	public static function ensure_store_for_ajax() {
		if ( ! wp_doing_ajax() || is_user_logged_in() || 'all' !== TS_Settings::visibility_mode() ) {
			return;
		}
		if ( self::selected_mli_location_id() || ! TS_Settings::default_location_id() ) {
			return;
		}
		self::resync_mli_selection( 'auto' );
		self::$assigned_by_ajax = (bool) self::selected_mli_location_id();
	}

	/**
	 * ¿Esta petición AJAX le asignó la tienda? (Si ya la tenía, no.)
	 */
	public static function assigned_by_ajax() {
		return self::$assigned_by_ajax;
	}

	/**
	 * Antes de que Multi Locations guarde la tienda elegida en la ficha: la copia legible y, si la
	 * eligió el cliente (ts-frontend.js lo marca con ts_user), su origen "manual". Al cargar la ficha
	 * Multi Locations vuelve a "elegir" él mismo la tienda guardada: eso no cuenta como elección.
	 */
	public static function on_mli_location_change() {
		// phpcs:disable WordPress.Security.NonceVerification -- Multi Locations no usa nonce aquí.
		$key  = isset( $_POST['loc_key'] ) ? sanitize_text_field( wp_unslash( $_POST['loc_key'] ) ) : '';
		$user = ! empty( $_POST['ts_user'] );
		// phpcs:enable
		if ( '' === $key || ! taxonomy_exists( 'locations' ) ) {
			return;
		}
		// Igual que Multi Locations: la posición en su lista de tiendas.
		$terms = get_terms( array( 'taxonomy' => 'locations', 'hide_empty' => false, 'parent' => 0 ) );
		if ( is_wp_error( $terms ) ) {
			return;
		}
		foreach ( array_values( $terms ) as $i => $t ) {
			if ( (string) $i === (string) $key ) {
				self::mirror_store( $t->term_id, $user ? 'manual' : null );
				return;
			}
		}
	}

	/**
	 * Visitantes de antes de la cookie ts_det que ya tienen estado o tienda: se marca en su primera
	 * petición AJAX (la ficha hace varias), para que el JavaScript no repita la detección.
	 */
	public static function mark_detected_if_chosen() {
		if ( ! wp_doing_ajax() || null !== ts_get_cookie( self::COOKIE_DETECTED ) ) {
			return;
		}
		if ( self::has_choice() || self::selected_mli_location_id() ) {
			self::mark_detected();
		}
		if ( self::has_choice() ) {
			// La de antes se guardaba sólo para el servidor: se vuelve a guardar legible.
			ts_set_cookie( self::COOKIE_STATE, (string) ts_get_cookie( self::COOKIE_STATE ), null, true );
		}
	}

	/* ---------------------------------------------------------------------
	 * Estado
	 * ------------------------------------------------------------------ */

	/**
	 * Código de estado del cliente o '' si se desconoce.
	 */
	public static function get_state() {
		$cookie = ts_get_cookie( self::COOKIE_STATE );
		if ( null !== $cookie && '__ALL__' !== strtoupper( $cookie ) ) {
			return ts_normalize_state( $cookie );
		}
		return '';
	}

	/**
	 * ¿El cliente ya eligió (o se detectó) algo, incluido "todos los estados"?
	 */
	public static function has_choice() {
		return null !== ts_get_cookie( self::COOKIE_STATE );
	}

	public static function get_state_source() {
		return (string) ts_get_cookie( self::COOKIE_SOURCE );
	}

	/**
	 * Fija el estado del cliente y resincroniza las cookies de MLI.
	 *
	 * @param string $state  Código ('ZU') o '' para "todos".
	 * @param string $source gps|manual|account|ip
	 * @return bool true si cambió.
	 */
	public static function set_state( $state, $source = 'manual' ) {
		$state   = ts_normalize_state( $state );
		$current = self::get_state();

		// Legibles desde JS: con la página en caché, es la forma de saber si ya eligió estado.
		ts_set_cookie( self::COOKIE_STATE, $state, null, true );
		ts_set_cookie( self::COOKIE_SOURCE, $source, null, true );

		$changed = ( $current !== $state );
		if ( 'manual' === $source ) {
			self::mark_detected();
		}
		if ( $changed ) {
			TS_Location_Filter::flush_request_cache();
			self::resync_mli_selection( 'manual' === $source ? 'manual' : 'auto' );
			do_action( 'ts_customer_state_changed', $state, $current, $source );
		}
		return $changed;
	}

	public static function clear_state() {
		ts_delete_cookie( self::COOKIE_STATE );
		ts_delete_cookie( self::COOKIE_SOURCE );
		TS_Location_Filter::flush_request_cache();
	}

	/**
	 * Para usuarios logueados sin cookie: usar el estado de envío de su cuenta.
	 */
	public static function maybe_state_from_account() {
		if ( is_admin() || wp_doing_ajax() || ! is_user_logged_in() ) {
			return;
		}
		if ( '' !== self::get_state() ) {
			return;
		}
		$state = self::state_from_account( get_current_user_id() );
		if ( '' !== $state ) {
			self::set_state( $state, 'account' );
		}
	}

	public static function on_login( $user_login, $user ) {
		if ( '' !== self::get_state() ) {
			return;
		}
		$state = self::state_from_account( $user->ID );
		if ( '' !== $state ) {
			self::set_state( $state, 'account' );
		}
	}

	private static function state_from_account( $user_id ) {
		$country = get_user_meta( $user_id, 'shipping_country', true );
		$state   = get_user_meta( $user_id, 'shipping_state', true );
		if ( ! $state ) {
			$country = get_user_meta( $user_id, 'billing_country', true );
			$state   = get_user_meta( $user_id, 'billing_state', true );
		}
		if ( 'VE' !== $country || ! $state ) {
			return '';
		}
		return ts_normalize_state( $state );
	}

	/* ---------------------------------------------------------------------
	 * Coordenadas
	 * ------------------------------------------------------------------ */

	/**
	 * Coordenadas del cliente. Prioridad: GPS (cookies de MLI) > geocodificación en sesión.
	 *
	 * @return array{lat:float,lng:float,source:string}|null
	 */
	public static function get_coords() {
		$lat = ts_get_cookie( 'wcmlim_user_lat' );
		$lng = ts_get_cookie( 'wcmlim_user_lng' );
		if ( ts_valid_coords( $lat, $lng ) ) {
			return array( 'lat' => (float) $lat, 'lng' => (float) $lng, 'source' => 'gps' );
		}
		if ( function_exists( 'WC' ) && WC()->session ) {
			$s = WC()->session->get( self::SESSION_COORDS );
			if ( is_array( $s ) && ts_valid_coords( $s['lat'] ?? null, $s['lng'] ?? null ) ) {
				return array( 'lat' => (float) $s['lat'], 'lng' => (float) $s['lng'], 'source' => $s['source'] ?? 'geocode' );
			}
		}
		return null;
	}

	/**
	 * Guarda coordenadas GPS (cookies compatibles con MLI).
	 */
	public static function set_gps_coords( $lat, $lng ) {
		if ( ! ts_valid_coords( $lat, $lng ) ) {
			return false;
		}
		ts_set_cookie( 'wcmlim_user_lat', (float) $lat );
		ts_set_cookie( 'wcmlim_user_lng', (float) $lng );
		self::set_session_coords( $lat, $lng, 'gps' );
		return true;
	}

	public static function set_session_coords( $lat, $lng, $source ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		if ( ! ts_valid_coords( $lat, $lng ) ) {
			WC()->session->set( self::SESSION_COORDS, null );
			return;
		}
		WC()->session->set( self::SESSION_COORDS, array(
			'lat'    => (float) $lat,
			'lng'    => (float) $lng,
			'source' => $source,
		) );
	}

	/**
	 * Resuelve el estado a partir de coordenadas: el de la sucursal más cercana.
	 * Devuelve array{state, location_id, distance} o null si no hay sucursales con coordenadas.
	 */
	public static function resolve_state_from_coords( $lat, $lng ) {
		$nearest = TS_Locations::nearest( $lat, $lng );
		if ( ! $nearest ) {
			return null;
		}
		$loc   = TS_Locations::get( $nearest['id'] );
		$max   = (float) TS_Settings::get( 'state_detect_max_km', 100 );
		$state = $loc['state'];
		// Si la sucursal más cercana está muy lejos, no podemos inferir el estado del cliente.
		if ( $max > 0 && $nearest['distance'] > $max ) {
			$state = '';
		}
		return array(
			'state'       => $state,
			'location_id' => $nearest['id'],
			'distance'    => $nearest['distance'],
			'too_far'     => '' === $state,
		);
	}

	/* ---------------------------------------------------------------------
	 * Sincronización con MLI
	 * ------------------------------------------------------------------ */

	/**
	 * Tras cambiar el estado, la lista visible de sucursales cambia y con ella los índices
	 * posicionales que MLI guarda en `wcmlim_selected_location`. Recalculamos la selección:
	 * - si la sucursal seleccionada sigue visible, actualizamos su índice;
	 * - si no, seleccionamos la más cercana (si hay coordenadas) o la primera visible;
	 * - si no queda ninguna, borramos la selección.
	 */
	public static function resync_mli_selection( $source = null ) {
		if ( ! taxonomy_exists( 'locations' ) ) {
			return;
		}
		$visible = TS_Locations::mli_term_list();
		if ( empty( $visible ) ) {
			self::clear_mli_selection();
			return;
		}
		$visible_ids = array_map( function ( $t ) { return (int) $t->term_id; }, $visible );

		$current = (int) ts_get_cookie( 'wcmlim_selected_location_termid' );
		$target  = null;

		if ( $current && in_array( $current, $visible_ids, true ) ) {
			$target = $current;
		} else {
			$coords = self::get_coords();
			if ( $coords ) {
				$nearest = TS_Locations::nearest( $coords['lat'], $coords['lng'], $visible_ids );
				if ( $nearest ) {
					$target = $nearest['id'];
				}
			}
			if ( ! $target ) {
				$target = self::default_location_if_visible( $visible_ids );
			}
			if ( ! $target ) {
				$target = $visible_ids[0];
			}
		}

		self::select_mli_location( $target, $target === $current ? null : $source );
	}

	/**
	 * La sucursal por defecto de los ajustes, si está visible para este cliente.
	 *
	 * Se respeta el filtro por estado: una sucursal de otro estado no puede colarse por aquí.
	 *
	 * @param int[] $visible_ids Sucursales visibles ahora mismo.
	 * @return int term_id, o 0.
	 */
	private static function default_location_if_visible( array $visible_ids ) {
		$default = TS_Settings::default_location_id();
		return ( $default && in_array( $default, $visible_ids, true ) ) ? $default : 0;
	}

	/**
	 * Asigna sucursal a quien navega sin ninguna activa, cuando hay una por defecto configurada.
	 *
	 * resync_mli_selection() sólo entra cuando el cliente elige estado (incluido "ver todas"). Quien
	 * no contesta nada al selector se queda sin sucursal activa, y por tanto sin catálogo de sucursal.
	 *
	 * El reparto lo decide resync_mli_selection(), que ya aplica el orden bueno (la más cercana si
	 * conocemos la posición, luego la configurada, luego la primera visible); aquí sólo se decide
	 * cuándo hace falta llamarla. Sin sucursal por defecto configurada no se toca nada: el ajuste es
	 * voluntario y sin él un visitante que aún no ha contestado sigue sin sucursal asignada.
	 */
	public static function maybe_default_location() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		$current = self::selected_mli_location_id();
		if ( $current ) {
			$index = TS_Locations::mli_index_of( $current );
			if ( null !== $index ) {
				// Ya hay una sucursal válida: no se pisa. Pero Multi Locations marca la tienda en la
				// cabecera y en la ficha por su posición en la lista (wcmlim_selected_location), y esa
				// posición queda vieja cuando cambia la lista de tiendas visibles o cuando alguno de
				// sus flujos la borra: la tienda sigue elegida pero sale "Seleccionar". Se rehace.
				if ( (string) $index !== (string) ts_get_cookie( 'wcmlim_selected_location' ) ) {
					self::select_mli_location( $current );
				} elseif ( (string) $current !== (string) ts_get_cookie( self::COOKIE_STORE ) ) {
					self::mirror_store( $current );
				}
				return;
			}
		}
		if ( ! TS_Settings::default_location_id() ) {
			return;
		}
		$defer = self::can_defer_default_cookies();
		if ( $defer ) {
			ts_defer_cookie_headers( true );
		}
		self::resync_mli_selection( 'auto' );
		if ( $defer ) {
			ts_defer_cookie_headers( false );
			self::$deferred = true;
		}
	}

	/**
	 * Selecciona una sucursal en MLI (índice + term_id), imitando wcmlim-change-cookie-change-location.php.
	 *
	 * @param int         $term_id Tienda.
	 * @param string|null $source  manual|auto; null = no cambia el origen guardado.
	 */
	public static function select_mli_location( $term_id, $source = null ) {
		$index = TS_Locations::mli_index_of( $term_id );
		if ( null === $index ) {
			self::clear_mli_selection();
			return false;
		}
		$days = (int) get_option( 'wcmlim_set_location_cookie_time' );
		$ttl  = ( $days > 0 ? $days : 1 ) * DAY_IN_SECONDS;

		ts_set_cookie( 'wcmlim_selected_location', $index, $ttl );
		ts_set_cookie( 'wcmlim_selected_location_termid', (int) $term_id, $ttl );
		if ( 'on' !== get_option( 'wcmlim_enable_autodetect_location_by_maxmind' ) ) {
			ts_set_cookie( 'wcmlim_nearby_location', $index, $ttl );
		}
		self::mirror_store( $term_id, $source );
		return true;
	}

	/**
	 * Copia legible de la tienda (y su origen). Con la página en caché, el JavaScript la usa para
	 * saber la tienda real del cliente.
	 */
	public static function mirror_store( $term_id, $source = null ) {
		ts_set_cookie( self::COOKIE_STORE, (int) $term_id, YEAR_IN_SECONDS, true );
		if ( $source ) {
			ts_set_cookie( self::COOKIE_STORE_SOURCE, 'manual' === $source ? 'manual' : 'auto', YEAR_IN_SECONDS, true );
		}
		if ( 'manual' === $source ) {
			self::mark_detected();
		}
	}

	/**
	 * ¿La tienda actual la eligió el cliente? Entonces la detección automática (GPS, IP, tienda por
	 * defecto) no la cambia. Quien ya tenía tienda de antes de existir esta marca cuenta como elegida.
	 */
	public static function store_is_manual() {
		$src = (string) ts_get_cookie( self::COOKIE_STORE_SOURCE );
		if ( '' !== $src ) {
			return 'manual' === $src;
		}
		return (bool) self::selected_mli_location_id();
	}

	/**
	 * La detección automática ya se hizo (o el cliente ya eligió): el JavaScript no la repite.
	 */
	public static function mark_detected() {
		ts_set_cookie( self::COOKIE_DETECTED, '1', YEAR_IN_SECONDS, true );
	}

	public static function clear_mli_selection() {
		ts_delete_cookie( 'wcmlim_selected_location' );
		ts_delete_cookie( 'wcmlim_selected_location_termid' );
		ts_delete_cookie( self::COOKIE_STORE );
	}

	public static function selected_mli_location_id() {
		return (int) ts_get_cookie( 'wcmlim_selected_location_termid' );
	}
}
