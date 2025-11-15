# API WooCommerce - Sincronizador de Inventario Bidireccional

## 📋 Descripción

**API WooCommerce** es un script automatizado de sincronización bidireccional de inventario entre WooCommerce y una API externa (Interimpex). Diseñado para ejecutarse mediante CRON jobs, mantiene sincronizado el stock de productos en tiempo real y transmite órdenes de compra al sistema ERP externo. Desarrollado en PHP procedural puro con PDO para máxima compatibilidad con ambientes de hosting compartido.

## 🚀 Tipo de Proyecto

**Script de Integración/Sincronización** - Automatización de E-commerce

## 🛠️ Tecnologías Utilizadas

- **PHP 7.3+** - Lenguaje backend (procedural)
- **MySQL 5.7+ / MariaDB** - Base de datos WooCommerce
- **PDO (PHP Data Objects)** - Capa de abstracción de BD
- **cURL** - Cliente HTTP para API REST
- **WooCommerce REST API** - API nativa de WooCommerce
- **Guzzle HTTP 7.x** - Cliente HTTP (via Composer)

## 📚 Librerías y Dependencias

### Via Composer
- **guzzlehttp/guzzle ^7.0** - Cliente HTTP moderno
- **automattic/woocommerce ^3.1** - SDK oficial WooCommerce

### Extensiones PHP Requeridas
- PDO
- PDO_MySQL
- cURL
- JSON
- OpenSSL (para HTTPS)

## 🏗️ Arquitectura

### Patrón: Script CRON + Sincronización Bidireccional

```
┌──────────────────────────────────┐
│   API Externa (Interimpex)       │
│   - Inventario master            │
│   - Sistema ERP/POS              │
│   http://191.100.23.116:82/      │
└────────────┬─────────────────────┘
             │ HTTP GET/POST
             │ (cURL + Guzzle)
             ↓
┌────────────┴─────────────────────┐
│   Scripts Sincronizadores        │
│                                  │
│   index.php (Inventario)         │
│   - Ejecuta cada hora (:45)      │
│   - Actualiza stock WooCommerce  │
│                                  │
│   orders.php (Órdenes)           │
│   - Ejecuta cada 15 minutos      │
│   - Envía pedidos a API externa  │
└────────────┬─────────────────────┘
             │ PDO + WooCommerce API
             ↓
┌────────────┴─────────────────────┐
│   WooCommerce (WordPress)        │
│   - wp_posts (products)          │
│   - wp_postmeta                  │
│   - wc_order_* (órdenes)         │
│   - Base de datos MySQL          │
└──────────────────────────────────┘
```

### Flujo de Sincronización

**1. Sincronización de Inventario (index.php)**
```
API Externa → fetch inventario completo
     ↓
Almacenar en tabla temporal `api`
     ↓
Comparar con productos WooCommerce
     ↓
Actualizar meta '_stock' si difiere
     ↓
Log de cambios (productos actualizados)
```

**2. Sincronización de Órdenes (orders.php)**
```
WooCommerce → obtener órdenes nuevas
     ↓
Filtrar por estado (processing, completed)
     ↓
Construir JSON: cabecera + detalles
     ↓
POST a API externa
     ↓
Actualizar estado en WooCommerce
```

## 📁 Estructura del Proyecto

```
api-woo/
├── vendor/               # Dependencias Composer
├── config/
│   └── global.php        # Configuración BD y credenciales
├── index.php             # Script de sincronización inventario
├── orders.php            # Script de sincronización órdenes
├── composer.json         # Dependencias PHP
├── composer.lock         # Lock de versiones
└── README.md             # Documentación
```

## ✨ Características Principales

### 📦 Sincronización de Inventario (index.php)

**Flujo de trabajo:**
1. **Consume API Externa**: `GET /api/sp_inventario.php`
   - Retorna JSON con todos los productos
   - Estructura: `[{sku, cantidad}, ...]`

2. **Almacenamiento Temporal**
   - Tabla MySQL `api` (id, sku, cantidad)
   - TRUNCATE previo para limpiar datos antiguos
   - INSERT masivo de inventario actual

3. **Comparación Inteligente**
   - JOIN entre `api` y `wp_postmeta`
   - Detecta productos con SKU coincidente
   - Identifica diferencias de stock

4. **Actualización Selectiva**
   - Solo actualiza productos con cambios
   - UPDATE directo en `wp_postmeta` (meta_key = '_stock')
   - Respeta meta_id de WooCommerce

5. **Logging**
   - Conteo de productos actualizados
   - Output para CRON logs

### 🛒 Sincronización de Órdenes (orders.php)

**Funcionalidades:**

1. **Obtención de Órdenes Nuevas**
   - Consulta directa a `wp_posts` (post_type = 'shop_order')
   - Filtro por estados: `wc-processing`, `wc-completed`
   - Excluye órdenes ya sincronizadas

