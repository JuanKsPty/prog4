# Decisiones tomadas durante la construcción

La especificación (`docs/especificacion.md`) es la fuente de verdad. Aquí se anota todo lo que no estaba definido y se decidió por cuenta propia, eligiendo lo más simple. Ninguna decisión de la especificación se cambió.

## Fase 0: base

1. **Ubicación del proyecto.** La carpeta `bajareque/` de la especificación es `evaluaciones/proyecto/` dentro del repositorio del curso, igual que la evaluación 2. Para entregar se comprime esa carpeta tal cual.
2. **Nombre del documento.** El archivo de requerimientos se renombró a `docs/especificacion.md` para que coincida con el nombre que usan las instrucciones del proyecto. El contenido no cambió.
3. **`sql/cafeteria.sql` y `sql/catalogo.sql`** se copiaron tal cual de los bloques SQL de la especificación (se extrajeron con un script para no transcribir a mano).
4. **Conexión a la base.** `vistas/php/db.php` es el único archivo con datos de conexión. Usa los valores de XAMPP (`localhost`, `root` sin clave, base `cafeteria`) y, si existen, las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`, que es como se configura en el servidor.
5. **Ruta base automática.** `vistas/php/config.php` calcula la URL base comparando la carpeta del proyecto con `DOCUMENT_ROOT`, así la app funciona igual en `http://localhost/bajareque/` (XAMPP), con `php -S` y en un dominio propio, sin editar nada.
6. **Zona horaria.** PHP usa `America/Panama` y cada conexión ejecuta `SET time_zone = '-05:00'`, para que `CURRENT_TIMESTAMP` de MySQL y las fechas de PHP coincidan (RNF-10).
7. **Archivo extra `vistas/php/pedidos.php`.** La lógica para armar y registrar pedidos la usan Nueva venta, la app del cliente y el seed. En vez de repetirla se puso en un archivo compartido dentro de `vistas/php/`, que está protegido con `Require all denied`. La lógica de inventario, estados, canje y puntos sigue en los procedimientos almacenados.
8. **Usuarios de prueba** (los crea `sql/seed.php`, con `password_hash`):

   | Usuario | Contraseña | Rol |
   | --- | --- | --- |
   | admin | adminX1473 | Dueño |
   | encargado | encargadoX1473 | Encargado |
   | cajero | cajeroX1473 | Cajero |
   | barista | baristaX1473 | Barista |
   | cliente | clienteX1473 | Cliente |

   El seed se puede correr varias veces: si el usuario existe no lo repite.
9. **Ventas de ejemplo (`php sql/seed.php --demo`).** Opcional. Genera unos 120 pedidos repartidos en los últimos 30 días (caja y app, mostrador y carro, algunos cancelados) usando las mismas funciones y procedimientos que la app, para que el Panel tenga datos. Antes registra una entrada de inventario igual al stock inicial, para que el stock alcance. Crea además la clienta `maria / mariaX1473`, dueña de los pedidos de app más viejos, para que `cliente` tenga pocos puntos. Solo corre si la base no tiene pedidos.
10. **Protección CSRF.** Además de exigir POST, cada formulario lleva un token de sesión que se verifica en el servidor. No lo pide la guía, pero cuesta una línea por formulario.

## Fase 1: requisitos de la guía

