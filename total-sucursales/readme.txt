=== Total Sucursales ===
Contributors: augusto97
Tags: woocommerce, sucursales, venezuela, pickup, multi locations, advanced shipping
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.12.0
License: GPLv2 or later

Filtra las sucursales de Multi Locations por el estado del cliente y decide retiro en tienda por el municipio del cliente o por radio, con su propio método de envío (no necesita Advanced Shipping) o mediante condiciones para Advanced Shipping.

== Dependencias ==

* WooCommerce
* MULTILOCA - WooCommerce Multi Locations Inventory Management (taxonomía `locations`)
* Advanced Shipping for WooCommerce (Jeroen Sormani) – opcional: el plugin trae su propio método de envío; sólo hace falta para reglas más elaboradas
* States and Municipalities of Venezuela for WooCommerce – recomendado, para estados y municipios en el checkout

== Configuración rápida ==

1. En cada sucursal de MLI (Productos > Locations) completa **State** y **Location Lat / Lng**.
2. WooCommerce > Ajustes > Total Sucursales: criterio de retiro (municipio o radio), municipios que pueden retirar en cada tienda, radio (10 km), detección del estado, geocodificador.
3. Coloca `[ts_selector_estado]` en el header (opcional) y el switcher de MLI `[wcmlim_locations_switch]`.
4. En MLI activa "Restrict to One Location" (una sucursal por carrito) o "Split order Packages by location" (varias sucursales, un paquete por sucursal).
5. Envío, una de las dos (no ambas en la misma zona):
   * Sin Advanced Shipping: WooCommerce > Ajustes > Envío > tu zona > Añadir método > "Total Sucursales: retiro o envío nacional". Pon el nombre y costo del retiro y del envío.
   * Con Advanced Shipping: crea dos reglas, "Retiro en tienda" (condición *Sucursal elegible para retiro* = Sí, costo 0) y "Envío nacional" (*Sucursal elegible para retiro* = No + las condiciones de tarifa que necesites).

== Temas y checkout por bloques ==

Compatible con temas de bloques y con el carrito/checkout por bloques: el catálogo por sede cubre el bloque
Product Collection y la Store API; en el checkout por bloques se añaden el botón "Usar mi ubicación", las
distancias por sucursal y un select de municipio por estado (la ciudad libre de Venezuela se oculta).

== Shortcodes ==

* `[ts_selector_estado label="Estado"]` – select de estados con sucursales + botón GPS.
* `[ts_tienda]` – botón "Tu tienda: …" con ventana para elegir la tienda.

== Changelog ==

= 0.12.0 =
* Rendimiento: con "Todas las tiendas" y tienda por defecto, la primera página de un visitante nuevo (y la de los buscadores y del recalentado de la caché) se puede guardar en caché. Se pinta igual que antes, con la tienda por defecto, pero sin enviar las cookies de tienda; el servidor las pone enseguida, con las mismas propiedades (HttpOnly las de Multi Locations), en una petición AJAX (ts_init_store). Antes, LiteSpeed no guardaba esa página porque llevaba su propia cookie de variación. Se apaga con el filtro ts_defer_default_cookies.
* Una petición AJAX de un visitante que todavía no tiene tienda (por ejemplo "Añadir al carrito" pulsado nada más cargar) recibe la tienda por defecto antes de que responda Multi Locations.
* La caché de página se vacía al guardar los ajustes de Total Sucursales o de Multi Locations y al crear, editar o borrar una tienda (acción ts_cache_purge_all para otras cachés).
* Pruebas: el entorno activa los plugins de uno en uno (uno de ellos cortaba la activación conjunta sin avisar).

