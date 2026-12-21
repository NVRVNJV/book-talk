=== Book Talk Fields (BTF) ===
Contributors: book-talk
Tags: custom-fields, books, comments, ratings, newsletter
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Campos para entradas, valoraciones por email confirmado y suscripciones para Book Talk.

== Description ==

BTF agrega Book author (book_author), Book chooser (book_chooser), Reason (reason) y Video debate (video_debate) al editor de entradas. El título, cuerpo e imagen destacada siguen siendo los campos nativos de WordPress. Funciona sin ACF y registra un grupo compatible si ACF está instalado.

Book Talk incluye y carga BTF automáticamente. Esta versión independiente permite conservar la gestión de campos y datos al cambiar de theme. El theme detecta el plugin activo y evita duplicarlo.

Los votos son uno por email confirmado y libro. La cookie firmada recuerda un voto, pero la deduplicación se aplica en la base de datos. Tener varios emails no equivale a verificar la identidad física de una persona.

El newsletter guarda direcciones con confirmación y baja; permite consultar y exportar confirmados en Herramientas > Book Talk Newsletter. Las campañas se envían desde un servicio de email elegido por el administrador.

== Installation ==

1. Subí book-talk-fields.zip desde Plugins > Añadir nuevo > Subir plugin.
2. Activá Book Talk Fields (BTF).
3. Completá los campos desde el editor de una entrada.
4. Configurá y comprobá el envío de correo de WordPress para las confirmaciones.

Las interfaces de comentarios y votos usan las plantillas del theme Book Talk. Este plugin no agrega esas plantillas a otros themes.

== Changelog ==

= 1.0.0 =
Campos nativos y puente ACF, YouTube seguro, votos verificados, respuestas de hasta cuatro niveles y newsletter.
