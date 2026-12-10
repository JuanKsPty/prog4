# Sistema de Gestión de Cafetería — Requerimientos y Modelo de Datos

Dec 5, 2026 · @Juan Castillo

## Resumen y alcance

Bajareque es una app web (PHP + MySQL) para una sola cafetería con dos frentes: el personal registra y prepara pedidos, y los clientes piden desde su cuenta y acumulan puntos (8 puntos = 1 bebida gratis). El dueño ve ventas, ganancias e inventario. Las vistas de caja y barra son para tablet; el resto es responsive. Proyecto semestral de Desarrollo Web (Ing. Giankaris Moreno).

**Dentro del alcance**

- Bebidas a base de café (calientes y frías), frappés y matcha, con opciones: tamaño, tipo de leche, extras.
- Repostería de reventa sin preparación (croissant y brownie), ver Decisiones de diseño.
- App del cliente: pedir, pagar (simulado), recoger en caja o al carro, seguir el estado y ver su historial.
- Programa de puntos: 1 punto por bebida entregada; con 8 puntos se canjea una bebida gratis de las que defina el Dueño.
- Inventario de insumos (café en grano, leche, matcha, vasos, repostería) que se descuenta al vender.
- Reportes de ventas y ganancias por día y por rango (hoy, 7 y 30 días), separando caja y app.

**Fuera del alcance (por ahora)**

- Comida con preparación (sándwiches, desayunos), mesas y meseros, delivery a domicilio.
- Pagos reales: en la app el pago es simulado; en caja solo se registra el método (efectivo, tarjeta, Yappy).
- Usuarios invitados (pedir sin cuenta), códigos QR y puntos por compras hechas en caja: solo suman las compras hechas desde la cuenta del cliente.
- Facturación fiscal, varias sucursales, proveedores y órdenes de compra.

**Cómo se cumple la guía de la actividad**

| Requisito de la guía | Cómo lo resuelve el sistema |
| --- | --- |
| Login obligatorio, ninguna sección sin sesión | Guard en PHP (`auth.php`) incluido al inicio de cada página; redirige a `login.php` si no hay `$_SESSION`. |
| Registro de nuevos usuarios | Registro público para clientes: la cuenta queda activa con rol **Cliente**. Las cuentas del personal las crea el Dueño. |
| Perfil editable excepto la PK | Perfil permite cambiar nombre, apellido, correo, teléfono, contraseña e idioma. `id_usuario` (PK) y `username` se muestran de solo lectura. |
| Al menos 5 secciones en el menú | 12 secciones de menú (ver Mapa de navegación); cada rol ve las suyas. |
| Cambio de idioma (español + otro) | Español e inglés; archivos `idiomas/es.php` y `idiomas/en.php`; la preferencia se guarda en `usuario.idioma`. |
| Mostrar siempre el usuario logueado | Barra superior con nombre, rol y botón de salir en todas las páginas. |
| Usuario `admin` con contraseña `adminX1473` y menú Administrar usuarios | La cuenta `admin` tiene rol **Dueño**; su menú incluye Usuarios: lista, crear personal, cambiar rol y eliminar. |
| 2 a 3 tablas mínimo | 15 tablas (ver modelo). |
| Procedimientos almacenados (opcional) | 5 procedimientos en el modelo físico. |

## Decisiones de diseño

### 1. Separar Dueño y Encargado: sí

Se separan en dos roles. El Encargado mantiene el día a día (productos, insumos, entradas de inventario) sin ver costos, ganancias ni usuarios; el Dueño ve todo. Costo real: una fila más en la tabla `rol` y un `if` en el menú, porque los permisos ya dependen del rol.

- **A favor:** principio de mínimo privilegio, caso realista (el dueño no está siempre en el local), y suma un actor más a los casos de uso sin agregar tablas.
- **En contra:** hay que ocultar costos en las pantallas de inventario para el Encargado; por eso el costo de los insumos lo fija solo el Dueño y el Encargado registra cantidades.
- **Un actor aparte de Reportes: no.** Duplicaría al Dueño sin aportar nada; los reportes quedan dentro del Dueño.

### 2. Repostería sin preparación: incluirla, como reventa

Recomendación: incluirla, porque con el modelo de recetas cuesta casi nada. Un croissant es un producto con `requiere_preparacion = 0` cuya receta es "1 unidad del insumo Croissant".

|  | A favor | En contra |
| --- | --- | --- |
| Negocio | El ticket típico de cafetería es bebida + dulce; sin esto las ventas se ven irreales. | Vencimiento corto; no se modela fecha de caducidad (queda como merma manual). |
| Modelo de datos | Cero tablas nuevas: es otra categoría y otro insumo con unidad `unidad`. | Ninguno relevante. |
| Flujo | Se entrega en caja al momento; no ensucia la cola del barista. | Un pedido mixto queda listo cuando el barista termina la bebida; el dulce espera en caja. |
| Inventario | Demuestra descuento por unidad además de por gramos/ml. | — |

Regla: los productos con `requiere_preparacion = 0` no aparecen en la cola del barista. Un pedido que solo tiene reventa nace directamente en estado **Listo**.

### 3. Inventario por insumos y recetas

El inventario controla **insumos** (café en g, leche en ml, matcha en g, vasos en unidades), no bebidas terminadas, porque un latte no se almacena. Cada producto tiene una receta (`receta`: producto × insumo × cantidad) y cada opción puede consumir insumo extra (shot extra = 9 g de café; leche de avena = 200 ml de avena en vez de entera). Al registrar la venta se descuenta todo y queda un movimiento por insumo en `movimiento_inventario`.

Esto da dos cosas que el dueño quiere: alertas de stock bajo y **costo real por venta**, de donde sale la ganancia.

### 4. Eliminar usuarios sin perder ventas

La guía pide eliminar usuarios. Las ventas guardan quién las cobró, así que la FK `pedido.id_cajero` usa `ON DELETE SET NULL`: el usuario se borra de verdad y la venta se conserva (aparece como "usuario eliminado"). La cuenta `admin` no se puede eliminar.

### 5. App de clientes y puntos

El registro público crea **Clientes**, no personal. Así el requisito de registro tiene sentido en un sistema privado, y el Visitante deja de ser un actor vacío.

- **Entrega:** recoger en caja o al carro. En el segundo caso, el cliente escribe placa y color; el cajero lleva el pedido y lo marca Entregado.
- **Pago simulado:** el cliente elige tarjeta o Yappy y el pedido queda pagado. Pagar al recoger obligaría a manejar pedidos pendientes de pago sin aportar a la demo.
- **Puntos:** 1 punto por bebida (no por pedido); la repostería y las bebidas canjeadas no suman. Se acreditan al pasar a **Entregado**, para que nadie gane puntos y luego cancele.
- **Canje:** con 8 puntos, una bebida gratis dentro de un pedido de la app. El Dueño marca qué productos son canjeables y qué opciones van incluidas; el resto de opciones se cobra. Si el pedido se cancela, los puntos se devuelven.
- **Fuera:** usuarios invitados y QR. Solo suman las compras hechas desde la cuenta del cliente.

La meta de 8 puntos es una constante en `vistas/php/config.php` (`PUNTOS_CANJE = 8`); no hace falta una tabla para un solo valor.

## Actores y permisos

Cinco roles. Los del personal son acumulativos hacia arriba: el Dueño puede hacer todo lo que hacen Cajero, Barista y Encargado. El Cliente solo ve su propia cuenta y sus pedidos. El Visitante es quien aún no inicia sesión.

| Actor | Quién es | Objetivo principal |
| --- | --- | --- |
| Visitante | Persona sin sesión | Registrarse como cliente o iniciar sesión. |
| Cliente | Consumidor con cuenta, desde su celular o computadora | Pedir sin hacer fila, recoger en caja o en el carro, y juntar puntos para bebidas gratis. |
| Cajero | Atiende el mostrador con la tablet de caja | Registrar pedidos rápido, con nombre del cliente y especificaciones, cobrarlos y entregar los de la app. |
| Barista | Prepara bebidas; tablet en la barra | Ver la cola de pedidos (caja y app) en orden de llegada y avanzar su estado. |
| Encargado | Administra la operación diaria | Mantener productos, opciones e inventario al día, sin ver finanzas. |
| Dueño (cuenta `admin`) | Propietario del negocio | Ver ventas y ganancias, fijar costos, configurar recompensas y administrar usuarios. |

| Función | Cliente | Cajero | Barista | Encargado | Dueño |
| --- | --- | --- | --- | --- | --- |
| Perfil e idioma | Sí | Sí | Sí | Sí | Sí |
| Pedir desde la app y canjear puntos | Sí | — | — | — | — |
| Ver sus pedidos y sus puntos | Sí | — | — | — | — |
| Registrar y cobrar pedidos en caja | — | Sí | — | — | Sí |
| Cancelar pedido (solo en Recibido) | Sus pedidos | Sí | — | — | Sí |
| Ver cola y cambiar estado | — | Solo ver | Sí | — | Sí |
| Marcar Entregado | — | Sí | Sí | — | Sí |
| Productos, categorías, opciones, recetas | — | — | — | Sí | Sí |
| Entradas, ajustes y merma de inventario | — | — | — | Sí | Sí |
| Ver stock y alertas | — | — | Solo ver | Sí | Sí |
| Costos de insumos | — | — | — | — | Sí |
| Configurar recompensas | — | — | — | — | Sí |
| Reportes de ventas y ganancias | — | — | — | Solo cantidades vendidas | Sí |
| Administrar usuarios | — | — | — | — | Sí |