11. **Cerrar sesión es un formulario POST.** El botón Salir de la barra envía un POST a `vistas/php/salir.php`; un GET no cierra la sesión (responde 405), igual que el resto de acciones que cambian datos.
12. **Cambio de idioma.** Los botones ES / EN de la barra envían un POST a `vistas/php/idioma_post.php`, que guarda el idioma en la sesión y, si hay usuario, en `usuario.idioma`; luego vuelve a la misma página. En login y registro el idioma solo se guarda en la sesión, y al registrarse la cuenta nace con ese idioma. El Perfil también permite cambiarlo.
13. **Datos del registro.** Teléfono opcional (la columna admite NULL). El usuario lleva de 3 a 30 letras, números, punto, guion o guion bajo. Se valida en el servidor que usuario y correo no existan, el formato del correo y la contraseña de 8 o más caracteres.
14. **Cambiar contraseña pide la contraseña actual**, para que nadie la cambie con una sesión abierta ajena.
15. **Página sin permiso.** Si un rol abre una sección que no le toca, el servidor lo devuelve a su pantalla de inicio con el mensaje "No tienes permiso…" (en `vistas/api/` responde 403 en JSON). Sin sesión, va al login.
16. **El usuario se relee en cada página.** Si el Dueño desactiva, elimina o cambia el rol de alguien, el cambio aplica en su siguiente clic, sin esperar a que cierre sesión.
17. **Usuarios.** El Dueño puede asignar los roles Cajero, Barista, Encargado o Cliente; el rol Dueño queda solo para `admin`. La cuenta `admin` y la propia no muestran botones de cambiar rol, desactivar ni eliminar, y el servidor también lo rechaza (eliminar lo valida `sp_eliminar_usuario`). Se agregó un buscador por usuario, nombre o correo, y la lista muestra los puntos de cada cliente.

## Fase 2: operación

18. **Nueva venta.** Las líneas del carrito viven en la página (JavaScript) y se envían como JSON en un solo POST; el servidor vuelve a validar producto, opciones, grupos obligatorios y precios, y calcula precio y costo del momento. Los grupos obligatorios ya vienen con la opción más barata marcada (Pequeño, Entera) para registrar 2 bebidas en menos de 30 s, y los productos sin opciones (repostería) se agregan con un toque. Tocar una línea la abre para editarla.
19. **Aviso de insumo insuficiente (RF-12).** Si algún insumo no alcanza, la venta no se guarda todavía: la página vuelve con el carrito intacto, el aviso "Quedan X de Y; este pedido usa Z" y un botón "Continuar de todas formas". Solo aplica en caja; en la app el pedido se registra siempre y el faltante sale en las alertas de Inventario.
20. **Número de pedido.** El número que se le dice al cliente es el `id_pedido`. Tras cobrar, Nueva venta muestra "Pedido registrado #N" con nombre, total y estado.
21. **Cola.** En Recibido y En preparación, la tarjeta solo muestra las líneas que requieren preparación; si el pedido lleva repostería, dice "+ N de repostería (se entrega en caja)". Los pedidos de 10 minutos o más marcan la espera en rojo. Los botones son formularios POST a `vistas/pedidos/cambiar_estado_post.php`; las tarjetas se arman con los datos de `vistas/api/tablero.php` cada 10 s (ver la decisión 55).
22. **Permisos por transición.** Empezar y Listo: Barista y Dueño. Entregar: Cajero, Barista y Dueño. Cancelar (solo en Recibido): Cajero y Dueño cualquier pedido, Cliente solo los suyos. `sp_cambiar_estado_pedido` valida además que la transición sea válida desde el estado actual.
23. **Pedidos.** "Listos para entregar" pone primero los de carro. El historial abre por defecto en el día de hoy, admite filtros de fecha, estado y origen, y muestra hasta 300 pedidos. El Cajero ve solo los pedidos que él cobró ("Mis ventas"); el Dueño ve todos y puede filtrar por cajero, incluido "usuario eliminado". El Barista ve solo los listos.
24. **Datos del carro.** Se guardan en `pedido.datos_carro` como "PLACA · Color" (placa en mayúsculas), que también se lee bien en phpMyAdmin.
25. **Unidades.** En pantalla, la unidad `unidad` se muestra como "unidades" / "units".

## Fase 3: catálogo e inventario

