# Integrador1

Aplicación Laravel para desarrollo local con Docker Compose.

## Requisitos

- Git
- Docker con Docker Compose v2
- Acceso al repositorio y, para una base inicial, al dump de datos del proyecto

## Primera ejecución en Bash

Cada colaborador que desarrolle localmente necesita su propio `.env` y sus propios contenedores. Desde una terminal Bash:

```bash
git clone https://github.com/fernandogarciarivera/Integrador1.git
cd Integrador1
cp src/.env.example src/.env
```

Edita `src/.env` y configura la conexión a MySQL de Docker (no uses los valores SQLite del ejemplo):

```dotenv
APP_NAME=Integrador1
APP_URL=http://localhost:8282
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=UtpIntegradorBuzzer
DB_USERNAME=usuario_local
DB_PASSWORD=contraseña_local
REDIS_HOST=redis
```

Reemplaza `usuario_local` y `contraseña_local` con las credenciales de desarrollo configuradas para MySQL en `docker-compose.yml` y `docker/mysql/init.sql`. No compartas ni subas `src/.env`.

Valida la configuración y levanta los servicios, incluyendo Vite para recarga en caliente:

```bash
docker compose config -q
docker compose --profile dev up -d --build
docker compose ps
```

En una instalación nueva, la base del contenedor está vacía. Importa el dump de desarrollo **solo en una base local nueva**: este archivo elimina y recrea tablas existentes.

```bash
docker compose exec -T mysql sh -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" UtpIntegradorBuzzer' \
  < db/schema/dump-UtpIntegradorBuzzer-202610230951.sql
```

Genera la clave de Laravel, aplica migraciones pendientes y crea el enlace de archivos públicos:

```bash
docker compose exec -T app php artisan key:generate
docker compose exec -T -u www-data app php artisan migrate --force
docker compose exec -T -u www-data app php artisan storage:link
```

Abre <http://localhost:8282>. El contenedor `app` instala dependencias y compila assets durante el primer arranque.

## Colaborar y actualizar

Cada persona trabaja en su rama y base local. Para actualizar una copia existente:

```bash
git pull --ff-only
docker compose --profile dev up -d --build
docker compose exec -T -u www-data app php artisan migrate --force
```

Para un cambio nuevo, crea una rama y publícala para revisión:

```bash
git switch -c feature/nombre-del-cambio
git add ruta/al/archivo
git commit -m "Describe el cambio"
git push -u origin feature/nombre-del-cambio
```

Para compartir una instancia de desarrollo en la red local, levántala en una sola computadora, configura `APP_URL=http://IP_DEL_HOST:8282` en `src/.env` y permite el puerto `8282` en su firewall. Los demás colaboradores abren `http://IP_DEL_HOST:8282`; no importes el dump nuevamente en una base compartida.

```bash
LAN_HOST_IP=IP_DEL_HOST docker compose --profile dev up -d --build
```

## Comandos frecuentes

```bash
# Suite de pruebas (ver "Pruebas automáticas": usa una base aparte)
docker compose exec -T -u www-data app php artisan test

# Ver logs
docker compose logs -f --tail=100 app nginx vite

# Detener servicios sin borrar la base ni archivos persistentes
docker compose down

# Volver a iniciar
docker compose --profile dev up -d
```

No uses `docker compose down -v` salvo que quieras eliminar los volúmenes locales, incluida la base de datos.

Para los pasos de instalación originales y comandos operativos adicionales, consulta [leeme.txt](./leeme.txt). La matriz de validación está en [QA-CASOS-DE-PRUEBA.md](./QA-CASOS-DE-PRUEBA.md).

## Flujo del sistema

1. **Caja** registra el pedido digitando el número de ticket (único por local) y se genera el QR que va en la boleta.
2. **Cocina** inicia la preparación y la marca como lista.
3. **Despacho** ve el pedido listo, pulsa **Notificar al cliente** y luego **Marcar como entregado**. Si el cliente no escuchó, puede pulsar **Volver a avisar**.
4. El **cliente** escanea el QR, abre su seguimiento y toca una sola vez **Activar aviso sonoro** (el navegador exige ese toque para permitir sonido). No ingresa ningún dato. Cuando despacho notifica, el celular reproduce una melodía, vibra y muestra "¡Tu pedido está listo!".
5. El **Dashboard** muestra pedidos, ventas, estados y tiempos promedio (preparación, reacción de despacho, espera de recojo y ciclo completo). Un gerente ve su local; un administrador, su empresa; el super admin, todo.

Notas del aviso sonoro:
- Funciona por HTTP en la red local: la página consulta el estado cada 3 segundos. Si el cliente bloquea la pantalla, el navegador puede pausar la página; por eso la página pide mantener la pantalla encendida (requiere HTTPS) y ofrece, como respaldo opcional, una notificación push del navegador.
- Web Push y "mantener pantalla encendida" solo funcionan con **HTTPS**. Para tenerlo sin certificados, usa el túnel de Cloudflare (abajo).

## Pruebas automáticas

Las pruebas corren sobre la base `UtpIntegradorBuzzer_test` y revierten lo que escriben. Nunca usan la base de desarrollo; si la base activa no termina en `_test`, se detienen.

```bash
# Una sola vez: crear la base de pruebas y cargar el esquema (en una instalación nueva ya se crea sola)
docker compose exec -T mysql mysql -uroot -p12345678 -e "CREATE DATABASE IF NOT EXISTS UtpIntegradorBuzzer_test CHARACTER SET utf8mb4; GRANT ALL ON UtpIntegradorBuzzer_test.* TO 'UtpIntegradorBuzzerBD'@'%'; FLUSH PRIVILEGES;"
docker compose exec -T mysql sh -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" UtpIntegradorBuzzer_test' < db/schema/dump-UtpIntegradorBuzzer-202610230951.sql
docker compose exec -T -u www-data -e DB_DATABASE=UtpIntegradorBuzzer_test app php artisan migrate --force

# Cada vez
docker compose exec -T -u www-data app php artisan test
```

## Acceso público con Cloudflare Tunnel (opcional)

```bash
docker compose --profile tunnel up -d cloudflared
docker logs UtpIntegrador-cloudflared --tail 20    # busca https://algo.trycloudflare.com
```

- Abre la aplicación **desde esa URL** (caja incluida): el QR de cada pedido usa el host con el que se abrió la caja.
- La URL gratuita cambia cada vez que se reinicia el túnel; los QR impresos con una URL anterior dejan de servir.