= 0.11.0 =
* Corregido (con LiteSpeed Cache u otra caché de página): la caché servía a todos la página generada para un visitante nuevo. La detección automática (GPS y, si falla, la tienda por defecto) se repetía en cada página y volvía a poner la tienda del GPS o la de por defecto encima de la que eligió el cliente, recargando la página (y cerrando el selector) mientras elegía. Ahora la detección se hace una sola vez por visitante, nunca cambia una tienda que el cliente eligió a mano y no recarga ni cambia nada mientras el cliente está eligiendo.
* Corregido: con la caché, la cabecera decía siempre la tienda por defecto. Ahora se corrige con la tienda real del cliente, y LiteSpeed Cache guarda una copia de cada página por tienda (el plugin añade sus cookies al ajuste "Vary Cookies" de LiteSpeed y vacía su caché una vez).
* Corregido: con la página en caché más de 12-24 h, guardar la tienda o "Añadir al carrito" de Multi Locations fallaban (nonce caducado). Ahora las peticiones del propio sitio se aceptan y el nonce de Multi Locations se renueva solo.
* Corregido: con "retrasar JavaScript" de LiteSpeed, el primer toque en el selector de tienda se perdía. Ahora se abre al cargar.
* Diagnóstico: estado de la integración con LiteSpeed Cache.

= 0.10.5 =
* Corregido: desde 0.10.3, cada ficha de producto hacía una petición extra al servidor (admin-ajax) y mostraba "Tienda guardada" aunque el cliente no hubiera cambiado de tienda (al cargar, Multi Locations "elige" él mismo la tienda guardada). Ahora la cabecera sólo se actualiza cuando el cliente elige una tienda, y sin peticiones extra.

= 0.10.4 =
* Corregido: elegir tienda en el panel lateral "Disponibilidad por tienda" (o la ventana) de Multi Locations cambiaba la tienda sin recargar, y la ficha seguía con el stock y el aviso de la tienda anterior, sin dejar comprar. Ahora funciona como el selector de la cabecera ([ts_tienda]): si el carrito tiene productos de otra tienda pregunta si se pasan a la nueva, guarda la tienda y recarga la ficha con "Tienda guardada".

= 0.10.3 =
* Corregido: al elegir otra tienda en la ficha del producto (panel lateral "Disponibilidad por tienda", desplegable o lista de Multi Locations), la cabecera seguía mostrando la tienda anterior hasta recargar. Ahora el selector de la cabecera ([ts_tienda] y el de Multi Locations) cambia en el momento y sale el aviso "Tienda guardada".

= 0.10.2 =
* Corregido: un producto sin stock en la tienda del cliente (pero sí en otras) mostraba el stock total y un "Añadir al carrito" normal que parecía añadir pero no hacía nada. Ahora la ficha dice "Sin stock en {tienda}", junto al botón sale un aviso con las tiendas que sí lo tienen y un botón "Elegir otra tienda" (abre el selector de Multi Locations), y "Añadir al carrito" no hace nada hasta elegir una tienda con stock (resalta el aviso). Textos editables en el bloque Multi Locations.
* Corregido: eligiendo en la ficha otra tienda con stock, Multi Locations validaba contra la tienda de la cabecera y rechazaba el alta. Ahora valida la tienda elegida.
* Corregido: si un "Añadir al carrito" de Multi Locations llega en una tienda sin stock (listados, vistas rápidas…) o falla sin decir por qué, lleva a la ficha con un aviso en lugar de no hacer nada.
* Corregido: el selector de tiendas de Multi Locations ([wcmlim_locations_switch]) mostraba "1" como etiqueta si su texto nunca se había guardado en los ajustes; ahora dice "Tienda:".

= 0.10.1 =
* Cambiado: el envío nacional sin costo ya no se anuncia como "Gratis" (el costo se acuerda aparte, por ejemplo por WhatsApp). En el checkout por bloques (opción y resumen), el checkout clásico, la página de gracias, el pedido y los correos muestra "A convenir", texto editable en el bloque Checkout ("Envío nacional sin costo"). El retiro en tienda sigue diciendo "Gratis".