## Requerimientos funcionales

| ID | Requerimiento | Actor | Prioridad |
| --- | --- | --- | --- |
| RF-01 | Iniciar y cerrar sesión con usuario y contraseña; ninguna página interna es accesible sin sesión. | Todos | Alta |
| RF-02 | Registrarse con nombre, apellido, usuario, correo, teléfono y contraseña; la cuenta queda activa con rol Cliente. | Visitante | Alta |
| RF-03 | Editar perfil (todo menos `id_usuario` y `username`) y cambiar contraseña. | Todos | Alta |
| RF-04 | Cambiar idioma ES/EN desde la barra superior; se guarda por usuario. | Todos | Alta |
| RF-05 | Mostrar en todas las páginas el nombre y rol del usuario logueado. | Todos | Alta |
| RF-06 | Crear cuentas del personal (Cajero, Barista, Encargado); listar usuarios, cambiar rol, desactivar y eliminar (excepto `admin`). | Dueño | Alta |
| RF-07 | CRUD de categorías y productos (nombre, precio, categoría, si requiere preparación, activo). | Encargado | Alta |
| RF-08 | Definir la receta de cada producto (insumo y cantidad). | Encargado | Media |
| RF-09 | CRUD de grupos de opciones (Tamaño, Leche, Extras) y sus opciones con precio extra e insumo que consumen. | Encargado | Media |
| RF-10 | Registrar pedido en caja: nombre del cliente, productos, cantidad, opciones y nota libre por línea; ver total en vivo; elegir método de pago (efectivo, tarjeta, Yappy). | Cajero | Alta |
| RF-11 | Al confirmar cualquier pedido (caja o app), descontar inventario según receta y opciones, y registrar los movimientos. | Sistema | Alta |
| RF-12 | Advertir al cajero si algún insumo no alcanza para el pedido (permite continuar). | Sistema | Media |
| RF-13 | Cola del barista, en el tablero de Pedidos junto a la columna Listo: pedidos Recibido y En preparación, del más antiguo al más nuevo, con cliente, productos, opciones, notas, minutos de espera, etiqueta App y datos del carro si aplica; se refresca sola cada 10 s. | Barista | Alta |
| RF-14 | Cambiar estado del pedido con un toque: Recibido → En preparación → Listo; registrar quién y cuándo. | Barista | Alta |
| RF-15 | Marcar Entregado desde la vista de pedidos listos; los pedidos al carro muestran placa y color. | Cajero, Barista | Alta |
| RF-16 | Cancelar un pedido solo si está en Recibido; se reponen inventario y puntos canjeados. | Cajero, Cliente (sus pedidos) | Media |
| RF-17 | Registrar entradas, ajustes y merma de insumos; ver stock actual y lista de insumos bajo el mínimo. | Encargado | Alta |
| RF-18 | Fijar el costo unitario de cada insumo. | Dueño | Media |
| RF-19 | Reportes: ventas, número de pedidos, ticket promedio, costo y ganancia para hoy, 7 días, 30 días o rango libre. | Dueño | Alta |
| RF-20 | Reportes: productos más vendidos, ventas por origen (caja / app), por método de pago y por cajero, y bebidas canjeadas. | Dueño | Media |
| RF-21 | Historial de pedidos con filtros por fecha, estado y cajero; ver detalle de cualquier pedido. | Cajero (propios), Dueño (todos) | Media |
| RF-22 | Pedir desde la app con el mismo catálogo y opciones; elegir recoger en caja o al carro (placa y color obligatorios). | Cliente | Alta |
| RF-23 | Pago simulado en la app (tarjeta o Yappy); al confirmar, el pedido entra a la cola marcado App. | Cliente | Alta |
| RF-24 | Ver el estado en vivo del pedido activo y el historial de pedidos propios. | Cliente | Alta |
| RF-25 | Ver saldo y movimientos de puntos; se gana 1 punto por bebida pagada al pasar el pedido a Entregado. | Cliente, Sistema | Alta |
| RF-26 | Con 8 puntos o más, canjear una bebida canjeable en un pedido de la app: precio base y opciones incluidas en 0, las demás se cobran; se descuentan 8 puntos. | Cliente | Alta |
| RF-27 | Marcar qué productos son canjeables y qué opciones van incluidas en un canje. | Dueño | Media |

## Requerimientos no funcionales

| ID | Tipo | Requerimiento |
| --- | --- | --- |
| RNF-01 | Tecnología | HTML5, CSS3, PHP 8 y MySQL/MariaDB sobre XAMPP; base exportada desde phpMyAdmin para la entrega. JavaScript para el refresco de la cola, el total en vivo y las gráficas del Panel (Chart.js desde CDN). |
| RNF-02 | Usabilidad | Nueva venta y el tablero de Pedidos (Cajero y Barista): tablet-first, optimizadas para 768–1280 px en horizontal, botones táctiles de al menos 44 × 44 px; registrar un pedido de 2 bebidas en menos de 30 s. Resto de secciones (vistas del Cliente, Panel, historial de Pedidos, Productos, Recompensas, Inventario, Usuarios, Mi perfil, login y registro): totalmente responsive en escritorio, tablet y celular (desde 360 px). |
| RNF-03 | Usabilidad | Interfaz consistente: misma barra superior, mismo menú lateral y misma paleta en todas las secciones. |
| RNF-04 | Seguridad | Contraseñas con `password_hash()` / `password_verify()`; nunca en texto plano. |
| RNF-05 | Seguridad | Consultas con sentencias preparadas (`mysqli` prepared statements) para evitar inyección SQL; salida escapada con `htmlspecialchars()`. |
| RNF-06 | Seguridad | Control de acceso por rol en el servidor: cada página valida el rol, no solo se oculta el enlace del menú. |
| RNF-07 | Seguridad | Sesión expira tras 8 horas o al cerrar sesión; `session_regenerate_id()` al iniciar sesión. |
| RNF-08 | Rendimiento | Cola del barista refrescada cada 10 s; cada página responde en menos de 2 s en red local. |
| RNF-09 | Integridad | Registrar pedido + detalle + descuento de inventario + canje de puntos en una sola transacción (todo o nada). |
| RNF-10 | Internacionalización | Todos los textos de interfaz salen de archivos de idioma; montos en dólares (B/. = USD) con 2 decimales; fechas en hora de Panamá (UTC−5). |
| RNF-11 | Mantenibilidad | Estructura de carpetas por módulo (`/pedidos`, `/inventario`, `/usuarios`…) y un único archivo de conexión `vistas/php/db.php`. |

## Casos de uso

&#91;embedded content: casos de uso · 6 actores, 25 casos\]

El Dueño hereda todos los casos de Cajero, Barista y Encargado (generalización de actores); en el diagrama solo aparecen los exclusivos suyos. Descontar inventario lo ejecuta el sistema dentro de Registrar pedido y de Pedir desde la app; Canjear bebida extiende Pedir desde la app.

| ID | Caso de uso | Actor principal | RF |
| --- | --- | --- | --- |
| CU-01 | Iniciar sesión | Visitante | RF-01 |
| CU-02 | Cerrar sesión | Todos con sesión | RF-01 |
| CU-03 | Registrarse como cliente | Visitante | RF-02 |
| CU-04 | Actualizar perfil | Todos con sesión | RF-03 |
| CU-05 | Cambiar idioma | Todos con sesión | RF-04 |
| CU-06 | Administrar usuarios | Dueño | RF-06 |
| CU-07 | Gestionar productos y categorías | Encargado | RF-07 |
| CU-08 | Gestionar opciones y recetas | Encargado | RF-08, RF-09 |
| CU-09 | Registrar movimiento de inventario | Encargado | RF-17 |
| CU-10 | Consultar stock y alertas | Encargado | RF-17 |
| CU-11 | Registrar pedido en caja | Cajero | RF-10, RF-12 |
| CU-12 | Descontar inventario («include» de CU-11 y CU-20) | Sistema | RF-11 |
| CU-13 | Cancelar pedido | Cajero, Cliente (sus pedidos) | RF-16 |
| CU-14 | Ver cola de preparación | Barista | RF-13 |
| CU-15 | Cambiar estado de pedido | Barista | RF-14 |
| CU-16 | Entregar pedido (mostrador o carro) | Cajero, Barista | RF-15 |
| CU-17 | Fijar costos de insumos | Dueño | RF-18 |
| CU-18 | Consultar reportes | Dueño | RF-19, RF-20 |
| CU-19 | Consultar historial de pedidos | Cajero (propios), Dueño (todos) | RF-21 |
| CU-20 | Pedir desde la app | Cliente | RF-22, RF-23 |
| CU-21 | Canjear bebida gratis («extend» de CU-20) | Cliente | RF-26 |
| CU-22 | Seguir estado del pedido | Cliente | RF-24 |
| CU-23 | Consultar mis pedidos | Cliente | RF-24 |
| CU-24 | Consultar mis puntos | Cliente | RF-25 |
| CU-25 | Configurar recompensas | Dueño | RF-27 |

## Especificación de casos de uso principales

Se detallan los 9 casos que sostienen el flujo de venta y los requisitos de la guía; el resto son CRUD simples.

### CU-01 Iniciar sesión

**Actor:** Visitante · **Precondición:** la cuenta existe · **Postcondición:** sesión abierta con `id_usuario`, rol e idioma.

