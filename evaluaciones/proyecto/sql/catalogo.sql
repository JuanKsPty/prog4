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