= 0.10.0 =
* Añadido: "Tiendas que ve el cliente: Todas las tiendas (sin filtrar)". El cliente ve y puede elegir cualquier tienda (salvo las ocultas en Multi Locations) y nunca se le pregunta el estado. Con "Detección del estado" en GPS se le elige la tienda más cercana; con "Preguntar" o "No detectar", la tienda por defecto.
* Añadido: "Detección del estado: GPS y, si falla, seleccionar la tienda por defecto". Si el cliente da su ubicación se le elige la tienda más cercana (y su estado); si la niega, falla, no contesta en unos segundos o está lejos de todas las tiendas, se le asigna la tienda por defecto, sin ventana de estado y sin consultar la IP, y no se le vuelve a pedir la ubicación. En el modo por ciudad, esta opción tampoco consulta la IP.
* "Estado de la integración" avisa si estas combinaciones necesitan una sucursal por defecto y no hay ninguna. Las opciones y modos que ya existían no cambian.

= 0.9.9 =
* Corregido: en el móvil, el botón "Tu tienda" de la cabecera se salía de la pantalla con nombres de tienda largos (por ejemplo "PARQUE VALENCIA"). Ahora se encoge dentro de la fila de la cabecera y el nombre se corta con "…" si no cabe.

= 0.9.8 =
* Añadido: selector de tienda de la cabecera con ventana, shortcode [ts_tienda]. Un botón "Tu tienda: …" abre una ventana con el estado, las tiendas (con ciudad y dirección), "Usar mi ubicación" y "Guardar"; al guardar sale el aviso "Tienda guardada". Si el carrito es de otra tienda lo avisa en la ventana, lista lo que no hay en la nueva y, al confirmar, pasa el carrito a esa tienda. Con "Selector de tienda de la cabecera con el diseño de Total Sucursales" activado, el [wcmlim_locations_switch] de la cabecera muestra este botón sin tocar la plantilla. Textos editables en el bloque "Selector de tienda de la cabecera".

= 0.9.7 =
* Corregido (de 0.9.6): el selector de tiendas en un bloque "Shortcode" de la cabecera salía con <p> y espacios de más. El bloque Shortcode pasa su contenido por el formateo automático de párrafos de WordPress (wpautop), que llenaba de párrafos el HTML de Multi Locations. Ahora, si el bloque sólo contiene shortcodes de Multi Locations, se muestra tal cual.

= 0.9.6 =
* Corregido: con un tema de bloques, el selector de tiendas de Multi Locations ([wcmlim_locations_switch] en la cabecera) salía antes del <!DOCTYPE html>, arriba de la página, sin estilos y antes que el sitio, y el navegador pasaba a modo de compatibilidad. Sus shortcodes imprimían el HTML en lugar de devolverlo; ahora lo devuelven y el selector sale en su sitio (parte de "Corregir fallos conocidos de Multi Locations").
* Corregido: Multi Locations reemplazaba el botón "Añadir al carrito" de los listados sin cantidad (por ejemplo el carrusel swiper de GreenShift) por un botón de texto suyo, con lo que se perdía el icono y los estilos del bloque y su aria-label mal cerrado descuadraba la tarjeta. Ahora se conserva el botón original y sólo se le añade la tienda elegida; al pulsarlo se añade una vez, con esa tienda (parte de "Corregir fallos conocidos de Multi Locations").

= 0.9.5 =
* Corregido: con la vista de lista de Multi Locations (botones de radio) y "Restrict to One Location", al pulsar una tienda en la ficha no quedaba elegida: Multi Locations borraba la tienda guardada y dejaba la primera de la lista, y la cabecera mostraba "Seleccionar". Al pasar a otra tienda con productos en el carrito, ahora queda la nueva (parte de "Corregir fallos conocidos de Multi Locations").
* Corregido: la cabecera y la ficha marcan la tienda por su posición en la lista de tiendas; cuando esa posición quedaba vieja (al cambiar las tiendas visibles), la tienda seguía elegida pero salía "Seleccionar" y no se mostraba la tienda por defecto. Ahora se corrige al cargar cada página.

