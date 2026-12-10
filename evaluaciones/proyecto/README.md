# Bajareque

Bajareque es la app web de una cafetería. El personal registra y prepara los pedidos, y los clientes piden desde su cuenta y juntan puntos: 8 puntos dan una bebida gratis. El Dueño ve ventas, costos, ganancias e inventario.

Es el proyecto semestral de Desarrollo Web. Está hecho en PHP 8 sin framework, MariaDB/MySQL, HTML5, CSS3 y JavaScript sin librerías. La única librería externa es Chart.js, desde CDN y solo en el Panel.

- **En línea:** <https://bajareque.prog4.juank.tech/>
- **Especificación (fuente de verdad):** [docs/especificacion.md](docs/especificacion.md)
- **Decisiones tomadas durante el desarrollo:** [docs/decisiones.md](docs/decisiones.md)

## Usuarios de prueba

| Usuario | Contraseña | Rol | Entra a |
| --- | --- | --- | --- |
| `admin` | `adminX1473` | Dueño | Panel |
| `encargado` | `encargadoX1473` | Encargado | Inventario |
| `cajero` | `cajeroX1473` | Cajero | Nueva venta |
| `barista` | `baristaX1473` | Barista | Pedidos |
| `cliente` | `clienteX1473` | Cliente | Menú (15 puntos) |
| `maria` | `mariaX1473` | Cliente | Menú (102 puntos, con historial) |

También se puede crear una cuenta de cliente nueva desde **Crear cuenta** en la pantalla de inicio de sesión.

## Instalación en XAMPP

Requisitos: XAMPP con PHP 8.1 o superior y MariaDB 10.4 o superior. Se probó con PHP 8.2 y MariaDB 10.4, las versiones de XAMPP.

1. Copia la carpeta del proyecto a `C:\xampp\htdocs\bajareque` en Windows o a `/Applications/XAMPP/htdocs/bajareque` en macOS.
2. En el panel de XAMPP, inicia **Apache** y **MySQL**.
3. Abre <http://localhost/phpmyadmin>, ve a **Importar** y elige `sql/bajareque_completo.sql`. El archivo crea la base `cafeteria` con todo listo: tablas, vistas, procedimientos almacenados, catálogo, usuarios de prueba y 120 pedidos de ejemplo.
4. Abre <http://localhost/bajareque/> e inicia sesión con un usuario de la tabla.

La conexión usa `root` sin contraseña en `localhost:3306`, como viene XAMPP. Si tu MySQL es distinto, cambia los valores por defecto en `vistas/php/db.php` o define las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`.

### Instalar la base desde cero

Para empezar sin pedidos de ejemplo, en lugar del paso 3:

1. En phpMyAdmin, importa `sql/cafeteria.sql`: crea la base, las tablas, las vistas y los procedimientos.
2. Importa `sql/catalogo.sql`: insumos, categorías, productos, opciones y recetas.
3. Desde una terminal, en la carpeta del proyecto, crea los usuarios de prueba:

   ```
   C:\xampp\php\php.exe sql\seed.php
   ```

   Con `--demo` también genera un mes de pedidos de ejemplo y la clienta `maria`.

## Qué hace cada rol

| Rol | Secciones |
| --- | --- |
| Cliente | Menú con fotos y carrito, recoger en caja o al carro, pago simulado, canje de puntos, Seguir pedido (se actualiza cada 10 s), Mis pedidos, Mis puntos |
| Cajero | Nueva venta (tablet), Pedidos: tablero en vivo para entregar y cancelar, y su historial |
| Barista | Pedidos: tablero en vivo (se actualiza cada 10 s) para empezar, marcar listo y entregar; Inventario (solo ver) |
| Encargado | Inventario: stock, alertas, entradas, ajustes y merma; Productos, categorías, opciones y recetas |
| Dueño | Todo lo anterior, más Panel de reportes, costos, Recompensas y Usuarios |

Todos los roles tienen Mi perfil y pueden cambiar entre español e inglés. En escritorio y tablet, el botón de la esquina superior izquierda oculta el menú lateral para dejarle todo el ancho al contenido; la app lo recuerda entre páginas.

## Estructura

La misma estructura de los laboratorios y el parcial, con una carpeta por sección dentro de `vistas/`:

```
index.php, login.php, registro.php   páginas públicas
assets/             css/, js/ e img/ (fotos de productos, logo y portada)
idiomas/            textos en español e inglés
vistas/
  cliente/          menú, carrito, seguir pedido, mis pedidos y mis puntos
  caja/             nueva venta (tablet)
  pedidos/          tablero (Recibido, En preparación, Listo), historial, detalle,
                    cambiar estado y cancelar
  productos/        productos, categorías, opciones y recetas
  inventario/       stock, alertas, entradas, ajustes y merma
  recompensas/      productos canjeables
  usuarios/         personal y clientes
  panel/            reportes del Dueño
  perfil/           datos, contraseña e idioma
  api/              JSON para el refresco del tablero y del seguimiento
  php/              lógica compartida: conexión, constantes, sesión y permisos,
                    encabezado, menú, funciones, lógica de pedidos, idioma y salir
sql/                cafeteria.sql, catalogo.sql, seed.php y la exportación completa
docs/               especificación y decisiones
```

Los archivos que solo reciben un formulario terminan en `_post.php` y están en la carpeta de su sección. `vistas/php/` y `sql/` tienen un `.htaccess` que bloquea el acceso desde el navegador; en `vistas/php/` solo se pueden abrir `salir.php` e `idioma_post.php`.

## Fotos y logo

Las fotos de los productos están en `assets/img/productos/` (800 × 800 WebP) y cada producto guarda el nombre de la suya, por ejemplo `latte.webp`. Si un archivo no existe, se muestra un dibujo con el nombre del producto; para cambiar una foto, reemplaza el archivo o cambia el nombre en **Productos → Editar**. La portada del login y la ilustración de estado vacío están en `assets/img/ui/`, y el logo, en SVG, en `assets/img/logo/`. Las fotos se generaron con IA siguiendo los lineamientos de la especificación; el logo se dibujó a mano en SVG.

## Despliegue

El `Dockerfile` y `docker/entrypoint.sh` solo sirven para el despliegue en Dokploy; XAMPP no los usa. La imagen usa PHP 8.2 con Apache. Al arrancar, espera a la base de datos y, si está vacía, carga `cafeteria.sql` y `catalogo.sql` y corre `sql/seed.php --demo`.
