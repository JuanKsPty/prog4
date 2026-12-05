# Decisiones tomadas durante la construcción

La especificación (`docs/especificacion.md`) es la fuente de verdad. Aquí se anota todo lo que no estaba definido y se decidió por cuenta propia, eligiendo lo más simple. Ninguna decisión de la especificación se cambió.

## Fase 0: base

1. **Ubicación del proyecto.** La carpeta `bajareque/` de la especificación es `evaluaciones/proyecto/` dentro del repositorio del curso, igual que la evaluación 2. Para entregar se comprime esa carpeta tal cual.
2. **Nombre del documento.** El archivo de requerimientos se renombró a `docs/especificacion.md` para que coincida con el nombre que usan las instrucciones del proyecto. El contenido no cambió.
3. **`sql/cafeteria.sql` y `sql/catalogo.sql`** se copiaron tal cual de los bloques SQL de la especificación (se extrajeron con un script para no transcribir a mano).
4. **Conexión a la base.** `config/db.php` es el único archivo con datos de conexión. Usa los valores de XAMPP (`localhost`, `root` sin clave, base `cafeteria`) y, si existen, las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`, que es como se configura en el servidor.
5. **Ruta base automática.** `config/app.php` calcula la URL base comparando la carpeta del proyecto con `DOCUMENT_ROOT`, así la app funciona igual en `http://localhost/bajareque/` (XAMPP), con `php -S` y en un dominio propio, sin editar nada.
6. **Zona horaria.** PHP usa `America/Panama` y cada conexión ejecuta `SET time_zone = '-05:00'`, para que `CURRENT_TIMESTAMP` de MySQL y las fechas de PHP coincidan (RNF-10).
7. **Archivo extra `includes/pedidos.php`.** La lógica para armar y registrar pedidos la usan Nueva venta, la app del cliente y el seed. En vez de repetirla se puso en un archivo compartido dentro de `includes/`, que ya está protegido con `Require all denied`. La lógica de inventario, estados, canje y puntos sigue en los procedimientos almacenados.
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