= 0.9.4 =
* Corregido: con el precio por tienda de Multi Locations activado, el precio de cada producto en el carrito (y en el mini carrito) salía con todos los decimales guardados (por ejemplo 156.3912) y sin símbolo de moneda, ignorando los decimales de WooCommerce. Ahora sale con el formato de WooCommerce (parte de "Corregir fallos conocidos de Multi Locations").

= 0.9.3 =
* Añadido: "Selector de tiendas sólo en la ficha del producto" (activado por defecto). La "Disponibilidad por tienda" de Multi Locations ya no sale en listados de productos, vistas rápidas ni productos relacionados; al añadir al carrito desde ahí se usa la tienda elegida en la cabecera.
* Corregido: en un listado con cantidad ("- 1 +") en cada producto, el "Añadir al carrito" de Multi Locations añadía la cantidad del primer producto de la página en lugar de la del producto pulsado.

= 0.9.2 =
* Corregido: error fatal "Call to a member function get_price_html() on false" (wcmlim-display-location.php) al editar o abrir una página con una vista rápida de producto (por ejemplo el bloque Product Quick View de GreenShift). Multi Locations dibuja su selector de tiendas con el producto de la entrada actual, que ahí es la página; ahora se dibuja con el producto que se muestra (parte de "Corregir fallos conocidos de Multi Locations").
* Traducido: Multi Locations escribía a mano "N In Stock." / "Out of Stock." en el stock de la ficha; ahora "N disponibles" / "Agotado".
* Corregido: el "Añadir al carrito" de Multi Locations no avisaba cuando la tienda no tenía stock suficiente: el botón parecía no hacer nada y el aviso ("We don't have enough stock to fulfill your request") se acumulaba con cada clic y salía repetido en la siguiente página (por ejemplo al cambiar de tienda). Si la cantidad superaba el stock de la tienda, no avisaba nada. Ahora se lleva al cliente a la ficha con el aviso una sola vez, y se quitan los avisos repetidos (parte de "Corregir fallos conocidos de Multi Locations").
* Traducidos más textos de Multi Locations: "No hay stock suficiente en esta tienda para la cantidad que pides." (editable en el bloque Multi Locations), el aviso de stock insuficiente al pagar, "Precio calculado (con impuestos)", "Región", los buscadores del mapa de tiendas y el aviso de navegador sin geolocalización.

= 0.9.1 =
* Corregido: en el modo por estado, a un cliente ubicado por IP en una ciudad sin tiendas a menos de la "Distancia máxima para inferir el estado" (100 km) se le seguía mostrando la ventana de estado. Ahora se usa el estado que da IPinfo si en él hay tiendas y, si no (o si está fuera de Venezuela), el de la sucursal por defecto, que queda elegida. Sólo sin sucursal por defecto se le pregunta.

= 0.9.0 =
* Añadido: "Ubicación aproximada por IP (IPinfo)" y "Token de IPinfo" (WooCommerce > Ajustes > Total Sucursales). Si el cliente no comparte su ubicación (la niega, falla o no contesta el aviso en 8 segundos), se le ubica por su IP: en el modo por ciudad ve las tiendas de la ciudad de su IP; en el modo por estado (con "Detección del estado" en GPS) se le asigna el estado sin preguntarle. La ubicación del navegador siempre tiene prioridad.
* Seguridad: la consulta a IPinfo la hace el servidor, así que el token no llega al navegador (Multi Locations lo publica en la página). Con la opción activada, el script de IPinfo de Multi Locations no se carga.
* La posición por IP se guarda aparte de la del GPS y nunca cuenta para el retiro en tienda. Cada IP se consulta una vez cada 7 días y hay un tope de 200 consultas nuevas por hora (filtro ts_ipinfo_hourly_limit) contra IP falsificadas.
* Añadido: fila "Ubicación por IP" en el panel de diagnóstico y estado de IPinfo en "Estado de la integración", que también avisa si sigue activa la detección por IPinfo de Multi Locations.