1. El visitante abre cualquier URL del sistema y es redirigido a `login.php`.
2. Ingresa usuario y contraseña.
3. El sistema verifica la contraseña con `password_verify()` y que el estado sea Activo.
4. Crea la sesión, carga el idioma del usuario y lo lleva a su pantalla de inicio según rol: Cliente → Menú, Cajero → Nueva venta, Barista → Pedidos, Encargado → Inventario, Dueño → Panel.

- **3a. Credenciales incorrectas:** mensaje genérico "Usuario o contraseña incorrectos".
- **3b. Cuenta Inactiva:** mensaje "Cuenta desactivada".

### CU-03 Registrarse

**Actor:** Visitante · **Postcondición:** usuario creado, activo, con rol Cliente y sesión iniciada.

1. Desde el login elige "Crear cuenta".
2. Llena nombre, apellido, usuario, correo, teléfono, contraseña y confirmación.
3. El sistema valida campos obligatorios, formato de correo, contraseña de 8+ caracteres y que usuario y correo no existan.
4. Guarda el usuario con rol Cliente y la contraseña cifrada, inicia su sesión y lo lleva al Menú con 0 puntos.

- **3a. Usuario o correo repetido:** se marca el campo y no se guarda.

### CU-06 Administrar usuarios

**Actor:** Dueño · **Precondición:** sesión con rol Dueño.

1. Abre Usuarios; ve la tabla con usuario, nombre, rol, estado y fecha de registro, filtrable por Personal o Clientes.
2. Para crear personal elige "Nuevo usuario", llena los datos, asigna rol (Cajero, Barista, Encargado) y una contraseña temporal.
3. Para cualquier usuario puede cambiar rol, desactivar o eliminar.
4. Al eliminar, el sistema pide confirmación y borra el registro; sus ventas quedan con cajero o cliente nulo, y los puntos de un cliente se borran con él.

- **4a. Intenta eliminar `admin` o a sí mismo:** el botón no aparece y el servidor lo rechaza.

### CU-11 Registrar pedido

**Actor:** Cajero · **Incluye:** CU-12 Descontar inventario · **Postcondición:** pedido guardado; si tiene bebidas, aparece en la cola en estado Recibido.

1. Abre Nueva venta; ve las categorías como pestañas y los productos como botones grandes con precio.
2. Toca un producto; si tiene grupos de opciones, se abre un panel: tamaño (obligatorio), leche, extras y nota libre ("poco hielo").
3. Agrega la línea al carrito; el total se recalcula en vivo. Repite para más productos.
4. Escribe el nombre del cliente (obligatorio, para llamarlo cuando esté listo).
5. Elige método de pago y confirma.
6. El sistema, en una transacción: crea el pedido, sus líneas y opciones con precio y costo del momento, descuenta inventario y registra el estado inicial.
7. Muestra el número de pedido para decirle al cliente.

- **6a. Insumo insuficiente:** aviso "Quedan 120 g de café; este pedido usa 18 g" (o "no alcanza"); el cajero decide continuar o quitar la línea. El stock puede quedar negativo y sale en alertas.
- **6b. Solo productos de reventa:** el pedido nace en Listo y no entra a la cola.
- **3a. Quitar o editar una línea** antes de confirmar.

### CU-15 Cambiar estado de pedido

**Actor:** Barista · **Precondición:** pedido en Recibido o En preparación.

1. En el tablero de Pedidos, cada pedido es una tarjeta en la columna de su estado: número, cliente, minutos de espera y líneas con opciones y notas.
2. Toca "Empezar": pasa a En preparación y la tarjeta se mueve a esa columna.
3. Toca "Listo": pasa a Listo y se mueve a la columna Listo, donde se entrega desde la misma pantalla.
4. El sistema guarda cada cambio en `historial_estado` con usuario y hora.

- **2a. Otro barista ya lo tomó:** al refrescar se ve el nuevo estado; el servidor solo acepta transiciones válidas desde el estado actual.

### CU-09 Registrar movimiento de inventario

**Actor:** Encargado

1. Abre Inventario; ve insumos con stock, unidad y mínimo; los que están bajo el mínimo salen resaltados.
2. Elige un insumo y el tipo: Entrada (compra), Ajuste (conteo físico) o Merma (vencido, derramado).
3. Ingresa cantidad y nota.
4. El sistema actualiza `stock_actual` y guarda el movimiento con usuario y fecha.

- **3a. Merma o salida mayor al stock:** se rechaza con mensaje.

### CU-18 Consultar reportes

**Actor:** Dueño

1. Abre Panel; por defecto ve Hoy: ventas, pedidos, ticket promedio, costo y ganancia.
2. Cambia el periodo a 7 días, 30 días o un rango de fechas.
3. Ve gráfica de ventas por día, top 5 de productos y ventas por método de pago y por cajero.
4. Los pedidos Cancelados no suman en ningún indicador.

### CU-20 Pedir desde la app

**Actor:** Cliente · **Incluye:** CU-12 Descontar inventario · **Extensión:** CU-21 Canjear bebida · **Postcondición:** pedido pagado en la cola, etiquetado App.

1. Abre Menú; ve categorías y productos con foto y precio, y su saldo de puntos arriba.
2. Elige productos y opciones igual que en caja; el carrito muestra el total.
3. Elige entrega: recoger en caja, o al carro con placa y color.
4. Elige pago (tarjeta o Yappy) y confirma; el pago es simulado.
5. El sistema, en una transacción: crea el pedido con origen App, sus líneas y opciones, descuenta inventario y registra el estado inicial.
6. Lo lleva a Seguir pedido, que muestra el estado y se actualiza cada 10 s.

- **3a. Al carro sin placa o color:** no deja continuar.
- **5a. Pedido solo de repostería:** nace en Listo.

### CU-21 Canjear bebida gratis

**Actor:** Cliente · **Precondición:** saldo de 8 puntos o más.

1. En el Menú, los productos canjeables muestran "Canjear con 8 puntos".
2. El cliente elige uno; las opciones incluidas en canje salen en B/. 0.00 y las demás con su precio.
3. Al confirmar el pedido, el sistema descuenta 8 puntos (`sp_registrar_canje`) y guarda la línea con `es_canje = 1` y precio 0.

- **3a. Saldo insuficiente** (por ejemplo, gastó puntos en otra pestaña): se rechaza y la línea vuelve a precio normal.
- **3b. Pedido cancelado después:** los 8 puntos se devuelven.
- Solo un canje por pedido.

## Ciclo de vida del pedido

&#91;embedded content: estados del pedido · 5 estados, 6 transiciones\]

Los pedidos de caja y de la app siguen el mismo ciclo. La cola del barista muestra Recibido y En preparación; al pasar a Entregado, el cliente de un pedido de app recibe 1 punto por bebida. `sp_cambiar_estado_pedido` valida cada cambio y rechaza cualquier otra transición (por ejemplo, de Recibido directo a Listo).

## Modelo entidad-relación

&#91;embedded content: modelo entidad-relación · 15 tablas, 21 relaciones 1:N\]

Tres relaciones muchos a muchos se resuelven con tablas puente: producto–insumo (`receta`, con la cantidad), producto–grupo de opciones (`producto_grupo`) y línea de pedido–opción (`detalle_opcion`, con el precio y costo del momento). `pedido` tiene dos FK a `usuario`: el cajero (pedidos de caja) y el cliente (pedidos de app). `historial_estado` y `movimiento_inventario` guardan qué usuario hizo cada cambio, y `movimiento_puntos` lleva los puntos de cada cliente.

## Modelo lógico relacional (3FN)

15 tablas en tercera forma normal, con dos redundancias controladas y documentadas. Notación: **PK** en negrita, FK con flecha a su tabla, UQ = único.

| Tabla | Atributos | Notas |
| --- | --- | --- |
| rol | **id\_rol**, nombre UQ | Dueño, Encargado, Cajero, Barista, Cliente. |
| usuario | **id\_usuario**, id\_rol → rol, username UQ, nombre, apellido, email UQ, telefono, password\_hash, idioma, estado, creado\_en | Personal y clientes en la misma tabla; el rol los distingue. estado: activo, inactivo. |
| categoria | **id\_categoria**, nombre UQ, orden | Café caliente, Café frío, Frappés, Matcha, Repostería. |
| producto | **id\_producto**, id\_categoria → categoria, nombre, descripcion, imagen, precio, requiere\_preparacion, canjeable, activo | Nunca se borra un producto vendido: se desactiva. |
| insumo | **id\_insumo**, nombre UQ, unidad, stock\_actual, stock\_minimo, costo\_unitario | unidad: g, ml, unidad. Costo por g, ml o unidad. |
| receta | **id\_producto** → producto, **id\_insumo** → insumo, cantidad | PK compuesta. Latte: 18 g café, 1 vaso. |
| grupo\_opcion | **id\_grupo**, nombre UQ, seleccion, obligatorio | Tamaño y Tamaño frío (una, obligatorios), Leche (una, obligatoria donde aplica), Extras (varias). |
| opcion | **id\_opcion**, id\_grupo → grupo\_opcion, nombre, precio\_extra, id\_insumo → insumo (nulo), cantidad\_insumo, incluida\_en\_canje | Leche de avena: +0.50, 200 ml de leche de avena, no incluida en canje. |
| producto\_grupo | **id\_producto** → producto, **id\_grupo** → grupo\_opcion | Qué grupos aplican a cada producto (un croissant no tiene Leche). |
| pedido | **id\_pedido**, id\_cajero → usuario (nulo), id\_cliente → usuario (nulo), origen, nombre\_cliente, tipo\_entrega, datos\_carro, estado, metodo\_pago, creado\_en | origen: caja o app. CHECK: en caja el nombre es obligatorio; al carro, los datos del carro. estado: redundancia controlada 1. |
| detalle\_pedido | **id\_detalle**, id\_pedido → pedido, id\_producto → producto, cantidad, precio\_unitario, costo\_unitario, es\_canje, nota | Precio y costo del momento de la venta; un canje lleva precio 0. |
| detalle\_opcion | **id\_detalle** → detalle\_pedido, **id\_opcion** → opcion, precio\_extra, costo\_extra | PK compuesta. Opciones elegidas por línea. |
| historial\_estado | **id\_historial**, id\_pedido → pedido, estado, id\_usuario → usuario (nulo), fecha | Quién movió el pedido y cuándo. |
| movimiento\_inventario | **id\_movimiento**, id\_insumo → insumo, id\_usuario → usuario (nulo), id\_pedido → pedido (nulo), tipo, cantidad, nota, fecha | tipo: entrada, venta, cancelacion, ajuste, merma. Cantidad con signo. |
| movimiento\_puntos | **id\_mov\_puntos**, id\_cliente → usuario, id\_pedido → pedido (nulo), tipo, puntos, fecha | tipo: ganado, canjeado, devuelto, ajuste. Puntos con signo; el saldo es la suma. |

