# Update-inventory-WooCommerce
Actualiza el inventario de una tienda WooCommerce desde una API externa

## Instalación
Para instalar se requiere Composer, desde la línea de comandos.
```
composer install
```

## EDITAR LOS DATOS PARA LA CONEXION A LA BASE DE DATOS

config/global.php

## Ejecución desde la línea de comandos
```
php index.php
```

php orders.php

## Crear tabla para sincronizador con API que trae todos los productos
```
CREATE TABLE IF NOT EXISTS `api` (
    `id` INT AUTO_INCREMENT NOT NULL,
    `sku` VARCHAR(50) COLLATE utf8mb4_unicode_520_ci NOT NULL,
    `cantidad` INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
```

## APIs para sincronización

1. Obtener inventario de todos los productos: `http://191.100.23.116:82/interimpex/api/sp_inventario.php`
2. Obtener inventario de un solo producto: `http://191.100.23.116:82/interimpex/api/sp_inventariocodigo.php?alterno=SKU_PRODUCTO`
3. Enviar información de orden: `http://191.100.23.116:82/interimpex/api/update_cabecera_detalle_pedido.php`

## Ejecucion desde un CRON Job en cPanel
```
Minute	Hour	Day	Month	Weekday	Command
45	*	*	*	*	/usr/local/bin/php /home/special6/repositories/api-woo/index.php
*/15	*	*	*	*	/usr/local/bin/php /home/special6/repositories/api-woo/orders.php
```