= 0.8.4 =
* Corregido: un producto con stock sólo en tiendas que el cliente no ve (de otra ciudad o estado) mostraba "N disponibles" y un botón "Añadir al carrito" que no hacía nada. Ahora, para ese cliente, se muestra como no disponible: sin botón de compra y con el aviso "No disponible en <sus tiendas>" (texto editable). Tampoco se puede añadir por otras vías.

= 0.8.3 =
* Corregido: en Productos del admin, la columna "Stock at Locations" de Multi Locations (que se carga por AJAX) sólo mostraba las tiendas del estado o la ciudad con que el administrador navegaba la tienda. El filtro de tiendas visibles ya no se aplica a las peticiones AJAX del admin.
* Corregido: Multi Locations guarda esa lista de tiendas una hora y no la renueva al crear o editar tiendas. Ahora se vacía al guardar una tienda y al actualizar el plugin, así que la columna queda bien enseguida.

= 0.8.2 =
* Cambiado: si el checkout no mostró las opciones de envío ("Ocultar las opciones de envío"), la página de gracias, el pedido en "Mi cuenta" y los correos tampoco muestran la línea de envío ni "Dónde retirar tu pedido". En el admin el pedido sigue mostrando el envío.
* Corregido: en el checkout por bloques, un cliente sin GPS que podía retirar por su municipio veía "Retiro en tienda", pero al pagar el pedido pasaba a "Envío nacional" (y se cobraba). Al confirmar, WooCommerce vuelve a copiar la dirección con la ciudad vacía; ahora se repone el municipio también en ese paso.

= 0.8.1 =
* Añadido: texto editable para el título del método de pago en la página de gracias (clásica y por bloques), el pedido en "Mi cuenta" y los correos, por ejemplo "Solicitud" en lugar de "Pago" / "Método de pago". Vacío, se deja el de WooCommerce.

= 0.8.0 =
* Añadido: "Tiendas que ve el cliente: por ciudad". Se pide la ubicación al cliente: si la da y hay tiendas a menos del "Radio de la ciudad" (20 km por defecto), el selector de tiendas (cabecera, popup y ficha de producto) ofrece sólo esas, con la más cercana elegida; si no hay tiendas en su ciudad, o no da la ubicación, ofrece sólo la tienda por defecto. En este modo no se muestra la ventana de estado y el shortcode [ts_selector_estado] es un botón "Usar mi ubicación". El modo por estado sigue siendo el de por defecto.
* Añadido: el panel de diagnóstico y "Estado de la integración" explican qué tiendas ve el cliente en el modo por ciudad.

= 0.7.0 =
* Añadido: "Ocultar las opciones de envío" y "Tiendas autorizadas para envíos" (WooCommerce > Ajustes > Total Sucursales > Opciones de envío en el checkout). En los pedidos de tiendas no autorizadas el cliente no ve las opciones de envío ni la línea de envío del resumen (carrito y checkout, clásico y por bloques); por debajo el pedido sigue recibiendo "Retiro en tienda" (elegido solo, sin el envío nacional) o "Envío nacional". En las autorizadas se ve todo como siempre.
* Cambiado: cuando al cliente le aparece la opción de retiro (por ejemplo, al elegir su municipio), queda elegida por defecto.

= 0.6.4 =
* Añadido: "Estado de la integración" avisa cuando Multi Locations tiene activado "Assign Shipping Methods to each location" y el método «Total Sucursales» no está marcado en alguna tienda. En ese caso Multi Locations lo quita y el pedido se queda sin opciones de envío ("Cart item … could not be delivered in shipping zone").
* Corregido: si otro plugin o el tema volvía a mostrar el campo "Ciudad" de Venezuela en el checkout por bloques, el cliente veía "Ciudad" y "Municipio" a la vez y el envío no se calculaba hasta escribir la ciudad. Ahora la ciudad se rellena con el municipio elegido y se oculta.

= 0.6.3 =
* Corregido: el aviso "Sucursales sin grupo de ubicaciones" (ajustes y panel de diagnóstico) salía aunque la función de grupos de Multi Locations estuviera apagada. El grupo sólo hace falta con "Enable location group" activado, que es cuando aparece el campo "Location Group" en la ficha de la tienda.