**Por qué cumple cada forma normal**

- **1FN:** todos los valores son atómicos. Las opciones de una bebida no se guardan como texto "avena, shot extra" en el detalle, sino como filas en `detalle_opcion`.
- **2FN:** en las tablas de PK compuesta (`receta`, `producto_grupo`, `detalle_opcion`) cada atributo depende de la clave completa: la cantidad de una receta depende del par producto–insumo, no de uno solo.
- **3FN:** no hay dependencias transitivas. El nombre del rol vive en `rol`, no en `usuario`; el nombre de la categoría en `categoria`; el costo del insumo en `insumo`, no en `receta`.

**Lo que parece redundante y no lo es:** `precio_unitario` y `costo_unitario` en `detalle_pedido` son hechos históricos (el precio de hoy puede cambiar mañana y la venta de ayer no debe cambiar con él).

**Redundancias controladas (decisión consciente)**

1. `pedido.estado` repite el último registro de `historial_estado`. Se guarda porque la cola se consulta cada 10 s; solo lo modifica `sp_cambiar_estado_pedido`, que escribe ambos a la vez.
2. `insumo.stock_actual` es la suma de `movimiento_inventario`. Se guarda para leer el stock sin sumar todo el historial; solo cambia junto con un movimiento.

El total del pedido y el saldo de puntos **no** se guardan: salen de las vistas `v_pedido_total` y `v_saldo_puntos`. La meta de 8 puntos es la constante `PUNTOS_CANJE` en PHP.

## Modelo físico (MySQL / MariaDB)

Script completo para phpMyAdmin (XAMPP, MariaDB 10.4+): 15 tablas InnoDB, 3 vistas, datos base y 5 procedimientos almacenados. Se probó en MariaDB:

- Una venta de 2 lattes con shot extra descontó 54 g de café; al cancelarla, el stock volvió a su valor.
- Un pedido de app con 3 lattes y un croissant dio 3 puntos al entregarse (el croissant no suma).
- El canje se rechazó con 3 puntos, pasó con 8, y al cancelar el pedido se devolvieron los 8.
- Los CHECK rechazan un pedido de caja sin nombre y uno al carro sin datos del carro.

