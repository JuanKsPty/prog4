<?php
// La Cola de preparación se unió al tablero de Pedidos (vistas/api/tablero.php).
// Una pestaña que aún tenga abierta la Cola vieja recibe 401, su JavaScript
// recarga la página y vistas/barra/cola.php la manda a Pedidos.
http_response_code(401);
header('Cache-Control: no-store');