= 0.6.2 =
* Añadido: en la ficha de la tienda de Multi Locations, el campo de texto "City" pasa a ser un desplegable "Municipio" con los municipios del estado elegido (de States and Municipalities of Venezuela), colocado detrás del estado. Al elegirlo se rellena la ciudad y la tienda queda con su municipio exacto para el retiro por municipio. Sigue la opción de escribir otra ciudad, y fuera de Venezuela el campo no cambia.

= 0.6.1 =
* Añadido: la página de confirmación, el pedido en "Mi cuenta" y los correos muestran "Dónde retirar tu pedido" con la tienda y su dirección. Cuando todo el pedido se retira, la dirección de envío deja de mostrarse.
* Añadido: en el carrito, a quien todavía no eligió municipio se le avisa de que lo haga al finalizar la compra y de qué municipios retiran en cada tienda; antes sólo veía "Envío nacional" con su costo. En el checkout el aviso pide el municipio (o la ubicación) y deja de decir "distancia no disponible" mientras falte.
* Corregido: el pedido marcaba como retiro las tiendas donde el cliente podía retirar aunque hubiera elegido el envío (con "Envío también donde se puede retirar"). Ahora manda lo que eligió, también con las reglas de Advanced Shipping.
* Añadido: "Estado de la integración" lista las tiendas visibles que no tienen municipios de retiro.

= 0.6.0 =
* Añadido: retiro por municipio. Las zonas de WooCommerce sólo llegan al estado; ahora cada tienda tiene su lista de municipios desde los que se puede retirar (por defecto, el de su ciudad; se añaden los del área metropolitana). Un cliente que elige su municipio en el checkout ve "Retiro en tienda" sin compartir el GPS; si su municipio no tiene tienda, "Envío nacional".
* Añadido: ajuste "Criterio para ofrecer retiro": municipio o radio (por defecto), sólo por municipio o sólo por radio (el comportamiento anterior).
* Añadido: ajuste "Tiendas con retiro por pedido": una sola tienda (la más cercana si se conoce la posición, si no la elegida en el selector) o todas las que cumplan el criterio. Sólo cambia algo en pedidos con productos de varias tiendas.
* Añadido: el checkout, el pedido en el admin y el panel de diagnóstico dicen por qué se ofrece el retiro ("en tu municipio" o la distancia). El pedido guarda el municipio del cliente, el criterio y todas las tiendas de retiro.
* Corregido: en el checkout clásico las tarifas no se recalculaban al elegir el municipio hasta que el cliente llenaba todos los campos obligatorios de la dirección. Ahora se recalculan al momento.
* Cambiado: el botón "Usar mi ubicación" ya no aparece cuando no puede cambiar nada (criterio sólo por municipio, o el cliente ya puede retirar por su municipio). La condición de Advanced Shipping se llama "Sucursal elegible para retiro".

= 0.5.0 =
* Añadido: método de envío propio, "Total Sucursales: retiro o envío nacional". Se añade a una zona como cualquier método de WooCommerce y ofrece "Retiro en tienda" en la tienda más cercana al cliente dentro del radio y "Envío nacional" en las demás, con nombres y costos configurables y la opción de ofrecer también el envío donde se puede retirar. Con él ya no hace falta Advanced Shipping: basta con Multi Locations y States and Municipalities of Venezuela.
* Cambiado: Advanced Shipping pasa a ser opcional. Ya no se avisa de que falta; en su lugar se avisa si no hay nada que decida el envío (ni el método propio en una zona ni Advanced Shipping activo). El estado de la integración muestra cuál de los dos se está usando.