```sql
CREATE DATABASE IF NOT EXISTS cafeteria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafeteria;

CREATE TABLE rol (
  id_rol   TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre   VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE usuario (
  id_usuario    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_rol        TINYINT UNSIGNED NULL,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  nombre        VARCHAR(50)  NOT NULL,
  apellido      VARCHAR(50)  NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  telefono      VARCHAR(15)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  idioma        CHAR(2)      NOT NULL DEFAULT 'es',
  estado        ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES rol(id_rol) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE categoria (
  id_categoria SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre       VARCHAR(40) NOT NULL UNIQUE,
  orden        TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE producto (
  id_producto          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_categoria         SMALLINT UNSIGNED NOT NULL,
  nombre               VARCHAR(60)  NOT NULL,
  descripcion          VARCHAR(255) NULL,
  imagen               VARCHAR(100) NULL,
  precio               DECIMAL(8,2) NOT NULL CHECK (precio >= 0),
  requiere_preparacion TINYINT(1)   NOT NULL DEFAULT 1,
  canjeable            TINYINT(1)   NOT NULL DEFAULT 0,
  activo               TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria)
) ENGINE=InnoDB;

CREATE TABLE insumo (
  id_insumo      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(60) NOT NULL UNIQUE,
  unidad         ENUM('g','ml','unidad') NOT NULL,
  stock_actual   DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock_minimo   DECIMAL(10,2) NOT NULL DEFAULT 0,
  costo_unitario DECIMAL(10,4) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE receta (
  id_producto INT UNSIGNED NOT NULL,
  id_insumo   INT UNSIGNED NOT NULL,
  cantidad    DECIMAL(10,2) NOT NULL CHECK (cantidad > 0),
  PRIMARY KEY (id_producto, id_insumo),
  CONSTRAINT fk_receta_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto) ON DELETE CASCADE,
  CONSTRAINT fk_receta_insumo   FOREIGN KEY (id_insumo)   REFERENCES insumo(id_insumo)
) ENGINE=InnoDB;

CREATE TABLE grupo_opcion (
  id_grupo    SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(40) NOT NULL UNIQUE,
  seleccion   ENUM('una','varias') NOT NULL DEFAULT 'una',
  obligatorio TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE opcion (
  id_opcion       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_grupo        SMALLINT UNSIGNED NOT NULL,
  nombre          VARCHAR(40)  NOT NULL,
  precio_extra    DECIMAL(8,2)  NOT NULL DEFAULT 0,
  id_insumo       INT UNSIGNED  NULL,
  cantidad_insumo DECIMAL(10,2) NULL,
  incluida_en_canje TINYINT(1)  NOT NULL DEFAULT 0,
  activo          TINYINT(1)    NOT NULL DEFAULT 1,
  UNIQUE KEY uq_opcion_grupo (id_grupo, nombre),
  CONSTRAINT fk_opcion_grupo  FOREIGN KEY (id_grupo)  REFERENCES grupo_opcion(id_grupo) ON DELETE CASCADE,
  CONSTRAINT fk_opcion_insumo FOREIGN KEY (id_insumo) REFERENCES insumo(id_insumo)
) ENGINE=InnoDB;

CREATE TABLE producto_grupo (
  id_producto INT UNSIGNED NOT NULL,
  id_grupo    SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_producto, id_grupo),
  CONSTRAINT fk_pg_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto) ON DELETE CASCADE,
  CONSTRAINT fk_pg_grupo    FOREIGN KEY (id_grupo)    REFERENCES grupo_opcion(id_grupo) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pedido (
  id_pedido      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_cajero      INT UNSIGNED NULL,
  id_cliente     INT UNSIGNED NULL,
  origen         ENUM('caja','app') NOT NULL DEFAULT 'caja',
  nombre_cliente VARCHAR(40) NULL,
  tipo_entrega   ENUM('mostrador','carro') NOT NULL DEFAULT 'mostrador',
  datos_carro    VARCHAR(60) NULL,
  estado         ENUM('recibido','en_preparacion','listo','entregado','cancelado') NOT NULL DEFAULT 'recibido',
  metodo_pago    ENUM('efectivo','tarjeta','yappy') NOT NULL,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pedido_cola  (estado, creado_en),
  INDEX idx_pedido_fecha (creado_en),
  CONSTRAINT chk_pedido_origen CHECK (origen = 'app' OR nombre_cliente IS NOT NULL),
  CONSTRAINT chk_pedido_carro  CHECK (tipo_entrega = 'mostrador' OR datos_carro IS NOT NULL),
  CONSTRAINT fk_pedido_cajero  FOREIGN KEY (id_cajero)  REFERENCES usuario(id_usuario) ON DELETE SET NULL,
  CONSTRAINT fk_pedido_cliente FOREIGN KEY (id_cliente) REFERENCES usuario(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detalle_pedido (
  id_detalle      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_pedido       INT UNSIGNED NOT NULL,
  id_producto     INT UNSIGNED NOT NULL,
  cantidad        SMALLINT UNSIGNED NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(8,2)  NOT NULL,
  costo_unitario  DECIMAL(10,4) NOT NULL DEFAULT 0,
  es_canje        TINYINT(1)    NOT NULL DEFAULT 0,
  nota            VARCHAR(120) NULL,
  CONSTRAINT fk_detalle_pedido   FOREIGN KEY (id_pedido)   REFERENCES pedido(id_pedido) ON DELETE CASCADE,
  CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto)
) ENGINE=InnoDB;

CREATE TABLE detalle_opcion (
  id_detalle   INT UNSIGNED NOT NULL,
  id_opcion    INT UNSIGNED NOT NULL,
  precio_extra DECIMAL(8,2)  NOT NULL DEFAULT 0,
  costo_extra  DECIMAL(10,4) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_detalle, id_opcion),
  CONSTRAINT fk_dop_detalle FOREIGN KEY (id_detalle) REFERENCES detalle_pedido(id_detalle) ON DELETE CASCADE,
  CONSTRAINT fk_dop_opcion  FOREIGN KEY (id_opcion)  REFERENCES opcion(id_opcion)
) ENGINE=InnoDB;

CREATE TABLE historial_estado (
  id_historial INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_pedido    INT UNSIGNED NOT NULL,
  estado       ENUM('recibido','en_preparacion','listo','entregado','cancelado') NOT NULL,
  id_usuario   INT UNSIGNED NULL,
  fecha        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_pedido  FOREIGN KEY (id_pedido)  REFERENCES pedido(id_pedido) ON DELETE CASCADE,
  CONSTRAINT fk_hist_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE movimiento_inventario (
  id_movimiento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_insumo     INT UNSIGNED NOT NULL,
  id_usuario    INT UNSIGNED NULL,
  id_pedido     INT UNSIGNED NULL,
  tipo          ENUM('entrada','venta','cancelacion','ajuste','merma') NOT NULL,
  cantidad      DECIMAL(10,2) NOT NULL,
  nota          VARCHAR(120) NULL,
  fecha         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mov_insumo (id_insumo, fecha),
  CONSTRAINT fk_mov_insumo  FOREIGN KEY (id_insumo)  REFERENCES insumo(id_insumo),
  CONSTRAINT fk_mov_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE SET NULL,
  CONSTRAINT fk_mov_pedido  FOREIGN KEY (id_pedido)  REFERENCES pedido(id_pedido) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE movimiento_puntos (
  id_mov_puntos INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_cliente    INT UNSIGNED NOT NULL,
  id_pedido     INT UNSIGNED NULL,
  tipo          ENUM('ganado','canjeado','devuelto','ajuste') NOT NULL,
  puntos        SMALLINT NOT NULL,
  fecha         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_puntos_cliente (id_cliente, fecha),
  CONSTRAINT fk_puntos_cliente FOREIGN KEY (id_cliente) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
  CONSTRAINT fk_puntos_pedido  FOREIGN KEY (id_pedido)  REFERENCES pedido(id_pedido) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Vistas: el total del pedido y el saldo de puntos se calculan, no se guardan
CREATE VIEW v_detalle_extra AS
  SELECT id_detalle, SUM(precio_extra) AS precio_extra, SUM(costo_extra) AS costo_extra
  FROM detalle_opcion GROUP BY id_detalle;

CREATE VIEW v_pedido_total AS
  SELECT p.id_pedido, p.creado_en, p.estado, p.origen, p.metodo_pago, p.id_cajero,
         SUM(d.cantidad * (d.precio_unitario + COALESCE(x.precio_extra, 0))) AS total,
         SUM(d.cantidad * (d.costo_unitario  + COALESCE(x.costo_extra,  0))) AS costo
  FROM pedido p
  JOIN detalle_pedido d       ON d.id_pedido  = p.id_pedido
  LEFT JOIN v_detalle_extra x ON x.id_detalle = d.id_detalle
  GROUP BY p.id_pedido, p.creado_en, p.estado, p.origen, p.metodo_pago, p.id_cajero;

CREATE VIEW v_saldo_puntos AS
  SELECT id_cliente, SUM(puntos) AS saldo
  FROM movimiento_puntos GROUP BY id_cliente;

-- Datos base (el usuario admin se crea con seed.php para cifrar adminX1473 con password_hash)
INSERT INTO rol (nombre) VALUES ('Dueño'), ('Encargado'), ('Cajero'), ('Barista'), ('Cliente');
INSERT INTO categoria (nombre, orden) VALUES
  ('Café caliente', 1), ('Café frío', 2), ('Frappés', 3), ('Matcha', 4), ('Repostería', 5);
INSERT INTO grupo_opcion (nombre, seleccion, obligatorio) VALUES
  ('Tamaño', 'una', 1), ('Tamaño frío', 'una', 1), ('Leche', 'una', 1), ('Extras', 'varias', 0);

DELIMITER //

-- Descuenta receta + opciones de un pedido recién creado
CREATE PROCEDURE sp_descontar_inventario(IN p_id_pedido INT UNSIGNED, IN p_id_usuario INT UNSIGNED)
BEGIN
  INSERT INTO movimiento_inventario (id_insumo, id_usuario, id_pedido, tipo, cantidad)
  SELECT r.id_insumo, p_id_usuario, p_id_pedido, 'venta', -SUM(r.cantidad * d.cantidad)
  FROM detalle_pedido d
  JOIN receta r ON r.id_producto = d.id_producto
  WHERE d.id_pedido = p_id_pedido
  GROUP BY r.id_insumo;

  INSERT INTO movimiento_inventario (id_insumo, id_usuario, id_pedido, tipo, cantidad)
  SELECT o.id_insumo, p_id_usuario, p_id_pedido, 'venta', -SUM(o.cantidad_insumo * d.cantidad)
  FROM detalle_pedido d
  JOIN detalle_opcion dop ON dop.id_detalle = d.id_detalle
  JOIN opcion o           ON o.id_opcion    = dop.id_opcion
  WHERE d.id_pedido = p_id_pedido AND o.id_insumo IS NOT NULL
  GROUP BY o.id_insumo;

  UPDATE insumo i
  JOIN (SELECT id_insumo, SUM(cantidad) AS c
        FROM movimiento_inventario
        WHERE id_pedido = p_id_pedido AND tipo = 'venta'
        GROUP BY id_insumo) m ON m.id_insumo = i.id_insumo
  SET i.stock_actual = i.stock_actual + m.c;
END //

-- Valida la transición, guarda historial y repone inventario si se cancela
CREATE PROCEDURE sp_cambiar_estado_pedido(IN p_id_pedido INT UNSIGNED, IN p_nuevo VARCHAR(20), IN p_id_usuario INT UNSIGNED)
BEGIN
  DECLARE v_actual VARCHAR(20);
  SELECT estado INTO v_actual FROM pedido WHERE id_pedido = p_id_pedido FOR UPDATE;

  IF NOT ( (v_actual = 'recibido'       AND p_nuevo IN ('en_preparacion', 'cancelado'))
        OR (v_actual = 'en_preparacion' AND p_nuevo = 'listo')
        OR (v_actual = 'listo'          AND p_nuevo = 'entregado') ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transición de estado no permitida';
  END IF;

  UPDATE pedido SET estado = p_nuevo WHERE id_pedido = p_id_pedido;
  INSERT INTO historial_estado (id_pedido, estado, id_usuario) VALUES (p_id_pedido, p_nuevo, p_id_usuario);

  IF p_nuevo = 'cancelado' THEN
    INSERT INTO movimiento_inventario (id_insumo, id_usuario, id_pedido, tipo, cantidad)
    SELECT id_insumo, p_id_usuario, p_id_pedido, 'cancelacion', -SUM(cantidad)
    FROM movimiento_inventario
    WHERE id_pedido = p_id_pedido AND tipo = 'venta'
    GROUP BY id_insumo;

    UPDATE insumo i
    JOIN (SELECT id_insumo, SUM(cantidad) AS c
          FROM movimiento_inventario
          WHERE id_pedido = p_id_pedido AND tipo = 'cancelacion'
          GROUP BY id_insumo) m ON m.id_insumo = i.id_insumo
    SET i.stock_actual = i.stock_actual + m.c;

    -- Devuelve los puntos canjeados en este pedido
    INSERT INTO movimiento_puntos (id_cliente, id_pedido, tipo, puntos)
    SELECT id_cliente, p_id_pedido, 'devuelto', -SUM(puntos)
    FROM movimiento_puntos
    WHERE id_pedido = p_id_pedido AND tipo = 'canjeado'
    GROUP BY id_cliente;
  END IF;

  -- Al entregar: 1 punto por bebida pagada si el pedido es de un cliente
  IF p_nuevo = 'entregado' THEN
    INSERT INTO movimiento_puntos (id_cliente, id_pedido, tipo, puntos)
    SELECT p.id_cliente, p.id_pedido, 'ganado', SUM(d.cantidad)
    FROM pedido p
    JOIN detalle_pedido d ON d.id_pedido   = p.id_pedido
    JOIN producto pr      ON pr.id_producto = d.id_producto
    WHERE p.id_pedido = p_id_pedido AND p.id_cliente IS NOT NULL
      AND pr.requiere_preparacion = 1 AND d.es_canje = 0
    GROUP BY p.id_cliente, p.id_pedido;
  END IF;
END //

-- Descuenta los puntos de un canje; falla si el saldo no alcanza
CREATE PROCEDURE sp_registrar_canje(IN p_id_pedido INT UNSIGNED, IN p_id_cliente INT UNSIGNED, IN p_puntos_requeridos SMALLINT)
BEGIN
  DECLARE v_saldo INT DEFAULT 0;
  SELECT COALESCE(SUM(puntos), 0) INTO v_saldo
  FROM movimiento_puntos WHERE id_cliente = p_id_cliente FOR UPDATE;

  IF v_saldo < p_puntos_requeridos THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Puntos insuficientes para el canje';
  END IF;

  INSERT INTO movimiento_puntos (id_cliente, id_pedido, tipo, puntos)
  VALUES (p_id_cliente, p_id_pedido, 'canjeado', -p_puntos_requeridos);
END //

-- Indicadores del panel del Dueño para un rango de fechas
CREATE PROCEDURE sp_reporte_ventas(IN p_desde DATE, IN p_hasta DATE)
BEGIN
  SELECT COUNT(*)                        AS pedidos,
         COALESCE(SUM(total), 0)         AS ventas,
         COALESCE(SUM(costo), 0)         AS costo,
         COALESCE(SUM(total - costo), 0) AS ganancia,
         COALESCE(AVG(total), 0)         AS ticket_promedio
  FROM v_pedido_total
  WHERE estado <> 'cancelado'
    AND creado_en >= p_desde
    AND creado_en <  p_hasta + INTERVAL 1 DAY;
END //

-- Elimina un usuario; protege a admin y a quien hace la solicitud
CREATE PROCEDURE sp_eliminar_usuario(IN p_id_usuario INT UNSIGNED, IN p_id_solicitante INT UNSIGNED)
BEGIN
  IF p_id_usuario = p_id_solicitante
     OR (SELECT username FROM usuario WHERE id_usuario = p_id_usuario) = 'admin' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este usuario no se puede eliminar';
  END IF;
  DELETE FROM usuario WHERE id_usuario = p_id_usuario;
END //

DELIMITER ;
```

