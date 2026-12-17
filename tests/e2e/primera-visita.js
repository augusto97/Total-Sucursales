/**
 * Primera visita que se puede guardar en caché.
 *
 * Con "Todas las tiendas" y tienda por defecto, la primera página de un visitante nuevo enviaba las
 * cookies de la tienda por defecto (Set-Cookie) y LiteSpeed no la guardaba: cada visitante nuevo, los
 * buscadores y el recalentado de la caché la generaban en PHP. Ahora esa página se pinta igual pero sin
 * enviar cookies, y el servidor las pone enseguida por AJAX (ts_init_store), con las mismas propiedades.
 *
 * Comprueba:
 *   - sin cookies: ningún Set-Cookie de tienda, la misma página que antes y needs_init;
 *   - con posición, solo ts_tienda, en el carrito o en otro modo: como antes (Set-Cookie, sin needs_init);
 *   - en el navegador, con la página servida desde una "caché": las cookies llegan por AJAX, HttpOnly
 *     las de Multi Locations; GPS concedido → tienda más cercana; sin respuesta → tienda por defecto;
 *   - "Añadir al carrito" pulsado nada más cargar queda en la tienda correcta;
 *   - la caché se vacía al guardar los ajustes o editar una tienda.
 *
 *   node primera-visita.js     # con el servidor en 127.0.0.1:8080
 */
const fs = require('fs');
const { execSync } = require('child_process');
const { chromium } = require('/opt/node22/lib/node_modules/playwright');

const BASE = 'http://127.0.0.1:8080';
const WP = __dirname + '/wordpress';
const MU = WP + '/wp-content/mu-plugins/ts-test-primera-visita.php';
const wp = a => execSync(`php ${__dirname}/wp-cli.phar --allow-root --path=${WP} ${a} 2>/dev/null`).toString().trim();
const wpSoft = a => { try { return wp(a); } catch (e) { return ''; } };
const setting = (key, value) => wp(`eval '$s=(array)get_option("ts_settings"); $s["${key}"]="${value}"; update_option("ts_settings",$s);'`);
const LOC = JSON.parse(wp(`eval '$o=array(); foreach(get_terms(array("taxonomy"=>"locations","hide_empty"=>false)) as $t){$o[$t->name]=array($t->term_id, TS_Locations::mli_index_of($t->term_id));} echo json_encode($o);'`).split('\n').pop());
const ID = n => String(LOC[n][0]);
const NAME = id => Object.keys(LOC).find(k => String(LOC[k][0]) === String(id)) || String(id);

const MARACAIBO = { latitude: 10.6427, longitude: -71.6125 };
const HOME = BASE + '/';
const PROD = BASE + '/product/producto-d-valencia/';
const STORE_COOKIES = ['wcmlim_selected_location', 'wcmlim_selected_location_termid', 'wcmlim_nearby_location', 'ts_tienda', 'ts_tienda_src'];

const results = [];
const log = (name, ok, detail) => { results.push(ok); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? ' — ' + detail : '')); };

// Cabecera con [ts_tienda] en todas las páginas; con ?ts_no_defer=1, el comportamiento de antes (para
// comparar la página); y un contador de vaciados de caché.
const MU_SRC = `<?php
add_action( 'wp_body_open', function () {
	echo '<div class="ts-test-header">' . do_shortcode( '[ts_tienda]' ) . '</div>';
} );
add_filter( 'ts_defer_default_cookies', function ( $on ) {
	return isset( $_GET['ts_no_defer'] ) ? false : $on;
} );
add_action( 'ts_cache_purge_all', function ( $reason ) {
	update_option( 'ts_test_purges', (int) get_option( 'ts_test_purges', 0 ) + 1, false );
} );
`;