= 0.4.0 =
* Añadido: todos los textos que ve el cliente se pueden cambiar en los ajustes (ventana de estado, selector de la cabecera, checkout y los textos fijos de Multi Locations). Están en español por defecto y hablan de "tienda"; un campo vacío vuelve al texto por defecto.
* Añadido: Multi Locations en español. Su lista de stock, sus diálogos, el carrito (también el de bloques), la página del pedido y los correos pasan a español y dicen "Tienda" donde decían "Location". No se modifica Multi Locations; los textos que tienen ajuste propio en su panel se respetan si ya se cambiaron allí.
* Añadido: la ciudad y la dirección de cada tienda aparecen bajo su nombre en la lista de stock de la ficha de producto, en todas las vistas de esa lista.
* Cambiado: los textos por defecto dicen "tienda" en lugar de "sucursal". Los textos del selector que se guardaron sin cambiar con la redacción anterior se actualizan solos; los personalizados se conservan.

= 0.3.0 =
* Añadido: ajuste "Sucursal por defecto". Se aplica a quien no elige ninguna: los que responden "ver todas las sucursales" y los que navegan sin contestar al selector, que hasta ahora se quedaban sin sucursal activa o con la primera de la lista. No pisa la elección del cliente, ni la sucursal más cercana cuando se conoce su posición, ni el filtro por estado: si la sucursal configurada no está visible para ese cliente, se usa la primera que sí lo esté. Sin configurar, el comportamiento es el de siempre.
* Añadido: el panel de diagnóstico muestra la sucursal por defecto y avisa si el filtro por estado la deja fuera para el visitante actual.

= 0.2.8 =
* Corregido: el panel de diagnóstico ocupaba media pantalla porque imprimía entera la traza de cada error fatal. Ahora se ve sólo el error y su fichero, con la traza plegada, y el panel se puede plegar del todo desde su cabecera (queda recordado).
* Mejorado: el registro de errores fatales se vacía solo al actualizar el plugin. Los que hubiera son de un código que ya no se ejecuta, así que sólo confundían; si el error sigue ahí, vuelve a registrarse en cuanto ocurra.

= 0.2.7 =
* Mejorado: el registro de errores fatales del panel de diagnóstico anota con qué versión del plugin se registró cada uno. Los que vienen de una versión anterior a la instalada se marcan como tales, porque suelen estar ya corregidos y hasta ahora parecían actuales.

= 0.2.6 =
* Corregido: el selector de sucursal dejaba la página recargándose en bucle y sacaba el diálogo "¿Cambiar de tienda?" con la misma sucursal a los dos lados. Multi Locations consulta su carrito en cada evento del selector, incluidos los que dispara su propio JavaScript al cargar la página, y no comprueba si la sucursal pedida es la que ya estaba activa: si no hay cambio contesta vacío y su JavaScript recarga la página, y si el selector está en "Select" da por hecho que todo el carrito es de otra sucursal. Ahora se descartan esas dos consultas, que no tienen nada que migrar. Un cambio de sucursal de verdad sigue avisando igual.

= 0.2.5 =
* Corregido: el parche de las peticiones de stock de Multi Locations devolvía la respuesta sin envolver en "data". Como ya no había error 500, su propio JavaScript llegaba a procesarla por primera vez y fallaba con "Cannot read properties of undefined (reading 'backorder')" en cada cambio de sucursal. Ahora la respuesta usa el mismo formato que el plugin y no cambia nada en la página.

= 0.2.4 =
* Añadido: parches de compatibilidad para dos fallos de Multi Locations que provocan errores 500 en admin-ajax.php. El primero es su función distance_between_coordinates(), que su controlador llama como función global aunque el plugin sólo la declara dentro de un trait y de una clase, así que falla siempre; ahora se suple con la misma fórmula. El segundo descarta las peticiones de stock con un producto inexistente antes de que falle. Se pueden desactivar en los ajustes.
* Corregido: el registro de errores fatales sólo muestra los de las últimas 24 horas, indica cuánto hace que ocurrieron y se puede vaciar desde el propio panel. Antes se acumulaban y parecían actuales después de corregirlos.
* Corregido: el aviso de sucursales sin grupo ya no se presenta como un error. Sólo afecta si el selector de la cabecera es el que Multi Locations rellena por AJAX.
* Corregido: el texto sobre distance_between_coordinates() decía que la función existe con el modo backend activado. No es así: está dentro de un trait, por lo que nunca existe como función global.