**Cómo se usa desde PHP**

1. Registrar pedido (caja o app): `begin_transaction()` → INSERT en `pedido`, `detalle_pedido` y `detalle_opcion` → si hay canje, `CALL sp_registrar_canje(id_pedido, id_cliente, PUNTOS_CANJE)` → `CALL sp_descontar_inventario(id_pedido, id_usuario)` → INSERT del estado inicial en `historial_estado` → `commit()`; ante cualquier error, `rollback()`.
2. El `costo_unitario` de cada línea se calcula al vender: `SELECT SUM(r.cantidad * i.costo_unitario) FROM receta r JOIN insumo i USING (id_insumo) WHERE r.id_producto = ?`. Igual para `costo_extra` de cada opción (`cantidad_insumo × costo_unitario`).
3. Tablero de Pedidos: `WHERE estado IN ('recibido','en_preparacion','listo') ORDER BY creado_en` (usa el índice `idx_pedido_cola`).
4. Los puntos se acreditan solos dentro de `sp_cambiar_estado_pedido` al pasar a Entregado; el cliente no puede sumarse puntos desde PHP.
5. El usuario `admin` se crea con un `seed.php` que hace `password_hash('adminX1473', PASSWORD_DEFAULT)` y lo inserta con rol Dueño.
6. La leche no va en la receta base: la aporta la opción de Leche elegida (entera, avena, deslactosada), así se descuenta el insumo correcto.
7. Un producto vendido no se borra (la FK lo impide): se marca `activo = 0`.
8. En MariaDB un CHECK no puede usar una columna con `ON DELETE SET NULL`; por eso "un pedido de app tiene cliente" se valida en PHP y no en un CHECK.

## Catálogo inicial

13 productos, 12 opciones y 17 insumos, con margen bruto de 57% (frappés) a 80% (matcha) en bebidas. Se carga con `sql/catalogo.sql` después del script de la base; se probó en MariaDB con un pedido real (latte mediano con avena y shot extra: B/. 4.60 por la bebida, 27 g de café descontados). Precios en dólares (B/.).

### Productos

| Producto | Categoría | Precio base | Opciones | Receta base | Costo base | Canjeable |
| --- | --- | --- | --- | --- | --- | --- |
| Espresso | Café caliente | 1.75 | Extras | 18 g café | 0.45 | Sí |
| Americano | Café caliente | 2.00 | Tamaño, Extras | 18 g café | 0.53 | Sí |
| Cappuccino | Café caliente | 2.75 | Tamaño, Leche, Extras | 18 g café | 0.77 | Sí |
| Latte | Café caliente | 2.75 | Tamaño, Leche, Extras | 18 g café | 0.77 | Sí |
| Mocha | Café caliente | 3.25 | Tamaño, Leche, Extras | 18 g café, 30 ml chocolate | 1.01 | Sí |
| Cold brew | Café frío | 3.25 | Tamaño frío, Extras | 120 ml cold brew | 0.84 | Sí |
| Iced latte | Café frío | 3.25 | Tamaño frío, Leche, Extras | 18 g café | 0.81 | Sí |
| Frappé de caramelo | Frappés | 4.00 | Tamaño frío, Leche, Extras | 18 g café, 40 g base, 30 ml caramelo, 20 g crema | 1.73 | No |
| Frappé mocha | Frappés | 4.00 | Tamaño frío, Leche, Extras | 18 g café, 40 g base, 30 ml chocolate, 20 g crema | 1.73 | No |
| Matcha latte | Matcha | 3.50 | Tamaño, Leche, Extras | 4 g matcha | 0.72 | Sí |
| Iced matcha latte | Matcha | 3.75 | Tamaño frío, Leche, Extras | 4 g matcha | 0.76 | Sí |
| Croissant | Repostería | 2.25 | — | 1 croissant | 0.90 | No |
| Brownie | Repostería | 2.50 | — | 1 brownie | 0.80 | No |

El precio base es el del tamaño más pequeño con leche entera. El costo base suma la receta, el vaso más pequeño y 200 ml de leche entera. Los frappés no son canjeables porque cuestan más del doble que un latte.

### Opciones

| Grupo | Opción | Precio extra | Consume | Incluida en canje |
| --- | --- | --- | --- | --- |
| Tamaño | Pequeño 8 oz | 0.00 | 1 vaso 8 oz | Sí |
| Tamaño | Mediano 12 oz | 0.50 | 1 vaso 12 oz | Sí |
| Tamaño | Grande 16 oz | 1.00 | 1 vaso 16 oz | No |
| Tamaño frío | Regular 16 oz | 0.00 | 1 vaso 16 oz | Sí |
| Tamaño frío | Grande 20 oz | 0.75 | 1 vaso 20 oz | No |
| Leche | Entera | 0.00 | 200 ml leche entera | Sí |
| Leche | Deslactosada | 0.25 | 200 ml deslactosada | Sí |
| Leche | Avena | 0.60 | 200 ml avena | No |
| Extras | Shot extra | 0.75 | 9 g café | No |
| Extras | Vainilla | 0.50 | 15 ml jarabe | No |
| Extras | Caramelo | 0.50 | 15 ml salsa | No |
| Extras | Crema batida | 0.50 | 20 g crema | No |

Simplificación aceptada: la receta y la leche no cambian con el tamaño; el tamaño solo cambia el precio y el vaso. Para el inventario de una cafetería pequeña la diferencia es mínima.

### Insumos

| Insumo | Unidad | Stock inicial | Mínimo | Costo unitario |
| --- | --- | --- | --- | --- |
| Café en grano | g | 5000 | 1000 | 0.025 (25.00 el kg) |
| Matcha | g | 500 | 100 | 0.10 (100.00 el kg) |
| Leche entera | ml | 20000 | 4000 | 0.0012 (1.20 el litro) |
| Leche deslactosada | ml | 8000 | 2000 | 0.0015 |
| Leche de avena | ml | 6000 | 2000 | 0.003 |
| Salsa de chocolate | ml | 2000 | 500 | 0.008 |
| Salsa de caramelo | ml | 2000 | 500 | 0.008 |
| Jarabe de vainilla | ml | 1000 | 250 | 0.01 |
| Base para frappé | g | 2000 | 500 | 0.012 |
| Crema batida | g | 1000 | 300 | 0.01 |
| Cold brew concentrado | ml | 4000 | 1000 | 0.006 |
| Vaso 8 / 12 / 16 / 20 oz | unidad | 200 / 300 / 300 / 200 | 50 cada uno | 0.08 / 0.10 / 0.12 / 0.14 |
| Croissant, Brownie | unidad | 24 / 20 | 6 / 5 | 0.90 / 0.80 |

Los costos son valores de prueba razonables, no cotizaciones reales.

