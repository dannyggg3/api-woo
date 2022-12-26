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

## CREAR TABLA PARA SINCRONIZADOR CON API QUE TRAE TODOS LOS PRODUCTOS

CREATE TABLE IF NOT EXISTS `api` (
    `id` int(11) NOT NULL,
    `sku` varchar(50) COLLATE utf8mb4_unicode_520_ci NOT NULL,
    `cantidad` int(11) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
ALTER TABLE `api`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `api`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;