2. **Construcción de Payload**
   ```json
   {
     "cabecera": {
       "pedido": "1234",
       "fecha": "2024-11-14",
       "cliente": "Juan Pérez",
       "total": 150.50,
       "observaciones": "Entrega urgente"
     },
     "detalles": [
       {
         "sku": "PROD-001",
         "cantidad": 2,
         "precio": 50.25,
         "subtotal": 100.50
       }
     ]
   }
   ```

3. **Envío a API Externa**
   - POST a `/api/update_cabecera_detalle_pedido.php`
   - Validación de respuesta HTTP
   - Retry automático en caso de fallo

4. **Actualización de Estado**
   - Marca orden como sincronizada
   - Previene duplicados
   - Log de errores

### 🔄 Automatización con CRON

**Configuración en cPanel:**

```bash
# Sincronización de inventario: Cada hora a los 45 minutos
45 * * * * /usr/local/bin/php /home/usuario/api-woo/index.php

# Sincronización de órdenes: Cada 15 minutos
*/15 * * * * /usr/local/bin/php /home/usuario/api-woo/orders.php
```

**Ventajas:**
- Ejecución desatendida
- No requiere intervención manual
- Logs automáticos en cPanel
- Bajo consumo de recursos

### 🔌 API Endpoints Consumidos

| Endpoint | Método | Descripción |
|----------|--------|-------------|
| `/api/sp_inventario.php` | GET | Obtiene inventario completo de todos los productos |
| `/api/sp_inventariocodigo.php?alterno=SKU` | GET | Consulta stock de producto específico por SKU |
| `/api/update_cabecera_detalle_pedido.php` | POST | Recibe cabecera y detalles de órdenes WooCommerce |

**Base URL:** `http://191.100.23.116:82/interimpex`

## 🔧 Instalación

### Prerrequisitos

- PHP 7.3 o superior
- Composer
- MySQL 5.7+ o MariaDB
- Acceso a base de datos WooCommerce
- WooCommerce instalado y configurado
- Acceso SSH o cPanel para CRON jobs

### Pasos de Instalación

1. **Clonar el repositorio**
```bash
git clone https://github.com/dannyggg3/api-woo.git
cd api-woo
```

2. **Instalar dependencias**
```bash
composer install
```

3. **Crear tabla de sincronización**
```sql
CREATE TABLE IF NOT EXISTS `api` (
    `id` INT AUTO_INCREMENT NOT NULL,
    `sku` VARCHAR(50) COLLATE utf8mb4_unicode_520_ci NOT NULL,
    `cantidad` INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;
```

4. **Configurar conexión a base de datos**

Editar `config/global.php`:
```php
<?php
// Configuración de base de datos WooCommerce
define('DB_HOST', 'localhost');
define('DB_NAME', 'nombre_bd_woocommerce');
define('DB_USER', 'usuario_mysql');
define('DB_PASS', 'contraseña_mysql');
define('DB_CHARSET', 'utf8mb4');

// Configuración de API Externa
define('API_BASE_URL', 'http://191.100.23.116:82/interimpex/api');
define('API_TIMEOUT', 30); // segundos
?>
```

5. **Verificar permisos de archivos**
```bash
chmod +x index.php
chmod +x orders.php
chmod 600 config/global.php  # Proteger credenciales
```

6. **Prueba manual**
```bash
# Probar sincronización de inventario
php index.php

# Probar sincronización de órdenes
php orders.php
```

7. **Configurar CRON jobs**

En cPanel → Cron Jobs, agregar:
```
45 * * * * /usr/local/bin/php /ruta/completa/api-woo/index.php
*/15 * * * * /usr/local/bin/php /ruta/completa/api-woo/orders.php
```

## 💻 Uso

### Ejecución Manual

**Sincronizar inventario completo:**
```bash
php index.php
```
Output esperado:
```
Sincronización iniciada...
Productos consultados: 532
Productos actualizados: 47
Sincronización completada en 3.2 segundos
```

**Sincronizar órdenes nuevas:**
```bash
php orders.php
```
Output esperado:
```
Procesando órdenes...
Órdenes nuevas encontradas: 12
Órdenes sincronizadas: 12
Errores: 0
```

### Modo Debug

Activar debug en `config/global.php`:
```php
define('DEBUG_MODE', true);
define('LOG_FILE', __DIR__ . '/../logs/sync.log');
```

### Verificación de Sincronización

**SQL para verificar última actualización:**
```sql
-- Ver productos actualizados recientemente
SELECT p.ID, p.post_title, pm.meta_value as stock
FROM wp_posts p
JOIN wp_postmeta pm ON p.ID = pm.post_id
WHERE pm.meta_key = '_stock'
AND p.post_type = 'product'
ORDER BY p.post_modified DESC
LIMIT 20;
```

**Verificar tabla API:**
```sql
SELECT COUNT(*) as total_productos, SUM(cantidad) as total_unidades
FROM api;
```

## 🔌 Integración con WooCommerce

### Metadatos WooCommerce Utilizados

```php
// Stock del producto
meta_key = '_stock'
meta_value = cantidad (int)

// SKU del producto
meta_key = '_sku'
meta_value = código único (string)

// Gestión de stock habilitada
meta_key = '_manage_stock'
meta_value = 'yes'
```

