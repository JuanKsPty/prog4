# Laboratorio 6: Pokémon Lab con base de datos

Programación IV, grupo 1SG131, Universidad Tecnológica de Panamá. Guía de Actividad N.° 12: acceso a base de datos en PHP.

Es el sitio del laboratorio 5 (idioma y visitas con cookies, colores con sesiones) con cuentas de usuario guardadas en MySQL:

- **Crear cuenta** (`vistas/registro.php`): guarda nombre, apellido, teléfono, usuario y contraseña en la tabla `usuarios`. La contraseña se cifra con `password_hash`.
- **Iniciar sesión** (`vistas/login.php`): busca el usuario en la tabla y compara la contraseña con `password_verify`.
- **Usuarios** (`vistas/usuarios.php`): lista las cuentas de la tabla, como el `consulta.php` de la guía. Solo se abre con la sesión iniciada.

La conexión usa las funciones de mysqli (`mysqli_connect`, `mysqli_prepare`, `mysqli_query`, `mysqli_fetch_assoc`...), como en la guía. Está en `vistas/php/bd.php`.

## Cómo abrirlo en XAMPP

1. Copia esta carpeta dentro de `C:\xampp\htdocs\`.
2. En el panel de XAMPP inicia **Apache** y **MySQL**.
3. Entra a <http://localhost/laboratorio6/>.

La base `pokemon_lab`, la tabla `usuarios` y el usuario de prueba se crean solos la primera vez que se usa la base. Si prefieres crearlos a mano, importa `sql/pokemon_lab.sql` desde phpMyAdmin.

Por defecto se conecta a `localhost` con el usuario `root` sin contraseña. Si tu MySQL usa otros datos, cámbialos en `vistas/php/config.php`.

### Usuario de prueba

| Usuario | Contraseña |
|---|---|
| `test` | `test` |

## En línea

<https://prog4.juank.tech/laboratorios/laboratorio6/>. En el servidor, los datos de conexión vienen de las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`.
