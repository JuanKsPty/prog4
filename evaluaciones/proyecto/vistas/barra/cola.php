<?php
// La Cola de preparación ahora es parte del tablero de Pedidos: los enlaces
// guardados y las tablets que tenían esta página abierta llegan allá
require __DIR__ . '/../php/auth.php';
redirigir('vistas/pedidos/index.php');
