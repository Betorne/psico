# PsicoEval
<img width="932" height="442" alt="{8ECA1A01-30FC-4C5D-BBD1-5A4CF290E78F}" src="https://github.com/user-attachments/assets/1b115818-43e8-4eed-a1e0-f1deb3dd503d" />

Plataforma web hecha con **Laravel** para gestionar **evaluaciones psicológicas y psicotécnicas** de trabajadores, organizadas por empresa. Permite generar evaluaciones, configurar baterías de pruebas, registrar resultados y emitir informes firmados por el psicólogo responsable.

> Estado: en desarrollo.

## Características

- **Panel de control** con resumen de empresas activas, trabajadores registrados, evaluaciones por completar y completadas.
- **Empresas**: alta y gestión de las organizaciones clientes, con su actividad (trabajadores y evaluaciones completadas).
- **Trabajadores**: personal registrado por empresa.
- **Evaluaciones**: generación de evaluaciones con código único (por ejemplo `EVL-2026-0010`), seguimiento de estado (pendiente, en proceso, completada), historial y resultados.
- **Tipos de evaluación**: catálogo de pruebas disponibles.
- **Agrupaciones**: baterías que combinan varias pruebas para un mismo proceso.
- **Psicólogo y firma**: datos del profesional responsable y su firma para los informes.

## Requisitos

- Windows 10 o superior con [Laravel Herd](https://herd.laravel.com)
- PHP 8.2 o superior (incluido en Herd)
- Composer
- Node.js y npm
- Base de datos compatible con Laravel (SQLite, MySQL o PostgreSQL)

## Instalación

```bash
# 1. Clonar el repositorio
git clone https://github.com/Betorne/psico.git
cd psico

# 2. Instalar dependencias
composer install
npm install

# 3. Configurar el entorno
copy .env.example .env
php artisan key:generate

# 4. Crear las tablas y datos iniciales
php artisan migrate --seed

# 5. Compilar los assets
npm run build
```

Con Herd, coloca la carpeta del proyecto dentro de un directorio vinculado (o ejecuta `herd link psico`) y abre:

```
http://psico.test
```

Para desarrollo con recarga automática de estilos y scripts:

```bash
npm run dev
```

## Configuración

Edita el archivo `.env` con los datos de tu entorno:

```env
APP_NAME=PsicoEval
APP_URL=http://psico.test

DB_CONNECTION=sqlite
# o bien MySQL:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=psico
# DB_USERNAME=root
# DB_PASSWORD=
```

## Acceso inicial

Si ejecutas los seeders, se crea un usuario administrador de prueba. Consulta `database/seeders` para ver sus credenciales y **cámbialas antes de usar el sistema en producción**.

## Estructura de módulos

| Módulo | Ruta | Descripción |
|---|---|---|
| Dashboard | `/dashboard` | Resumen general del sistema |
| Empresas | `/companies` | Gestión de organizaciones y sus trabajadores |
| Evaluaciones | `/evaluations` | Generación, historial y resultados |
| Tipos de evaluación | `/evaluation-types` | Catálogo de pruebas |
| Agrupaciones | `/groupings` | Baterías de pruebas |
| Psicólogo y firma | `/psychologist` | Datos y firma del profesional |

> Ajusta las rutas según las definidas en `routes/web.php`.

## Pruebas

```bash
php artisan test
```

## Seguridad y privacidad

Este sistema maneja información personal y sensible de los evaluados. Recomendaciones:

- No subas el archivo `.env` al repositorio.
- Usa contraseñas robustas y cambia las credenciales de prueba.
- Restringe el acceso a resultados según el rol del usuario.
- Activa HTTPS y respaldos periódicos en producción.
- Cumple la normativa de protección de datos personales aplicable (por ejemplo, la Ley 19.628 y sus actualizaciones en Chile).

## Contribuir

1. Crea una rama a partir de `main`: `git checkout -b mi-cambio`
2. Haz tus cambios y confirma: `git commit -m "Descripción del cambio"`
3. Sube la rama: `git push origin mi-cambio`
4. Abre un Pull Request en GitHub.

## Licencia

Proyecto privado. Todos los derechos reservados. ru.bugueno@gmail.com
