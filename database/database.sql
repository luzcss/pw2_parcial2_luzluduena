CREATE DATABASE IF NOT EXISTS `parcial_web`
DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `parcial_web`;


CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `rol` ENUM('usuario', 'admin') NOT NULL DEFAULT 'usuario',
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS `categorias` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(80) NOT NULL UNIQUE,
  `activo` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `productos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `categoria_id` INT NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `descripcion` TEXT NOT NULL,
  `precio` DECIMAL(10,2) NOT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `imagen` VARCHAR(255) NOT NULL DEFAULT 'img/default.jpg',
  `imagen_hover` VARCHAR(255) DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_producto_categoria`
    FOREIGN KEY (`categoria_id`) REFERENCES `categorias`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pedidos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `total` DECIMAL(10,2) NOT NULL,
  `estado` ENUM('Pendiente', 'En preparación', 'Enviado', 'Entregado', 'Cancelado') NOT NULL DEFAULT 'Pendiente',
  `fecha_pedido` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pedido_usuario`
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS `detalle_pedido` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pedido_id` INT NOT NULL,
  `producto_id` INT NOT NULL,
  `cantidad` INT NOT NULL,
  `precio_unitario` DECIMAL(10,2) NOT NULL,
  CONSTRAINT `fk_detalle_pedido`
    FOREIGN KEY (`pedido_id`) REFERENCES `pedidos`(`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_detalle_producto`
    FOREIGN KEY (`producto_id`) REFERENCES `productos`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO `usuarios` (`nombre`, `email`, `password`, `rol`, `activo`) VALUES
('Luz Ludueña', 'luz@example.com', '$2y$10$e84W/32lE..5kP/wGg8eEe4uXzK/0y4G7/Q0J.15.qjH2x3L7H.4W', 'admin', 1),
('Juan Perez', 'juan@example.com', '$2y$10$e84W/32lE..5kP/wGg8eEe4uXzK/0y4G7/Q0J.15.qjH2x3L7H.4W', 'usuario', 1),
('Maria Gomez', 'maria@example.com', '$2y$10$e84W/32lE..5kP/wGg8eEe4uXzK/0y4G7/Q0J.15.qjH2x3L7H.4W', 'usuario', 1),
('Carlos Rodriguez', 'carlos@example.com', '$2y$10$e84W/32lE..5kP/wGg8eEe4uXzK/0y4G7/Q0J.15.qjH2x3L7H.4W', 'usuario', 1),
('Ana Fernandez', 'ana@example.com', '$2y$10$e84W/32lE..5kP/wGg8eEe4uXzK/0y4G7/Q0J.15.qjH2x3L7H.4W', 'usuario', 1),
('Lucas Lopez', 'lucas@example.com', '$2y$10$e84W/32lE..5kP/wGg8eEe4uXzK/0y4G7/Q0J.15.qjH2x3L7H.4W', 'usuario', 1),
('Sofia Martinez', 'sofia@example.com', '$2y$10$e84W/32lE..5kP/wGg8eEe4uXzK/0y4G7/Q0J.15.qjH2x3L7H.4W', 'usuario', 1),
('Diego Sanchez', 'diego@example.com', '$2y$10$e84W/32lE..5kP/wGg8eEe4uXzK/0y4G7/Q0J.15.qjH2x3L7H.4W', 'usuario', 0);

INSERT INTO `categorias` (`nombre`) VALUES
('Urbanas'),
('Running'),
('Retro'),
('Basketball');

INSERT INTO `productos` (`categoria_id`, `nombre`, `descripcion`, `precio`, `stock`, `imagen`, `imagen_hover`) VALUES
(1, 'Adidas Wales Bonner', 'Edición especial con detalles premium.', 145000.00, 10, 'img/descarga (7).jpg', 'img/descarga (8).jpg'),
(3, 'Puma Suede Mid', 'Estilo retro con plataforma oculta.', 112000.00, 12, 'img/descarga (6).jpg', 'img/descarga (5).jpg'),
(1, 'Adidas Samba Lace Green', 'Diseño clásico renovado con encaje verde.', 135000.00, 8, 'img/green.jpg', 'img/green.jpg'),
(1, 'Alohas Suede Sneakers', 'Zapatillas de gamuza con detalles rústicos.', 128000.00, 9, 'img/descarga (9).jpg', 'img/descarga (10).jpg'),
(3, 'Birkenstock Boston Suede', 'Zuecos de gamuza super cómodos.', 155000.00, 6, 'img/zandalias.jpg', 'img/Boston Birkenstock.jpg'),
(2, 'Nike Cortez Vintage', 'El clásico de running reinventado para la calle.', 142000.00, 11, 'img/descarga (4).jpg', 'img/descarga (4).jpg');