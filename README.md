# ControlStock · Sistema de Gestión de Inventario

Aplicación web de control de stock desarrollada en **PHP nativo (8.2+)**, **MySQL / MariaDB** con **PDO**, y **Bootstrap 5.3**, organizada bajo un enfoque modular con separación de control/rutas, lógica compartida y vistas.

## Características principales

- **Autenticación y sesiones:** inicio y cierre de sesión con `password_verify()`, regeneración de ID de sesión (`session_regenerate_id(true)`), protección de rutas y tokens CSRF en formularios `POST`.
- **Panel principal (`dashboard`):** indicadores clave de inventario (productos activos, unidades en stock, valorización total y productos con reposición pendiente), gráficos por categoría con Chart.js y listado rápido de ítems bajo mínimo.
- **Gestión de productos (`products`):** alta, edición y eliminación de productos (`SKU`, nombre, categoría, precio, stock actual y stock mínimo), alerta visual para ítems con stock menor o igual al mínimo, acceso directo al historial de movimientos por producto, filtros (`q`, categoría, solo a reponer) y ordenamiento de columnas.
- **Entradas y salidas (`movements`):** registro de movimientos de `entrada` y `salida` dentro de una transacción con bloqueo de fila (`SELECT ... FOR UPDATE`) para evitar inconsistencias o salidas sin stock suficiente, más filtros por tipo/búsqueda y ordenamiento.
- **Informes y exportación (`reports` y `csv`):** tabla de valorización por producto con cálculo de total general, vista limpia para impresión/PDF (`@media print`) y exportación a CSV en UTF-8 (con BOM) respetando filtros y orden activos en productos.

## Estructura del proyecto

```text
Sistema-Gestion-Stock/
├── app.php                 # Conexión PDO, helpers (e, csrf, checkcsrf, auth, msg, go), layout (head, foot)
├── config.php              # Credenciales y configuración de base de datos (no subir con datos sensibles)
├── README.md
├── public/
│   ├── index.php           # Controlador frontal, acciones POST/GET, consultas y carga de vistas
│   └── assets/
│       └── css/
│           └── custom.css  # Paleta personalizada, layout flexbox del footer y estilos de impresión
└── views/
    ├── login.php           # Formulario de acceso
    ├── dashboard.php       # Métricas, gráficos y reposición pendiente
    ├── products.php        # Formulario CRUD, filtros, ordenamiento y tabla de productos
    ├── movements.php       # Registro de entradas/salidas, filtros, ordenamiento e historial
    └── reports.php         # Informe de valorización y acción de imprimir/exportar

Identidad visual
Color principal: #1e3a5f

Color de acento: #3b82f6

Color de fondo: #f5f7fa

Requisitos e instalación local (XAMPP)
Instalar XAMPP con PHP 8.2+ y MySQL / MariaDB habilitados.

Colocar el proyecto dentro de htdocs (por ejemplo: C:\xampp\htdocs\Sistema-Gestion-Stock).

Iniciar Apache y MySQL desde el panel de control de XAMPP.

Crear la base de datos en MySQL y configurar config.php con tus datos locales (host, name, user, pass).

Asegurarte de contar con las tablas necesarias (users, products, movements) y al menos un usuario con contraseña hasheada mediante password_hash().

Abrir en el navegador:

Plaintext
http://localhost/Sistema-Gestion-Stock/public/
Autoría
Desarrollado por Solange Blanc. Todos los derechos reservados.    