= 0.2.3 =
* Añadido: aviso cuando la detección de ubicación de Multi Locations está activa. Duplica la de este plugin y provoca errores 500 en admin-ajax.php, porque su función wcmlim_closest_location llama a distance_between_coordinates(), que sólo existe con el modo backend activado.
* Corregido: el aviso de sucursales sin grupo ahora se muestra siempre, no sólo con los grupos activos. El desplegable que Multi Locations rellena por AJAX omite las sucursales sin grupo en cualquier caso.
* Añadido: columna "Grupo" en el diagnóstico, para ver de un vistazo qué sucursales no tienen grupo asignado.
* Corregido: los avisos de grupos y de autodetección ya no desactivan el filtro por estado. Sólo lo desactivan los ajustes que fuerzan una sucursal única.

= 0.2.2 =
* Añadido: detección de sucursales sin grupo de ubicaciones. Con los grupos activos, el desplegable de Multi Locations omite cualquier sucursal que no pertenezca a un grupo, así que el selector puede quedar vacío aunque la sucursal esté visible. Ahora se avisa en los ajustes y en el panel de diagnóstico.
* Añadido: el modo diagnóstico captura los errores fatales de PHP y los muestra en el panel, para identificar los errores 500 de admin-ajax.php sin entrar al servidor.
* Corregido: el panel mostraba como "valor crudo" de la opción de Multi Locations el valor ya filtrado por este plugin, lo que daba a entender que había sucursales ocultas cuando no las había.
* Mejorado: las comprobaciones de ajustes de Multi Locations se calculan una sola vez por petición.

= 0.2.1 =
* Añadido: modo diagnóstico en la tienda. Con el ajuste activado, cualquier página abierta con ?ts_debug=1 muestra al pie el estado del visitante: estado detectado, cookies, exclusiones aplicadas y la situación de cada sucursal. Los administradores lo ven siempre.
* Corregido: si Multi Locations fuerza una única sucursal (ajuste para visitantes no registrados, o sucursal fija por usuario), el filtro por estado se desactiva en lugar de dejar el selector vacío.
* Añadido: aviso en los ajustes cuando esos modos de Multi Locations están activos, o cuando los grupos de ubicaciones pueden vaciar la lista.

= 0.2.0 =
* Corregido: si el filtro por estado dejaba la tienda sin sucursales visibles (por ejemplo cuando la única sede del estado estaba oculta en "Hide Locations From Frontend" de Multi Locations), el selector quedaba vacío. Ahora el filtro nunca oculta todas las sucursales.
* Corregido: las sucursales ocultas en Multi Locations ya no cuentan como "sucursales del estado", así que no arrastran a las demás.
* Añadido: el estado de una sucursal se reconoce por código ("ZU"), por nombre ("Zulia", "Anzoategui") y en formato "VE:ZU". El autocompletado de direcciones de Multi Locations guarda el nombre largo.
* Añadido: panel "Diagnóstico de sucursales" en los ajustes, con el estado guardado, cómo se interpreta, coordenadas y si la sede está oculta.
* Corregido: el filtro por estado ya no se aplica en WP-CLI ni en cron, para que importadores y tareas programadas vean todas las sucursales.

= 0.1.0 =
* Versión inicial.

== Hooks ==

* `ts_excluded_location_ids( $ids, $state, $manual )` – ajustar qué sucursales se ocultan.
* `ts_pickup_eligible_package_key( $key, $packages, $coords, $radius )` – cambiar qué paquete recibe pickup.
* `ts_geocode_result( $result, $address, $provider )` – sobrescribir geocodificación.
* `ts_location_filter_applies( $bool )` – desactivar el filtro por estado en contextos concretos.
* `ts_customer_state_changed( $new, $old, $source )` – acción al cambiar el estado del cliente.