26. **"Solo cantidades vendidas" para el Encargado.** La tabla de permisos le da al Encargado reportes de cantidades, pero el mapa de navegación deja el Panel solo al Dueño. Se resolvió con una columna "Vendidas (30 días)" en Productos, visible para Encargado y Dueño, sin montos.
27. **Costos solo para el Dueño.** El Encargado no ve costos en ninguna pantalla. El Dueño ve, además, el costo base de cada producto (suma de la receta), el costo por insumo en la receta, el valor del inventario y edita el costo unitario de cada insumo desde Inventario. Un insumo nuevo creado por el Encargado nace con costo 0 hasta que el Dueño lo fije.
28. **Foto del producto.** El formulario guarda solo el nombre del archivo (`latte.webp`) que vive en `assets/img/productos/`; no hay subida de archivos. Si el archivo no existe se dibuja un SVG con el nombre del producto.
29. **Borrar vs. desactivar.** Productos y opciones que ya se vendieron no se pueden borrar (la FK lo impide) y el mensaje sugiere desactivarlos. Una categoría solo se borra si no tiene productos. Borrar un grupo borra sus opciones, salvo que alguna ya se haya vendido. Los insumos no se borran (tienen historial de movimientos); no lo pide ningún RF.
30. **Canjeable e incluida en canje** solo se editan en Recompensas (Dueño), no en Productos ni en Opciones, donde se muestran como información. La repostería nunca es canjeable: el servidor lo ignora aunque llegue marcado.
31. **Movimientos de inventario.** Entrada y merma piden la cantidad que entra o se pierde (mayor que 0). El Ajuste pide el conteo físico y guarda como movimiento la diferencia con el stock del sistema. La merma mayor al stock se rechaza. Un insumo nuevo empieza en 0 y se carga con una Entrada. Cada movimiento y la actualización de `stock_actual` van en una transacción con bloqueo de la fila (`FOR UPDATE`). No hay procedimiento almacenado para esto en la especificación, así que se hace en PHP.
32. **Alerta de stock bajo:** `stock_actual < stock_minimo`. El Barista ve Inventario sin formularios ni costos, y el servidor rechaza cualquier cambio que intente.
33. **Receta.** Agregar un insumo que ya está en la receta actualiza su cantidad. La pantalla recuerda que el vaso y la leche los ponen las opciones de Tamaño y Leche.

## Fase 4: app del cliente

34. **Carrito en la sesión.** El carrito del cliente vive en `$_SESSION['carrito']` (no hay tabla de carritos en el modelo). Cada vez que se agrega una línea se valida el carrito completo con la misma función que usa la caja (`preparar_lineas`), y al abrir el carrito se recalculan los precios con el catálogo vigente; si algo dejó de estar disponible, el carrito se vacía con un aviso.
35. **Canje.** El botón "Canjear con 8 puntos" aparece en los productos canjeables y queda deshabilitado si el saldo no alcanza o si ya hay un canje en el carrito. El servidor rechaza agregar un canje con menos de 8 puntos. Si al pagar el saldo ya no alcanza (`sp_registrar_canje` falla), toda la transacción se deshace, la línea vuelve a precio normal y el cliente confirma otra vez con el total nuevo (CU-21 3a). Un canje es siempre de cantidad 1.
36. **Stock en la app.** La caja puede vender aunque un insumo no alcance (RF-12), pero el cliente no ve el inventario, así que la app no deja pagar un pedido para el que no alcanza algún insumo y le pide quitar algo o preguntar en caja.
37. **Nombre en pedidos de la app:** nombre e inicial del apellido del cliente ("Camila N."), para que la barra y la caja lo llamen. La placa se guarda en mayúsculas como "PLACA · Color" en `datos_carro`.
38. **Pago simulado:** solo se elige tarjeta o Yappy; no se piden datos de tarjeta.
39. **Seguir pedido** muestra una línea de 4 pasos y un mensaje por estado; si se abre sin número muestra el pedido activo más reciente. El botón Cancelar solo se ve en Recibido y se oculta solo cuando la barra lo empieza. La API `vistas/api/estado-pedido.php` responde 404 si el pedido no es del cliente.
40. **Mis puntos** muestra el saldo, la tarjeta de 8 sellos (llena cuando el saldo llega a 8 o más) y los movimientos con enlace al pedido. Los clientes no ven el detalle de pedidos ajenos ni la sección Pedidos del personal.

## Fase 5: Panel del Dueño

