# Portal B2B — Cotizaciones, Órdenes de Compra y Cuentas Corporativas

Aplicación web desarrollada en **PHP 8 (PDO)**, **MySQL**, **Bootstrap 5** y **JavaScript** orientada a la gestión comercial y operativa B2B: cotizaciones multi-ítem, control de tasa de referencia, flujo de estados comerciales, registro de cobros/abonos y estado de cuenta por empresa.

## Funcionalidades principales
- **Cotizaciones B2B dinámicas:** creación de propuestas con múltiples ítems, cálculo automático en tiempo real, descuentos porcentuales y condiciones de pago.
- **Alta rápida de empresas cliente:** selección de empresas existentes o creación de una nueva empresa al momento de cotizar.
- **Tasa de referencia configurable:** conversión orientativa de USD a moneda secundaria editable desde el panel principal y congelada como referencia en cada cotización.
- **Ciclo comercial y cuentas por cobrar:** seguimiento por estados (*Borrador*, *Enviada*, *Aprobada*, *Orden Generada*, *Cobrada*), registro de abonos y vista consolidada de saldos por empresa.
- **Vista imprimible / PDF:** formato limpio listo para imprimir o guardar como PDF desde el navegador.

## Demo en vivo
- **URL:** [http://juanvivas92.rf.gd/b2b/login.php](http://juanvivas92.rf.gd/b2b/login.php)
- Cuenta con botón de **Acceso Demo con 1 Clic** para pruebas rápidas.

## Instalación local
1. Crea una base de datos en MySQL (por ejemplo `b2b_quotes_orders`).
2. Importa el script `sql/database.sql`.
3. Configura tus credenciales en `config/db.php`.
4. Sirve la carpeta del proyecto en tu servidor local (Apache/PHP 8+) y abre `login.php`.