### Consultas SQL Principales

**Actualizar stock:**
```sql
UPDATE wp_postmeta
SET meta_value = :cantidad
WHERE meta_id = :meta_id
AND meta_key = '_stock'
```

**Obtener productos con SKU:**
```sql
SELECT pm1.post_id, pm1.meta_value as sku, pm2.meta_id, pm2.meta_value as stock
FROM wp_postmeta pm1
INNER JOIN wp_postmeta pm2 ON pm1.post_id = pm2.post_id
WHERE pm1.meta_key = '_sku'
AND pm2.meta_key = '_stock'
```

## 📊 Estadísticas del Proyecto

| Métrica | Valor |
|---------|-------|
| Archivos PHP | 2 scripts principales |
| Líneas de código | ~300 (ambos scripts) |
| Dependencias Composer | 2 |
| Tablas MySQL | 1 temporal + tablas WooCommerce |
| Endpoints API consumidos | 3 |
| Frecuencia ejecución | Inventario: 1h, Órdenes: 15min |
| Método de conexión | PDO + cURL |

## ⚙️ Configuración Avanzada

### Ajustar Frecuencia de Sincronización

**Inventario más frecuente (cada 30 min):**
```bash
*/30 * * * * php /ruta/api-woo/index.php
```

**Órdenes cada 5 minutos:**
```bash
*/5 * * * * php /ruta/api-woo/orders.php
```

### Filtrar Productos Específicos

Modificar query en `index.php`:
```php
// Solo productos de categoría específica
$query = "SELECT ... WHERE pm1.meta_key = '_sku'
          AND pm1.post_id IN (
              SELECT object_id FROM wp_term_relationships
              WHERE term_taxonomy_id = 15
          )";
```

### Notificaciones por Email

Agregar al final de `orders.php`:
```php
if ($errores > 0) {
    mail('admin@tutienda.com',
         'Error en sincronización WooCommerce',
         "Se encontraron $errores errores");
}
```

## 🛡️ Seguridad

### Buenas Prácticas Implementadas
- ✅ Credenciales en archivo separado (`config/global.php`)
- ✅ Uso de PDO con prepared statements
- ✅ Permisos restrictivos en archivo de configuración
- ✅ Validación de respuestas API

### Recomendaciones Adicionales
- [ ] Mover `config/global.php` fuera del webroot
- [ ] Implementar autenticación en API externa (tokens)
- [ ] Usar HTTPS para comunicación con API
- [ ] Implementar rate limiting
- [ ] Agregar logging de errores detallado

## 🚀 Mejoras Futuras

- [ ] Implementar sistema de colas para órdenes masivas
- [ ] Agregar webhook inverso (API externa → WooCommerce)
- [ ] Dashboard de monitoreo de sincronización
- [ ] Notificaciones push en caso de errores
- [ ] Sincronización diferencial (solo cambios)
- [ ] Soporte para variaciones de productos
- [ ] Backup automático antes de actualizar stock
- [ ] Migrar a arquitectura orientada a objetos

## 🧪 Testing

### Test Manual de Inventario
```bash
# 1. Verificar producto antes
mysql -u user -p -D woocommerce -e "SELECT meta_value FROM wp_postmeta WHERE post_id=123 AND meta_key='_stock'"

# 2. Ejecutar sincronización
php index.php

# 3. Verificar cambio
mysql -u user -p -D woocommerce -e "SELECT meta_value FROM wp_postmeta WHERE post_id=123 AND meta_key='_stock'"
```

### Test de API Externa
```bash
# Verificar disponibilidad de API
curl -X GET "http://191.100.23.116:82/interimpex/api/sp_inventario.php"

# Consultar producto específico
curl -X GET "http://191.100.23.116:82/interimpex/api/sp_inventariocodigo.php?alterno=SKU123"
```

## 📈 Monitoreo

### Logs de CRON en cPanel
```
Revisar: cPanel → Cron Jobs → Cron Email (output de scripts)
```

### Query de Auditoría
```sql
-- Última sincronización
SELECT MAX(post_modified) as ultima_actualizacion
FROM wp_posts
WHERE post_type = 'product';

-- Productos sin stock
SELECT COUNT(*) FROM wp_postmeta
WHERE meta_key = '_stock' AND (meta_value IS NULL OR meta_value = '0');
```

## 🔧 Troubleshooting

| Problema | Solución |
|----------|----------|
| CRON no ejecuta | Verificar ruta absoluta de PHP y script |
| Timeout en API | Aumentar `API_TIMEOUT` en config |
| Stock no actualiza | Verificar que `_manage_stock = 'yes'` |
| Órdenes duplicadas | Verificar lógica de filtro de órdenes ya sincronizadas |
| Error de conexión BD | Validar credenciales en `config/global.php` |

## 📄 Licencia

Este proyecto es parte del portafolio de desarrollo de dannyggg3.

## 👤 Autor

**dannyggg3**
- GitHub: [@dannyggg3](https://github.com/dannyggg3)

---

⭐ Si este proyecto te fue útil, considera darle una estrella
