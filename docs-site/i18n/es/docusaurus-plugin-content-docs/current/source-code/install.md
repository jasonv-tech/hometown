---
id: install
title: Instala la edición abierta
description: "De una máquina vacía a un portal funcionando, con una cuenta para el panel del equipo."
sidebar_position: 2
---

## Qué necesitas

- PHP 8.4 con las extensiones `pdo_mysql`, `intl`, `gd`, `zip`, `bcmath`, `exif` y `pcntl`
- Composer 2
- Node 26 y npm (la versión está en `.nvmrc`)
- MariaDB 11.4 o más nueva, con una base de datos vacía y un usuario que sea su dueño
- Redis, solo si lo quieres para la caché o la cola

## 1. El código y sus paquetes

```sh
git clone https://github.com/jasonv-tech/hometown.git
cd hometown
composer install
npm ci
```

## 2. Ajustes

```sh
cp .env.example .env
php artisan key:generate
```

Abre `.env` y pon por lo menos:

- `APP_URL`: la dirección que abrirás en el navegador, por ejemplo `http://127.0.0.1:8000`
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`: tu base de datos

Lo demás puede esperar. Cada servicio de fuera (correo, textos, pagos, Google, notificaciones) queda apagado hasta que
tenga su llave.

## 3. Tablas y datos de prueba

```sh
php artisan migrate --seed
```

Crea las tablas y llena los plugins propios de la tienda, las insignias y retos, y diez tarifas de mano de obra de
prueba para la calculadora. Tarda como un minuto.

## 4. Las páginas web

```sh
npm run build
```

Mientras cambias el frente, `npm run dev` lo vuelve a armar cada vez que guardas.

## 5. Arráncalo

```sh
php artisan serve
php artisan queue:work
php artisan schedule:work
```

Cada uno en su propia terminal. El primero sirve el sitio, el segundo manda los correos y corre el trabajo de fondo, y
el tercero corre los recordatorios y las tareas diarias.

Revisa la instalación:

```sh
php artisan community:doctor
```

Cada línea debe decir `ok`. Abre `http://127.0.0.1:8000/register`, elige **Pro** y crea una cuenta.

## 6. Tu cuenta del panel del equipo

```sh
php artisan staff:grant tu@ejemplo.com --role=super_admin --name=Tu
```

Manda un código para poner la contraseña. Con `MAIL_MAILER=log`, que viene por defecto, el correo queda en
`storage/logs/laravel.log` cuando corre `queue:work`. Ve a `/login`, elige **Forgot password**, escribe el código y
elige una contraseña. El panel está en `/dashboard/v2`. La primera vez pide una app de doble factor; para saltarla en tu
propia máquina, pon `TWO_FACTOR_ENFORCE=false`.

## 7. Correo

Para mandar correos de verdad, pon `MAIL_MAILER=smtp` con `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` y
`MAIL_FROM_ADDRESS`. `MAIL_SUPPORT_ADDRESS` es a donde llegan los mensajes de contacto y los avisos de profesionales
nuevos.

## Con Docker

`compose.yaml` corre el sitio, un trabajador de la cola, las tareas programadas, MariaDB y Redis:

```sh
cp .env.example .env
# En .env: DB_HOST=mariadb, DB_DATABASE=hometown, DB_USERNAME=hometown, DB_PASSWORD=hometown,
# REDIS_HOST=redis, APP_URL=http://localhost:8080
docker compose run --rm app php artisan key:generate --show   # pon la llave en .env como APP_KEY
docker compose up -d
docker compose exec app php artisan migrate --seed --force
```

El sitio queda en `http://localhost:8080`.

## Después

- Cotiza trabajos con la Estimate API de Hometown: [use-hometown-estimator.md](use-hometown-estimator.md)
- Contesta a los clientes con tu propio modelo: [bring-your-own-llm.md](bring-your-own-llm.md)
