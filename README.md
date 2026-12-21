# Book Talk · 1.0.0

Theme de WordPress para el club de lectura, con el diseño y las interacciones del wireframe. Incluye **Book Talk Fields (BTF)** y tipografías locales; ACF es opcional.

## Instalación

1. En **Apariencia → Temas → Añadir nuevo → Subir tema**, subí `book-talk.zip` y activá **Book Talk**.
2. BTF se carga automáticamente desde el theme. No hace falta instalar otro plugin para completar los libros, comentar o votar.
3. Configurá el envío de correo de WordPress con tu hosting o un servicio SMTP. Probá la recepción de los emails de confirmación antes de abrir las votaciones.
4. En **Ajustes → Lectura**, elegí **Tus últimas entradas** para mostrar el libro más reciente en la portada. Usá una entrada por libro/mes y la fecha de publicación para ordenarlos. Podés programar la próxima entrada con WordPress.
5. En **Ajustes → Comentarios**, habilitá los comentarios y elegí la moderación que prefieras. La lista usa hasta cuatro niveles y sigue aceptando respuestas al alcanzar el cuarto.
6. En **Apariencia → Personalizar → Book Talk**, podés cambiar el texto del navbar y del footer. Las fuentes, los colores y los headings resaltados ya están incluidos.

No se importan libros ni comentarios de ejemplo al activar el theme.

## Cargar un libro desde Entradas

En **Entradas → Añadir nueva** o al editar una entrada existente, completá el título y el contenido habituales, su imagen destacada y el bloque **Book Talk Fields (BTF)**. En el editor de bloques, ese bloque de campos aparece debajo del contenido.

| Elemento visible | Campo en WordPress |
| --- | --- |
| Tapa | Imagen destacada de la entrada |
| Título del libro | Título de la entrada |
| Autor | BTF **Book author** · `book_author` |
| `elegido por X` | Texto fijo + BTF **Book chooser** · `book_chooser` |
| Sinopsis | Contenido de la entrada |
| `¿Por qué lo elegí? Una introducción por X` | Texto fijo + el mismo `book_chooser` |
| Contenido de la introducción | BTF **Reason** · `reason`, editor con formato |
| Video debate | Título fijo + BTF **Video debate · YouTube** · `video_debate` |
| Promedio `X/5 estrellas` | Cálculo automático de votos confirmados con comentario aprobado |

El video acepta una URL de YouTube, un enlace `youtu.be` o un iframe de YouTube en el editor nativo BTF. Se conserva únicamente la URL del video y se genera un iframe seguro. Admite enlaces de videos normales, Shorts y transmisiones con ID de video. No admite otros proveedores ni código HTML arbitrario.

Si instalás **Advanced Custom Fields**, BTF registra automáticamente un grupo ACF con los mismos nombres y datos; no necesitás crear los campos a mano. En la interfaz ACF, el campo de video es de tipo oEmbed y recibe una URL de YouTube.

La sección **Lecturas Anteriores** muestra hasta seis entradas anteriores al libro mostrado, en dos columnas, con enlaces a cada lectura.

## Comentarios y estrellas

- Nombre y email son obligatorios para visitantes. Las cuentas de WordPress usan su nombre y email registrados.
- La valoración es opcional, de una a cinco estrellas. Se puede seguir comentando sin emitir otro voto.
- El primer voto requiere confirmación del email. Esto también se aplica a los usuarios que iniciaron sesión. Abrir el enlace muestra una pantalla; el botón **Confirmar mi voto** completa la confirmación. El enlace dura 48 horas y se usa una sola vez.
- Hay una sola valoración por **email y libro**, normalizando mayúsculas y espacios. Cambiar el nombre o borrar la cookie no genera otro voto para el mismo email.
- Una cookie firmada y HttpOnly recuerda la identidad del voto durante un año. Guarda un identificador HMAC, no el email en texto plano. La restricción definitiva se aplica en la base de datos con un índice único.
- Se puede actualizar la valoración con el mismo email. Con la cookie válida, el cambio queda confirmado; sin ella, se solicita otra confirmación y se conserva el voto anterior hasta confirmarla.
- El email se guarda privadamente en el comentario de WordPress y no se muestra en la lista pública. El administrador puede consultarlo desde Comentarios.
- El promedio solo cuenta votos confirmados cuyo comentario esté aprobado. Pasar ese comentario a pendiente, spam o papelera, o borrarlo, lo excluye. Un cambio de valoración tampoco crea una segunda fila.
- Las respuestas mantienen la referencia a la persona respondida. A partir del cuarto nivel se guardan como comentarios del mismo cuarto nivel, sin seguir aumentando la sangría.

