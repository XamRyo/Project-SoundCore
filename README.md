# CoreSound: guía rápida con Docker

## Requisitos
Servidor Linux con Docker Engine y Compose. Coordinamos `database/schema.sql` y permisos MySQL con ASGBD. PHP se sirve con Apache, no con `file://`.

## Arranque
Desde la raíz del proyecto, creamos secretos únicos para `MYSQL_ROOT_PASSWORD` y `MYSQL_PASSWORD` y protegemos `.env`:

```bash
cp .env.example .env
openssl rand -hex 32
chmod 600 .env
```
Editamos `.env`; luego validamos y levantamos:

```bash
docker compose config --quiet
docker compose up -d --build
docker compose ps
```
Abrimos `http://127.0.0.1:8080/HTML/index.html`. Apache queda en localhost y MySQL sin puerto público. `database/schema.sql` se importa al crear un volumen vacío; coordinamos cambios posteriores con ASGBD.

## Primeras pruebas y admin
Registramos una cuenta y pulsamos `[ User ]`: sin sesión debe ir al login; con sesión muestra el perfil. Consultamos catálogo y logs:

```bash
curl http://127.0.0.1:8080/PHP/api/products.php
docker compose logs web db
docker compose exec web php /var/www/html/PHP/cli/make_admin.php correo@ejemplo.es
```
El último comando promueve a admin una cuenta registrada; lo ejecutamos solo con autorización.

## Copia y restauración
Guardamos la copia fuera del directorio público. Restauramos primero en pruebas:

```bash
umask 077
docker compose exec -T db sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > "coresound-$(date +%F).sql"
docker compose exec -T db sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < copia.sql
```
`docker compose down` conserva el volumen. **No ejecutamos `docker compose down -v`** si queremos conservar los datos.