# Ampliem el Gaming Center

Aplicación PHP con PDO para gestionar salas, módulos, puestos de juego, usuarios, ocupaciones y reservas.

## Preparación local

1. Inicia Apache y MySQL/MariaDB desde WAMP.
2. En phpMyAdmin importa `sql/db_pj2_ampliem_gamingCenter.sql`. El script crea la base nueva `gaming_center_pj2`; no elimina `gaming_center_app` ni el dump PJ1.
3. Comprueba los datos de conexión en `config/conexion.php` si tu usuario o puerto de MySQL son distintos.
4. Abre `http://localhost/AntinoloEsteban_DAW2_PJ2_Ampliem_GamingCenter-main/` (si has cambiado el nombre de la carpeta, usa ese nombre en la URL).

Si ya tenías creada la base de datos, ejecuta en phpMyAdmin `sql/migracion_cancelar_reserva.sql` y `sql/migracion_panel_incidencias.sql` para actualizarla sin borrar datos.

## Usuarios de prueba

Todas las cuentas de prueba usan la contraseña `qweQWE123`. Al importar el SQL, las contraseñas de estas cuatro cuentas se restablecen a ese valor.

| Usuario | Rol |
| --- | --- |
| `admin` | Administrador |
| `nil` | Gamemaster |
| `ivan` | Gerente |
| `mantenimiento` | Personal de mantenimiento |

## Funcionalidades

- El administrador crea/edita/elimina usuarios, salas, módulos y puestos del inventario.
- Las salas pueden tener una imagen propia; los cambios se confirman con SweetAlert.
- Los filtros de administración e histórico se combinan cuando se selecciona más de un criterio.
- Gamemaster y gerente pueden ocupar módulos libres y crear reservas por fecha y franja.
- La pantalla de reservas permite consultar todas las reservas futuras; gamemasters gestionan las suyas y gerencia o administración pueden editar o cancelar cualquiera.
- Gerencia y administración tienen un panel con ocupación actual, reservas del día e incidencias abiertas.
- Gamemaster, gerente y administración pueden buscar módulos disponibles para una franja y reservarlos directamente.
- Todos los roles pueden registrar incidencias de puestos; mantenimiento y administración pueden marcarlas como resueltas.
- El enlace "Ejemplo CRUD" aparece en los menús de todos los roles; su página demuestra crear, leer, actualizar y eliminar salas, con escritura restringida a administración y mantenimiento.
- Los puestos libres se pueden asignar a módulos sin sesiones ni reservas activas; no se puede cambiar la capacidad de un módulo en uso o reservado.
- Mantenimiento puede retirar un puesto averiado y marcarlo reparado. Si el módulo está en uso o tiene reservas, no se puede retirar.
- El histórico conserva las ocupaciones si se elimina un usuario y muestra que la cuenta fue eliminada.

## Archivos de entrega

- Base de datos y [esquema relacional](sql/esquema_relacional.md): carpeta `sql/`.
- Revisión punto por punto del guion: [GUIA_REVISION_VIDEO.md](GUIA_REVISION_VIDEO.md).
- La grabación `.mp4` debe guardarse en `videoexposicio/` siguiendo el guion original. No se incluye una grabación porque debe mostrarte presentando el proyecto en una sola toma.