async function get(url, cookie) {
  const r = await fetch(url, { headers: cookie ? { Cookie: cookie } : {}, redirect: 'manual' });
  const body = await r.text();
  const setCookies = r.headers.getSetCookie().map(c => c.split('=')[0]);
  const params = JSON.parse((body.match(/var ts_params = (\{.*?\});\s*\n/) || [, '{}'])[1]);
  return { status: r.status, body, setCookies, params, header: (body.match(/ts-sp__name">([^<]*)/) || [])[1] };
}
// Lo que cambia en cada petición (nonces, fechas) no cuenta para comparar páginas.
const normalize = html => html
  .replace(/"(nonce|security|_wpnonce|ajax_nonce|[a-z_]*nonce[a-z_]*)":"[a-f0-9]+"/gi, '"$1":"N"')
  .replace(/(name="[^"]*nonce[^"]*" value=")[a-f0-9]+/gi, '$1N')
  .replace(/"needs_init":(true|false|"1"|"")/g, '"needs_init":X')
  .replace(/\?ts_no_defer=1/g, '')
  // Multi Locations pone un número aleatorio como versión de sus CSS y JS en cada petición.
  .replace(/(Multi-Locations-Inventory-Management\/[^'"?]+\?ver=)[0-9.]+/g, '$1V')
  // WooCommerce: id único del campo de cantidad.
  .replace(/quantity_[0-9a-f]{13}/g, 'quantity_ID')
  // WooCommerce: productos relacionados en orden aleatorio.
  .replace(/<section class="related products">[\s\S]*?<\/section>/g, '');

const CACHE = {};
async function visitor(browser, geo) {
  const ctx = await browser.newContext({
    geolocation: geo && geo !== 'silent' ? geo : undefined,
    permissions: geo && geo !== 'silent' ? ['geolocation'] : [],
  });
  await ctx.addInitScript(silent => {
    const n = function () {};
    window.google = { maps: { LatLng: n, Geocoder: function () { this.geocode = n; }, GeocoderStatus: { OK: 'OK' }, Map: n, Marker: n, LatLngBounds: function () { this.extend = n; }, Size: n, Point: n, places: { Autocomplete: n, AutocompleteService: n }, event: { addListener: n, trigger: n }, InfoWindow: n } };
    if (silent) { navigator.geolocation.getCurrentPosition = function () {}; }
  }, geo === 'silent');
  // Páginas de la "caché" (la copia del visitante nuevo); lo demás, del servidor.
  await ctx.route('**/*', route => {
    const req = route.request();
    const url = req.url().split('#')[0];
    if (req.resourceType() === 'document' && req.method() === 'GET' && CACHE[url] && !(req.headers().cookie || '').includes('wcmlim_selected_location_termid')) {
      return route.fulfill({ status: 200, contentType: 'text/html; charset=UTF-8', body: CACHE[url] });
    }
    return route.continue();
  });
  const p = await ctx.newPage();
  const ajax = [];
  const initHeaders = [];
  p.on('request', r => { const m = (r.postData() || '').match(/action=(ts_[a-z_]+|wcmlim_[a-z_]+)/); if (m) ajax.push(m[1]); });
  p.on('response', async r => { if (/action=ts_init_store/.test(r.request().postData() || '')) initHeaders.push(...(await r.headersArray()).filter(h => h.name.toLowerCase() === 'set-cookie').map(h => h.value)); });
  const cookies = async () => Object.fromEntries((await ctx.cookies()).map(c => [c.name, c]));
  return { ctx, p, ajax, initHeaders, cookies };
}

(async () => {
  const saved = {
    settings: wp('option get ts_settings --format=json'),
    view: wp('option get wcmlim_backend_display_stock_view'),
    clear: wpSoft('option get wcmlim_clear_cart'),
  };
  fs.mkdirSync(WP + '/wp-content/mu-plugins', { recursive: true });
  fs.writeFileSync(MU, MU_SRC);
  setting('visibility_mode', 'all');
  setting('detect_state', 'gps_default');
  setting('default_location', ID('Tienda Valencia'));
  setting('ip_fallback', 'no');
  setting('store_picker', 'yes');
  wp('option update wcmlim_backend_display_stock_view drawer_view');
  wp('option update wcmlim_clear_cart ""');
  const browser = await chromium.launch();
  try {
    // ---- 1. Visitante nuevo, sin cookies ----
    for (const [label, url] of [['portada', HOME], ['ficha', PROD]]) {
      const now = await get(url);
      const before = await get(url + '?ts_no_defer=1');
      const ours = now.setCookies.filter(c => STORE_COOKIES.includes(c) || /^ts_/.test(c));
      log(`${label} sin cookies: ningún Set-Cookie de tienda y needs_init`, ours.length === 0 && now.params.needs_init === '1', JSON.stringify({ setCookies: now.setCookies, needs_init: now.params.needs_init }));
      log(`${label} sin cookies: antes enviaba las 5 cookies de la tienda por defecto`, STORE_COOKIES.every(c => before.setCookies.includes(c)), JSON.stringify(before.setCookies));
      const same = normalize(now.body) === normalize(before.body);
      let diff = '';
      if (!same) { const a = normalize(now.body), b = normalize(before.body); let i = 0; while (a[i] === b[i]) i++; diff = JSON.stringify({ now: a.slice(i - 80, i + 80), before: b.slice(i - 80, i + 80) }); }
      log(`${label} sin cookies: la página es la misma que antes (tienda por defecto)`, same && now.header === 'Tienda Valencia' && now.params.selected_location_id === ID('Tienda Valencia'), diff || now.header);
      CACHE[url] = now.body;
    }

    // ---- 2. Los que no son "limpios": como antes ----
    {
      const r = await get(HOME, 'wcmlim_user_lat=10.6427; wcmlim_user_lng=-71.6125');
      log('con posición guardada (sin tienda): envía las cookies, con su tienda más cercana, y no se marca para la caché', r.setCookies.includes('wcmlim_selected_location_termid') && r.params.selected_location_id === ID('Tienda Delicias') && r.params.needs_init === '', JSON.stringify({ sel: NAME(r.params.selected_location_id), needs_init: r.params.needs_init }));
      const t = await get(HOME, `ts_tienda=${ID('Tienda Chacao')}`);
      log('solo con ts_tienda (cookies de Multi Locations caducadas): como antes, envía las cookies', t.setCookies.includes('wcmlim_selected_location_termid') && t.params.needs_init === '', JSON.stringify(t.setCookies));
      const c = await get(BASE + '/cart/');
      log('carrito sin cookies: como antes, envía las cookies', c.setCookies.includes('wcmlim_selected_location_termid'), JSON.stringify(c.setCookies));
      setting('visibility_mode', 'state');
      const s = await get(HOME);
      log('modo por estado: como antes (sin cambios)', s.params.needs_init === '', JSON.stringify({ setCookies: s.setCookies, needs_init: s.params.needs_init }));
      setting('visibility_mode', 'all');
    }

    // ---- 3. Navegador con la página de la caché: las cookies llegan por AJAX ----
    {
      const v = await visitor(browser, 'silent');
      await v.p.goto(HOME, { waitUntil: 'networkidle' });
      await v.p.waitForTimeout(1500);
      const c = await v.cookies();
      const flags = STORE_COOKIES.map(n => c[n] ? `${n}:${c[n].httpOnly ? 'HttpOnly' : 'JS'}` : `${n}:FALTA`);
      const fromInit = STORE_COOKIES.filter(n => v.initHeaders.some(h => h.startsWith(n + '=')));
      log('las 5 cookies llegan en la respuesta de ts_init_store', fromInit.length === 5, JSON.stringify(fromInit));
      log('cookies de Multi Locations HttpOnly; ts_tienda y ts_tienda_src legibles (como antes)', ['wcmlim_selected_location', 'wcmlim_selected_location_termid', 'wcmlim_nearby_location'].every(n => c[n] && c[n].httpOnly) && ['ts_tienda', 'ts_tienda_src'].every(n => c[n] && !c[n].httpOnly) && c.wcmlim_selected_location_termid.value === ID('Tienda Valencia'), flags.join(' '));
      await v.p.waitForTimeout(9500);
      const c2 = await v.cookies();
      log('sin respuesta del GPS: queda la tienda por defecto, como antes', c2.wcmlim_selected_location_termid && c2.wcmlim_selected_location_termid.value === ID('Tienda Valencia') && v.ajax.includes('ts_use_default'), JSON.stringify(v.ajax));
      await v.ctx.close();
    }
    {
      const v = await visitor(browser, MARACAIBO);
      await v.p.goto(HOME, { waitUntil: 'networkidle' });
      await v.p.waitForTimeout(4000); await v.p.waitForLoadState('networkidle');
      const c = await v.cookies();
      const header = await v.p.$eval('.ts-test-header .ts-sp__name', e => e.textContent.trim()).catch(() => '');
      log('GPS concedido: tienda más cercana (Delicias) y recarga, como antes', c.wcmlim_selected_location_termid && c.wcmlim_selected_location_termid.value === ID('Tienda Delicias') && header === 'Tienda Delicias', JSON.stringify({ tienda: NAME(c.wcmlim_selected_location_termid && c.wcmlim_selected_location_termid.value), header, ajax: v.ajax }));
      await v.ctx.close();
    }

    // ---- 4. "Añadir al carrito" nada más cargar la primera página ----
    {
      const v = await visitor(browser, 'silent');
      await v.p.goto(PROD, { waitUntil: 'domcontentloaded' });
      await v.p.waitForSelector('button.single_add_to_cart_button');
      await v.p.click('button.single_add_to_cart_button');
      const count = async () => Number(((await v.ctx.cookies()).find(x => x.name === 'woocommerce_items_in_cart') || {}).value || 0);
      for (let i = 0; i < 40 && !(await count()); i++) await v.p.waitForTimeout(250);
      await v.p.goto(BASE + '/cart/', { waitUntil: 'networkidle' });
      const rows = await v.p.$$eval('.woocommerce-cart-form__cart-item .product-name', els => els.map(e => e.textContent.replace(/\s+/g, ' ').trim()));
      log('añadir al carrito enseguida en la primera página: queda en la tienda por defecto', rows.length === 1 && /Tienda: Tienda Valencia/.test(rows[0]), JSON.stringify({ rows, ajax: v.ajax.slice(0, 6) }));
      await v.ctx.close();
    }

    // ---- 5. La caché se vacía cuando cambia lo que lleva la copia ----
    {
      wp('option update ts_test_purges 0');
      setting('radius_km', '11');
      const a = Number(wp('option get ts_test_purges'));
      wp(`eval 'wp_update_term(${ID('Tienda Chacao')}, "locations", array("description" => "prueba"));'`);
      const b = Number(wp('option get ts_test_purges'));
      wp(`eval 'wp_update_term(${ID('Tienda Chacao')}, "locations", array("description" => ""));'`);
      log('guardar los ajustes y editar una tienda vacían la caché', a === 1 && b === 2, JSON.stringify({ ajustes: a, tienda: b }));
    }
  } finally {
    await browser.close();
    wp(`option update ts_settings '${saved.settings}' --format=json`);
    wp(`option update wcmlim_backend_display_stock_view '${saved.view}'`);
    wp(`option update wcmlim_clear_cart '${saved.clear}'`);
    wpSoft('option delete ts_test_purges');
    try { fs.unlinkSync(MU); } catch (e) {}
  }
  const ok = results.filter(Boolean).length;
  console.log(`\n${ok}/${results.length} pruebas OK`);
  process.exit(ok === results.length ? 0 : 1);
})();
