# Control documental

[![Pruebas](https://github.com/A0livera/control-documental/actions/workflows/pruebas.yml/badge.svg)](https://github.com/A0livera/control-documental/actions/workflows/pruebas.yml)

Aplicación web sencilla para saber siempre cuál es la versión vigente de cada documento. Una persona redacta, otra aprueba y el resto consulta solo lo aprobado.

Es un proyecto de demostración: las personas y los documentos son ficticios.

**[Probar la demostración en línea](https://control-documental-kveo.onrender.com)** (puede tardar cerca de un minuto en abrir)

![Portada con un documento de muestra y los pasos borrador, en revisión y vigente](docs/capturas/portada.png)

## Qué hace

- Asigna a cada documento un código según su tipo, por ejemplo `PRO-001`.
- Guarda todas las versiones. Al aprobar una nueva, la anterior queda como reemplazada.
- Exige que otra persona revise cada versión: nadie aprueba la suya.
- Permite devolver una versión con un comentario para corregirla.
- Avisa en la lista cuando un documento lleva 12 meses sin revisarse.
- Retira los documentos que ya no se usan, sin borrar sus archivos.
- Anota quién hizo cada cambio y cuándo.
- Da a cada rol su propio inicio: un buscador para quien consulta, una mesa de trabajo para quien redacta y una bandeja para quien aprueba.
- Explica el proceso en una portada pública, donde el visitante lleva un documento de muestra hasta vigente.

## Un inicio para cada rol

**Lector.** Busca entre los documentos vigentes y los descarga.

![Inicio del lector, con un buscador y los documentos vigentes como hojas selladas](docs/capturas/lector.png)

**Autor.** Arrastra sus borradores a revisión y ve qué debe corregir.

![Inicio del autor, con tres columnas: borradores, en revisión y aprobados hace poco](docs/capturas/autor.png)

**Aprobador.** Lee, aprueba o devuelve, empezando por lo que lleva más tiempo esperando.

![Inicio del aprobador, con el documento pendiente y los botones para aprobarlo o devolverlo](docs/capturas/aprobador.png)

## Quién puede hacer qué

| Rol | Consulta lo vigente | Redacta | Aprueba, devuelve y retira |
| --- | --- | --- | --- |
| Lector | Sí | No | No |
| Autor | Sí | Sí | No |
| Aprobador | Sí | Sí | Sí, salvo aprobar sus propias versiones |

## Tecnologías

Laravel 13, PHP 8.4, Blade, Tailwind CSS 4, SQLite, PHPUnit y GitHub Actions.

## Cómo probarlo

Necesitas PHP 8.4, Composer y Node.js. Después:

```bash
git clone https://github.com/A0livera/control-documental.git
cd control-documental
composer setup
php artisan db:seed
php artisan serve
```

Abre <http://localhost:8000> y entra con una de estas cuentas. La contraseña de todas es `password`.

- `autor@example.com`
- `aprobador@example.com`
- `lector@example.com`

Para crear una cuenta propia:

```bash
php artisan usuario:crear
```

## Cómo está organizado

| Archivo | Qué contiene |
| --- | --- |
| [`app/Services/ControlDocumental.php`](app/Services/ControlDocumental.php) | Las reglas: crear, revisar, aprobar, devolver y retirar |
| [`app/Policies`](app/Policies) | Qué puede hacer cada rol |
| [`app/Enums/EstadoVersion.php`](app/Enums/EstadoVersion.php) | Los estados de una versión |
| [`config/documental.php`](config/documental.php) | Tipos de archivo, tamaño máximo y meses hasta la revisión |
| [`tests/Feature`](tests/Feature) | Las pruebas |

Los datos se guardan en `database/database.sqlite` y los archivos en `storage/app/private`, fuera de la carpeta pública. Para hacer una copia de seguridad hacen falta los dos.

## Pruebas

```bash
php artisan test
```

## Licencia

[MIT](LICENSE)