41. **Periodos.** Hoy, 7 días y 30 días cuentan hacia atrás desde hoy, incluido. El rango libre acepta fechas en cualquier orden (se ordenan) y como máximo un año; una fecha inválida usa los últimos 7 días.
42. **Indicadores** (ventas, pedidos, ticket promedio, costo y ganancia) salen de `sp_reporte_ventas`. Se agregaron el margen, la cantidad de cancelados que no cuentan y las bebidas canjeadas. Ningún indicador suma pedidos cancelados.
43. **Gráfica.** Una sola gráfica de Chart.js (desde CDN, solo en el Panel): barras de ventas por día, o por hora de 6:00 a 21:00 si el periodo es un solo día. Lleva tooltip con ventas y pedidos, y una tabla con los mismos datos para quien no pueda ver la gráfica. Los repartos (top 5, caja vs. app, método de pago y cajero) son tablas con una barra de proporción de un solo color, en vez de gráficas de pastel.
44. **Ventas por cajero** solo cuenta pedidos de caja; los de la app no tienen cajero.

## Fase 6: entrega y despliegue

45. **Exportación final.** `sql/bajareque_completo.sql` es un `mysqldump` hecho desde MariaDB 10.4, la versión de XAMPP, con la base recién instalada: esquema, vistas, procedimientos, catálogo, usuarios de prueba y los pedidos de ejemplo. Se importa solo (crea la base `cafeteria`) y no tiene cláusulas `DEFINER` atadas a un usuario, para que importe con cualquier usuario de MySQL. `cafeteria.sql` y `catalogo.sql` se dejaron tal cual vienen en la especificación.
46. **Pedidos de ejemplo.** `seed.php --demo` genera unos 120 pedidos repartidos en los 30 días anteriores al día en que se corre, para que el Panel y los historiales tengan datos. En la exportación, esas fechas quedan fijas en las del día en que se generó.
47. **Despliegue en Dokploy.** Se agregaron un `Dockerfile` (PHP 8.2 con Apache, la misma versión de PHP que XAMPP) y `docker/entrypoint.sh`, que XAMPP no usa. Al arrancar, el contenedor espera a la base y, si está vacía, le pone utf8mb4, carga `cafeteria.sql` y `catalogo.sql` y corre `seed.php --demo`. La conexión se configura con las variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`; sin ellas usa los valores de XAMPP.
48. **Carpetas de imágenes.** `assets/img/logo`, `productos` y `ui` llevan un `.gitkeep` para que existan siempre. Si falta la foto de un producto, se muestra un dibujo con su nombre.

## Identidad visual

49. **Fotos del menú.** Se generaron con Higgsfield (GPT Image 2.5) siguiendo los lineamientos de la especificación: primero el latte con la plantilla de prompt, y esa foto se usó como referencia de estilo para las otras 12, para que todo el catálogo se vea como una sola sesión. Fondo crema liso, ángulo de tres cuartos, luz desde la izquierda, sin personas ni texto. Se exportaron a 800 × 800 WebP con el nombre que ya guarda `producto.imagen`. La tarjeta del menú del cliente las recorta a 4:3; Nueva venta sigue sin fotos para que los botones sean rápidos de tocar.
50. **Portada de login y registro.** Una barra de café con luz de mañana y los cafetales de Boquete detrás, sin personas, en 16:9 para escritorio (`ui/acceso.webp`) y 4:5 para celular (`ui/acceso-celular.webp`), elegida con `<picture>`. En escritorio la foto ocupa toda la pantalla, con el mensaje y los tres beneficios del programa de puntos a la izquierda y el formulario en una tarjeta a la derecha. En celular la foto queda arriba con el titular y la tarjeta encima. El login es el mismo para clientes y personal, y lleva una nota para el personal.
51. **Estado vacío.** La taza vacía (`ui/vacio.webp`) sale en el carrito vacío y en Mis pedidos sin historial.
52. **Logo.** El símbolo gota-grano se dibujó a mano en SVG, no con IA: gota espresso, hendidura del grano en crema y dos trazos de llovizna caramelo. Hay tres archivos: `logo.svg` (horizontal), `logo-simbolo.svg` y `favicon.svg` (fondo caramelo, gota crema, sin llovizna). Van en `assets/img/logo/`, como dice la estructura de carpetas de la especificación; la tabla del logo los nombra en `assets/img/`, y se tomó la estructura. En la barra superior va el símbolo monocromo crema sobre espresso a 28 px, sin la llovizna porque mide menos de 48 px; en el login va el símbolo a color a 48 px con el nombre. El símbolo se dibuja en línea con la función `logo_simbolo()` para que tome la fuente Nunito de la página.
53. **Sin pie de página.** Se quitó el pie ("Café de altura, Boquete") de todas las páginas: en las internas se montaba con el menú lateral. Ese texto ahora va en la portada del login.

## Estructura de carpetas

54. **Estructura de la profesora.** Se adaptó la estructura de la especificación a la que se usó en los laboratorios y el parcial, y se actualizó la especificación. Las páginas públicas quedan en la raíz; los estilos, scripts e imágenes van juntos en `assets/` (`css/`, `js/` e `img/`), y `idiomas/` y `sql/` van aparte; las pantallas van en `vistas/`, con una carpeta por sección del menú como pedía la especificación (`vistas/caja/nueva-venta.php`, `vistas/cliente/menu.php`…), y la lógica compartida va en `vistas/php/` (antes `config/` e `includes/`). Los archivos que solo reciben un formulario siguen la convención `*_post.php` del parcial y quedan en la carpeta de su sección: `pedidos/cambiar_estado_post.php`, `pedidos/cancelar_post.php` y `usuarios/eliminar_post.php`. El cambio de idioma y el cierre de sesión los usan todas las páginas, así que van en `vistas/php/` como `idioma_post.php` y `salir.php`. El `.htaccess` de `vistas/php/` bloquea todo salvo esos dos archivos.
55. **Pedidos y Cola en una sola pantalla.** Para cambiar de estado ya no hay que saltar entre Cola de preparación y Pedidos: `vistas/pedidos/index.php` es un tablero de tres columnas (Recibido, En preparación y Listo) que se refresca cada 10 s, con el historial debajo para el Cajero y el Dueño. Cada rol ve solo sus botones: Barista y Dueño tienen Empezar y Listo; Cajero y Dueño, Cancelar (solo en Recibido); los tres, Marcar entregado. En Listo, la tarjeta muestra todas las líneas (también la repostería), el total y el método de pago, y los pedidos al carro van primero. La página trae los datos iniciales en el HTML, así que no muestra "Cargando…" al abrir. Se quitaron `vistas/barra/`, la entrada Cola del menú y la vista de listos en filas; el Barista entra directo a Pedidos. Cancelar usa la misma ventana de confirmación que el historial.
56. **Menú lateral ocultable.** En escritorio y tablet, un botón en la barra superior oculta el menú lateral para que el tablero y las tablas usen todo el ancho. Es una casilla con CSS, como el menú del celular; `assets/js/menu.js` guarda la elección en la cookie `menu_oculto` y `header.php` la lee para pintar la página ya con el menú oculto, sin parpadeo. En celular y en Nueva venta el menú sigue siendo un cajón.
57. **Conflicto de merge en Inventario.** El merge de `fix/minimo-inventario` en `mejoras/bajareque` dejó los marcadores de conflicto (`<<<<<<< HEAD` … `>>>>>>> fix/minimo-inventario`) dentro de `vistas/inventario/index.php`, y la página publicada los mostraba en cada fila de la tabla. Se dejó el lado de `HEAD`: la edición en línea con lápiz, que ya usa `cantidad_campo()` para los mínimos de 1000 o más.

## Cómo se verificó y qué no se pudo probar

- Cada fase se probó con datos reales en MariaDB, con `curl` (todos los flujos y permisos) y con Playwright (pantallas en 360, 768, 1024 y 1280 px, sin desbordes horizontales).
- La verificación mínima del enunciado pasó completa (37 comprobaciones) en un contenedor con PHP 8.2 y MariaDB 10.4, partiendo de una base vacía y también desde la exportación final. Incluye: login de cada rol, venta en caja que descuenta inventario, pedido de la app entregado que suma 1 punto por bebida y ninguno por repostería, canje rechazado con menos de 8 puntos, cancelación que devuelve inventario y puntos, y páginas internas que llevan al login sin sesión.
- La app se probó también dentro de una subcarpeta (`/bajareque/`), como queda en `htdocs`.
- No se probó en un XAMPP real en Windows ni la importación desde la pantalla de phpMyAdmin: se usaron las mismas versiones de PHP y MariaDB en contenedores, y la exportación se importó con el cliente de línea de comandos.
