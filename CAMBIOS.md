# CAMBIOS (versión funcional v2)

## Flujo
Caja: "Nuevo pedido" -> el N° de ticket es AUTOMÁTICO (empieza en 1 cada día y sube de 1 en 1 por local; al día siguiente vuelve a 1).
Cocina: solo 2 botones sin ventanas de confirmación: "Recibir pedido" y "Listo". Con cronómetro por pedido.
Despacho: "Notificar al cliente" -> el celular del cliente suena solo (página del QR, sin pedir datos) -> "Entregado".
Cliente (QR): reloj en vivo, barra de progreso vs tiempo estimado, etapas con hora, botón "Activar sonido" (se toca una vez) y "Probar sonido".

## Aviso al cliente
Cuando cocina marca "Listo" el cliente NO recibe aviso: su página dice "Ya casi: preparando tu entrega" y no suena. El sonido, la vibración y la pantalla "¡Tu pedido está listo!" salen solo cuando despacho pulsa "Notificar al cliente".

## Dashboard (por niveles)
- SUPER_ADMIN: empresas -> clic en una empresa -> sus locales (comparación) -> clic en un local.
- ADMIN: entra a su empresa y compara sus locales. GERENTE: entra al detalle de su local.
- Historial del personal (por local): cuántos pedidos registró, recibió, dejó listos y entregó cada trabajador, su tiempo promedio en cocina y una bitácora de los últimos movimientos.
- Métricas: pedidos, ventas, ticket promedio, tiempo de espera, en cocina, de despacho, total; gráficos por hora/día, estados, top productos. Filtro Hoy / 7 días / 30 días.

## Elegir otro día en el dashboard
Botones Hoy / 7 días / 30 días / Ayer y un selector "Otro día" para ver cualquier fecha pasada. El título muestra qué día se está viendo. Mañana "Hoy" mostrará el día de mañana; el de hoy queda en "Ayer" o en "Otro día".

## Empresas y Locales integrados (super admin)
Empresa contratada -> "Ver locales (n)" -> lista de locales de esa empresa (con "Dashboard" y "Personal" por local). El menú del super admin ya no muestra Trabajadores: el personal se administra desde cada local (Locales -> Personal).

## Locales
Cada local recibe un código automático (LOC-001...) si no se le escribe uno (migración 000005 rellena los vacíos). El token POS ya no se muestra abierto en la lista: se despliega con "Token POS (mostrar)".

## Personal por local
GERENTE/ADMIN administran el personal de su local (crear, editar, activar/desactivar, restablecer contraseña). Local es obligatorio para GERENTE/CAJA/COCINA/DESPACHO.
Usuarios nuevos: contraseña inicial 12345678, deben cambiarla y luego entran a su pantalla.

## Accesos
CAJA -> /caja, COCINA -> /cocina, DESPACHO -> /despacho, GERENTE/ADMIN/SUPER_ADMIN -> /dashboard.
Usuario POS o sin trabajador activo: mensaje claro (no hay bucle 403).

## Actualizar (sobre Integrador1_prueba)
1. Descomprimir encima: tar -xf Integrador1_funcional.zip -C Integrador1_prueba   (NO tocar .env, src\.env, docker\mysql\my.cnf)
2. docker compose -p integrador1 exec -T app php artisan migrate --force
3. docker compose -p integrador1 exec -T app php artisan optimize:clear
4. (si falta) docker compose -p integrador1 exec -T app php artisan storage:link
5. Cerrar sesión y volver a entrar (o: docker compose -p integrador1 exec -T redis redis-cli FLUSHALL)
Migraciones nuevas: 2026_12_03_000003 (ticket diario), 000004 (permisos de formularios) y 000005 (código de locales).

## Pruebas (BD aparte UtpIntegradorBuzzer_test; ver README) — 63 tests pasan.

## Notas
- Sonido: el cliente toca una vez "Activar sonido". Con pantalla bloqueada el navegador puede pausar la página; Push requiere HTTPS y VAPID.
- No se probó sonido en celular real. Iconos/QR requieren internet y storage:link.
- Nada fue commiteado ni subido.