```sql
-- sql/catalogo.sql — catálogo inicial de Bajareque (después de cafeteria.sql)
USE cafeteria;

INSERT INTO insumo (id_insumo, nombre, unidad, stock_actual, stock_minimo, costo_unitario) VALUES
  (1,  'Café en grano',         'g',      5000,  1000, 0.0250),
  (2,  'Matcha',                'g',       500,   100, 0.1000),
  (3,  'Leche entera',          'ml',    20000,  4000, 0.0012),
  (4,  'Leche deslactosada',    'ml',     8000,  2000, 0.0015),
  (5,  'Leche de avena',        'ml',     6000,  2000, 0.0030),
  (6,  'Salsa de chocolate',    'ml',     2000,   500, 0.0080),
  (7,  'Salsa de caramelo',     'ml',     2000,   500, 0.0080),
  (8,  'Jarabe de vainilla',    'ml',     1000,   250, 0.0100),
  (9,  'Base para frappé',      'g',      2000,   500, 0.0120),
  (10, 'Crema batida',          'g',      1000,   300, 0.0100),
  (11, 'Cold brew concentrado', 'ml',     4000,  1000, 0.0060),
  (12, 'Vaso 8 oz',             'unidad',  200,    50, 0.0800),
  (13, 'Vaso 12 oz',            'unidad',  300,    50, 0.1000),
  (14, 'Vaso 16 oz',            'unidad',  300,    50, 0.1200),
  (15, 'Vaso 20 oz',            'unidad',  200,    50, 0.1400),
  (16, 'Croissant',             'unidad',   24,     6, 0.9000),
  (17, 'Brownie',               'unidad',   20,     5, 0.8000);

-- categorias: 1 Café caliente, 2 Café frío, 3 Frappés, 4 Matcha, 5 Repostería
INSERT INTO producto (id_producto, id_categoria, nombre, descripcion, imagen, precio, requiere_preparacion, canjeable) VALUES
  (1,  1, 'Espresso',          'Shot doble de café de altura',              'espresso.webp', 1.75, 1, 1),
  (2,  1, 'Americano',         'Espresso con agua caliente',                'americano.webp', 2.00, 1, 1),
  (3,  1, 'Cappuccino',        'Espresso, leche y mucha espuma',            'cappuccino.webp', 2.75, 1, 1),
  (4,  1, 'Latte',             'Espresso con leche cremosa',                'latte.webp', 2.75, 1, 1),
  (5,  1, 'Mocha',             'Latte con chocolate',                       'mocha.webp', 3.25, 1, 1),
  (6,  2, 'Cold brew',         'Café infusionado en frío por 18 horas',     'cold-brew.webp', 3.25, 1, 1),
  (7,  2, 'Iced latte',        'Espresso, leche y hielo',                   'iced-latte.webp', 3.25, 1, 1),
  (8,  3, 'Frappé de caramelo','Café, leche, hielo y salsa de caramelo',    'frappe-caramelo.webp', 4.00, 1, 0),
  (9,  3, 'Frappé mocha',      'Café, leche, hielo y chocolate',            'frappe-mocha.webp', 4.00, 1, 0),
  (10, 4, 'Matcha latte',      'Matcha batido con leche caliente',          'matcha-latte.webp', 3.50, 1, 1),
  (11, 4, 'Iced matcha latte', 'Matcha y leche sobre hielo',                'iced-matcha-latte.webp', 3.75, 1, 1),
  (12, 5, 'Croissant',         'De mantequilla',                            'croissant.webp', 2.25, 0, 0),
  (13, 5, 'Brownie',           'De chocolate',                              'brownie.webp', 2.50, 0, 0);

-- Receta base: el vaso lo pone el tamaño y la leche la opción de Leche
INSERT INTO receta (id_producto, id_insumo, cantidad) VALUES
  (1, 1, 18), (2, 1, 18), (3, 1, 18), (4, 1, 18), (5, 1, 18), (5, 6, 30),
  (6, 11, 120), (7, 1, 18),
  (8, 1, 18), (8, 9, 40), (8, 7, 30), (8, 10, 20),
  (9, 1, 18), (9, 9, 40), (9, 6, 30), (9, 10, 20),
  (10, 2, 4), (11, 2, 4),
  (12, 16, 1), (13, 17, 1);

-- grupos: 1 Tamaño, 2 Tamaño frío, 3 Leche, 4 Extras
INSERT INTO opcion (id_opcion, id_grupo, nombre, precio_extra, id_insumo, cantidad_insumo, incluida_en_canje) VALUES
  (1,  1, 'Pequeño 8 oz',  0.00, 12,   1, 1),
  (2,  1, 'Mediano 12 oz', 0.50, 13,   1, 1),
  (3,  1, 'Grande 16 oz',  1.00, 14,   1, 0),
  (4,  2, 'Regular 16 oz', 0.00, 14,   1, 1),
  (5,  2, 'Grande 20 oz',  0.75, 15,   1, 0),
  (6,  3, 'Entera',        0.00,  3, 200, 1),
  (7,  3, 'Deslactosada',  0.25,  4, 200, 1),
  (8,  3, 'Avena',         0.60,  5, 200, 0),
  (9,  4, 'Shot extra',    0.75,  1,   9, 0),
  (10, 4, 'Vainilla',      0.50,  8,  15, 0),
  (11, 4, 'Caramelo',      0.50,  7,  15, 0),
  (12, 4, 'Crema batida',  0.50, 10,  20, 0);

INSERT INTO producto_grupo (id_producto, id_grupo) VALUES
  (1, 4),
  (2, 1), (2, 4),
  (3, 1), (3, 3), (3, 4), (4, 1), (4, 3), (4, 4), (5, 1), (5, 3), (5, 4),
  (6, 2), (6, 4),
  (7, 2), (7, 3), (7, 4),
  (8, 2), (8, 3), (8, 4), (9, 2), (9, 3), (9, 4),
  (10, 1), (10, 3), (10, 4),
  (11, 2), (11, 3), (11, 4);
```

## Mapa de navegación

Doce secciones de menú (más login y registro, que son públicas). Cada rol ve solo las suyas, y el servidor valida el rol en cada página.

| Sección | Contenido | Cliente | Cajero | Barista | Encargado | Dueño |
| --- | --- | --- | --- | --- | --- | --- |
| Menú | Catálogo con fotos, carrito, opciones, canje, entrega y pago simulado | Sí | — | — | — | — |
| Mis pedidos | Pedido activo con su estado en vivo e historial | Sí | — | — | — | — |
| Mis puntos | Saldo, tarjeta de 8 sellos y movimientos | Sí | — | — | — | — |
| Panel | Ventas, ganancia, ticket promedio, gráfica por día, top productos, caja vs app | — | — | — | — | Sí |
| Nueva venta | Productos en botones grandes, carrito, opciones, cliente, pago | — | Sí | — | — | Sí |
| Pedidos | Tablero en vivo con columnas Recibido, En preparación y Listo (etiqueta App, carro), e historial con filtros | — | Entregar, cancelar e historial propio | Empezar, listo y entregar | — | Sí |
| Productos | Productos, categorías, grupos de opciones y recetas | — | — | — | Sí | Sí |
| Inventario | Stock, alertas, entradas, ajustes, merma; costos solo para el Dueño | — | — | Solo ver | Sí | Sí |
| Recompensas | Productos canjeables y opciones incluidas en canje | — | — | — | — | Sí |
| Usuarios | Personal y clientes: crear personal, cambiar rol, desactivar, eliminar | — | — | — | — | Sí |
| Mi perfil | Datos personales, contraseña, idioma | Sí | Sí | Sí | Sí | Sí |

Barra superior fija en todas las páginas: logo, nombre de la sección, selector ES/EN, nombre y rol del usuario, botón Salir. Nueva venta ocupa toda la pantalla en tablet, con el menú plegado en un botón. Las demás secciones usan menú lateral en escritorio, lateral de solo íconos en tablet y menú hamburguesa en celular; en escritorio y tablet un botón de la barra oculta el menú lateral y la app lo recuerda. En celular las tablas se muestran como tarjetas apiladas.

## Estructura de carpetas

PHP sin framework, con la estructura de los laboratorios y el parcial: las páginas públicas en la raíz, las pantallas en `vistas/` y la lógica compartida en `vistas/php/`. Dentro de `vistas/` hay una carpeta por sección del menú, con sus pantallas y los archivos que reciben sus formularios (`*_post.php`), así la estructura coincide con el Mapa de navegación y cada integrante trabaja en su carpeta sin pisar a los demás.

```text
bajareque/
├── index.php              redirige a la pantalla de inicio según el rol
├── login.php
├── registro.php
├── assets/
│   ├── css/
│   │   ├── base.css       variables de la paleta, tipografía, botones
│   │   ├── layout.css     barra, menú, responsive
│   │   └── tablet.css     solo Nueva venta
│   ├── js/
│   │   ├── carrito.js     total en vivo
│   │   ├── menu.js        recuerda si el menú lateral está oculto
│   │   ├── panel.js       gráfica del Panel (Chart.js)
│   │   └── refresco.js    consulta vistas/api/ cada 10 s
│   └── img/
│       ├── logo/          logo.svg, logo-simbolo.svg, favicon.svg
│       ├── productos/     <slug>.webp generadas con Higgsfield
│       └── ui/            portada de login, estado vacío
├── idiomas/
│   ├── es.php
│   └── en.php
├── vistas/
│   ├── cliente/           Cliente
│   │   ├── menu.php
│   │   ├── carrito.php    entrega, pago simulado y canje
│   │   ├── seguir.php
│   │   ├── mis-pedidos.php
│   │   └── mis-puntos.php
│   ├── caja/
│   │   └── nueva-venta.php    Cajero (tablet)
│   ├── pedidos/
│   │   ├── index.php          tablero (Recibido, En preparación, Listo) e historial
│   │   ├── detalle.php
│   │   ├── cambiar_estado_post.php  solo POST; llama a sp_cambiar_estado_pedido
│   │   └── cancelar_post.php        solo POST
│   ├── productos/
│   │   ├── index.php
│   │   ├── editar.php
│   │   ├── categorias.php
│   │   ├── opciones.php
│   │   └── receta.php
│   ├── inventario/
│   │   ├── index.php          stock y alertas
│   │   └── movimiento.php     entrada, ajuste, merma
│   ├── recompensas/
│   │   └── index.php          productos canjeables y opciones incluidas
│   ├── usuarios/
│   │   ├── index.php
│   │   ├── crear.php
│   │   └── eliminar_post.php  solo POST; llama a sp_eliminar_usuario
│   ├── panel/
│   │   └── index.php          reportes del Dueño (sp_reporte_ventas)
│   ├── perfil/
│   │   └── index.php
│   ├── api/                   respuestas JSON para el refresco cada 10 s
│   │   ├── tablero.php
│   │   └── estado-pedido.php
│   └── php/                   lógica compartida por todas las pantallas
│       ├── config.php         constantes: PUNTOS_CANJE = 8, idioma por defecto, zona horaria
│       ├── db.php             conexión mysqli (único lugar con usuario y clave de la BD)
│       ├── auth.php           exige sesión; requiere_rol(['Cajero','Dueño'])
│       ├── funciones.php      e() para escapar, dinero(), t() para traducir
│       ├── pedidos.php        crear pedido, cambiar estado, catálogo
│       ├── header.php         barra superior: logo, ES/EN, usuario y rol, Salir
│       ├── menu.php           menú según el rol
│       ├── footer.php
│       ├── acceso.php         portada de login y registro
│       ├── idioma_post.php    guarda el idioma en sesión y en usuario.idioma
│       └── salir.php          cierra la sesión (solo POST)
├── sql/
│   ├── cafeteria.sql      export de phpMyAdmin para la entrega
│   ├── catalogo.sql       catálogo inicial (productos, opciones, insumos)
│   └── seed.php           crea admin / adminX1473 y datos de prueba
└── README.md              cómo instalar en XAMPP y usuarios de prueba
```