**Alcance de la validación:** se verifica el control de un email, no la identidad física de una persona. Alguien que controla varios emails y cambia de navegador puede votar con distintas direcciones. Una cookie no puede evitar eso. El theme no impone verificaciones de identidad ni servicios externos.

Los formularios usan los mecanismos de protección y moderación de WordPress. Si usás caché de página, excluí las pantallas de confirmación y los formularios o configurá una expiración menor que la de los nonces de WordPress. El promedio se actualiza desde un endpoint público sin mostrar emails.

## Newsletter

El CTA aparece encima del footer. Registra la dirección, pide confirmación por email y permite darse de baja con un enlace del email de bienvenida. Solo las direcciones confirmadas aparecen en la exportación.

En **Herramientas → Book Talk Newsletter**, podés consultar los registros y exportar los confirmados a CSV. BTF gestiona la lista y las confirmaciones; las campañas y el aviso de nuevas lecturas se envían desde el servicio de email que elijas usando esa lista. No hay un envío masivo automático al publicar una entrada.

BTF se integra con las herramientas nativas de WordPress para exportar y borrar datos personales. Desactivar el theme o el plugin no borra entradas, campos, votos ni suscriptores.

## Página Próximamente

Creá una página y seleccioná la plantilla **Próximamente · Book Talk**. Para usarla como portada temporal, elegila en **Ajustes → Lectura → Una página estática**. Para volver al club, seleccioná **Tus últimas entradas**.

La animación escribe y borra letra por letra, alternando estas cuatro versiones:

1. Próximamente · Instrument Sans.
2. Coming Soon · Chivo Mono.
3. Próximamente · Chivo Mono.
4. Coming Soon · Instrument Sans.

Incluye navbar y footer. Respeta la preferencia del sistema de reducir movimiento y pausa cuando la pestaña está oculta.

## Plugin BTF independiente, opcional

El ZIP `book-talk-fields.zip` permite instalar BTF desde **Plugins → Añadir nuevo → Subir plugin**. Sirve para conservar los campos y la gestión de datos aunque cambies de theme. Book Talk detecta esa versión activa y evita cargar dos copias. Podés instalarlo junto con el theme; no es necesario para usar Book Talk.

También podés copiar la carpeta `inc/book-talk-fields` del theme a `wp-content/plugins/book-talk-fields` y activar **Book Talk Fields (BTF)**. Al cambiar de theme, las plantillas visuales de Book Talk dejan de aplicarse; el plugin mantiene los datos, campos y endpoints.

## Archivos y requisitos

- WordPress 6.4 o posterior. PHP 7.4 o posterior.
- Plantillas PHP separadas, `style.css`, `assets/js/script.js` y `assets/js/coming-soon.js`.
- BTF: `inc/book-talk-fields/book-talk-fields.php` y sus módulos de campos, almacenamiento, votos y newsletter.
- Las fuentes Instrument Sans y Chivo Mono se sirven desde `assets/fonts`; sus licencias OFL están en esa carpeta.
- Theme y plugin: GPL-2.0-or-later. Conservá `LICENSE.txt` y las licencias de las fuentes al redistribuirlos.

La captura del theme es una vista de prueba; no incorpora ese libro como contenido de tu instalación.