**Reglas**

- Toda página interna empieza con `require '../vistas/php/auth.php';` y, si aplica, `requiere_rol([...])`. Así se cumple que nada se navega sin sesión.
- Las acciones que cambian datos (cambiar estado, cancelar, eliminar) son archivos que solo aceptan POST y redirigen de vuelta; nunca se borra ni se cambia algo con un enlace GET.
- Los textos de pantalla salen de `t('clave')` y los archivos de `idiomas/`; nada de texto fijo en las páginas.
- `vistas/php/` y `sql/` llevan un `.htaccess` con `Require all denied` para que Apache no los sirva directo desde el navegador; en `vistas/php/` solo quedan abiertos `salir.php` e `idioma_post.php`, que reciben el formulario de la barra superior.
- La carpeta del proyecto completa, con `sql/cafeteria.sql`, es el zip de entrega que pide la guía.

## Paleta de colores

Decidido: base café cálida con **caramelo como color principal** (botones, pestaña activa, sellos de puntos) y matcha solo como acento (categoría Matcha y detalles). Con matcha como principal, los botones se confundían con el estado Listo. Más cinco colores fijos para los estados del pedido, que es lo que el barista lee de lejos. Todas las combinaciones de texto cumplen WCAG AA (contraste de 4.5:1 o más).

| Token | Hex | Uso | Contraste |
| --- | --- | --- | --- |
| espresso | #3B2A20 | Barra superior, menú lateral, títulos | 13.7:1 con texto blanco |
| caramelo | #A0592A | Botón principal (Cobrar, Guardar), enlaces, pestaña activa | 5.3:1 con texto blanco |
| matcha | #4F6F2F | Botón secundario, confirmaciones, categoría Matcha | 5.8:1 con texto blanco |
| crema | #FAF6F0 | Fondo general de la app | — |
| superficie | #FFFFFF | Tarjetas, tablas, modales | — |
| borde | #E6DDD2 | Bordes y separadores | — |
| texto | #2A211C | Texto principal | 14.6:1 sobre crema |
| texto-suave | #6B5E55 | Etiquetas, ayudas, fechas | 5.8:1 sobre crema |

**Estados del pedido** (siempre con texto o ícono, nunca solo color)

| Estado | Hex | Texto encima | Contraste |
| --- | --- | --- | --- |
| Recibido | #2F6390 | Blanco | 6.4:1 |
| En preparación | #E0A23A | #2A211C (oscuro) | 7.1:1 |
| Listo | #3E7A3A | Blanco | 5.2:1 |
| Entregado | #6F665F | Blanco | 5.6:1 |
| Cancelado | #B3261E | Blanco | 6.5:1 |

**Tipografía:** Nunito en toda la interfaz (Google Fonts, pesos 400 y 600). **Tema:** solo modo claro.

## Marca: nombre e imágenes

### Nombres propuestos

Decidido: **Bajareque**, la llovizna fina de Boquete, zona cafetalera de Panamá. Es único y muy panameño; el nombre no se traduce en la versión en inglés. Estas fueron las opciones evaluadas:

| Nombre | Idea | A favor | En contra |
| --- | --- | --- | --- |
| Ocho | La octava bebida es gratis | Amarra marca y fidelización; logo fácil | Genérico si se usa sin "Café" |
| Bajareque | La llovizna fina de Boquete, zona cafetalera de Panamá | Muy panameño y único | Difícil de pronunciar para quien no es de aquí |
| Grano & Hoja | Grano de café y hoja de matcha | Nombra las dos líneas del menú | Largo para un ícono de app |
| Altura | Café de altura de Chiriquí | Sugiere calidad y origen | Nombre común en cafeterías |
| Sello | Los sellos de la tarjeta de puntos | Corto, amarra con los puntos | Suena más a trámite que a café |

El nombre se mantiene aunque exista otro negocio igual: es un proyecto académico.

### Logo

Concepto elegido: **gota-grano**. Es una gota de llovizna cuya línea interior es la hendidura de un grano de café, con dos trazos cortos de llovizna en caramelo. Une el nombre y el producto en una sola forma, y se reconoce a 32 px. Se descartaron la taza con llovizna (muy común en cafeterías) y el volcán con nube (se pierde en tamaño pequeño).

| Aspecto | Regla |
| --- | --- |
| Nombre | "bajareque" en minúsculas, peso medio, misma tipografía de la interfaz |
| Versiones | Horizontal (símbolo + nombre) para la barra superior y el login; símbolo solo para ícono de app y favicon; monocromo crema sobre espresso o caramelo |
| Colores | Sobre crema: gota espresso #3B2A20, llovizna caramelo #A0592A. Ícono de app: fondo caramelo, gota crema, sin los trazos de llovizna |
| Tamaño mínimo | Símbolo de 24 px; por debajo de 48 px se quitan los trazos de llovizna |
| Archivos | `assets/img/logo.svg`, `logo-simbolo.svg`, `favicon.svg`, hechos en SVG (a mano o en Figma), no con IA |
| No usar | Sombras, degradados, contornos ni la gota en verde matcha |

Para explorar variantes en Higgsfield, usar el prompt de abajo y tomar el resultado solo como inspiración. La versión final se redibuja en SVG, porque la imagen generada no es un vector y no escala limpio.

```text
Minimal flat vector logo mark for a Panamanian specialty coffee shop called "bajareque" (the fine mountain drizzle of Boquete). A single raindrop shape whose inner curved line forms the center crease of a coffee bean, with two short diagonal drizzle strokes near the top right. Deep espresso brown #3B2A20 drop, caramel #A0592A drizzle strokes, warm cream #FAF6F0 background. Geometric, rounded, bold simple shapes that read at 32 px, generous negative space, centered, no text, no gradients, no shadows, no 3D, no mockup, square 1:1
```

Prompt negativo: `text, letters, gradient, shadow, 3d, photo, mockup, cup, mountain, multiple drops, complex details, outline only`.

### Lineamientos para generar imágenes

Todas las fotos se generan al inicio con el mismo estilo, para que el catálogo se vea como una sola sesión de fotos. La regla más importante: generar primero una imagen, escoger la mejor y usarla como referencia de estilo para todas las demás.

| Aspecto | Regla |
| --- | --- |
| Fondo | Crema cálido liso, sin textura (cercano a #F3EDE4), igual en todas |
| Ángulo | Tres cuartos, unos 30° desde arriba; producto centrado |
| Luz | Natural de ventana desde la izquierda, sombra suave hacia la derecha |
| Recipiente | Calientes: taza de cerámica blanca mate con plato. Fríos, frappés y matcha frío: vaso de vidrio transparente alto. Repostería: plato pequeño blanco mate |
| Props | Ninguno, o como máximo unos granos de café o una hoja; nunca personas, manos, texto ni logos |
| Color | Grado cálido y natural; el verde del matcha y el caramelo sin saturar |
| Formato | Productos 1:1 (generar a 1024 px, exportar a 800 × 800 WebP). Portada de login 4:5 para celular y 16:9 para escritorio |
| Archivos | `assets/img/productos/<slug>.webp`, el nombre se guarda en `producto.imagen` (por ejemplo `latte.webp`) |

Plantilla de prompt (en inglés, que suele funcionar mejor en estos modelos):

```text
Professional product photo of a {BEBIDA}, served in {RECIPIENTE}, centered on a plain warm cream seamless background, three-quarter view from about 30 degrees above, soft natural window light from the left, gentle shadow to the right, shallow depth of field, minimal editorial cafe style, warm natural color grade, no people, no hands, no text, no logos, square 1:1
```

Prompt negativo: `text, watermark, logo, hands, people, cluttered background, multiple cups, cartoon, illustration, oversaturated, harsh shadows`.

### Lista de imágenes a generar

| Imagen | Recipiente | Formato |
| --- | --- | --- |
| Espresso, Americano, Cappuccino, Latte, Mocha | Taza de cerámica con plato | 1:1 |
| Cold brew, Iced latte | Vaso de vidrio alto con hielo | 1:1 |
| Frappé de caramelo, Frappé mocha | Vaso de vidrio alto con crema batida | 1:1 |
| Matcha latte (caliente) | Taza de cerámica con plato | 1:1 |
| Iced matcha latte | Vaso de vidrio alto, capas verde y blanca | 1:1 |
| Croissant, Brownie | Plato pequeño blanco | 1:1 |
| Portada de login y registro | Barra de café con luz de mañana, sin personas | 4:5 y 16:9 |
| Estado vacío "Aún no tienes pedidos" | Taza vacía sobre el mismo fondo | 1:1 |

No generar con IA: el logo (mejor un logotipo vectorial simple), los íconos del menú ni los sellos de la tarjeta de puntos. Esos van en SVG para que se vean nítidos en cualquier tamaño.
