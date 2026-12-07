# Caso 03 · Salidas de almacén

**Michael Sosa**  
Taller de Programación Web · Guía 23

Proyecto en PHP 8.1+ con PDO y MySQL/MariaDB. Incluye una demostración de salida completa y rechazo por falta de stock.

## Inicio rápido en Laragon

1. Extrae la carpeta `Sosa_Michael_Caso03` en `C:\laragon\www`.
2. En Laragon, pulsa **Start All**, abre **Terminal** y entra a la carpeta:

   ```bat
   cd /d C:\laragon\www\Sosa_Michael_Caso03
   mysql --default-character-set=utf8mb4 -u root
   ```

   Si MySQL requiere contraseña, añade `-p`. Si tu cliente se llama `mariadb`, usa ese nombre en el comando.

3. En el indicador de MySQL o MariaDB, importa el SQL una vez en una instalación limpia:

   ```sql
   SOURCE sql/01_instalar.sql;
   SELECT DATABASE();
   SHOW TABLES;
   EXIT;
   ```

4. En la terminal de Laragon inicia PHP:

   ```bat
   php -S 127.0.0.1:8033 -t public
   ```

   Abre [http://127.0.0.1:8033](http://127.0.0.1:8033). Si usas otro puerto de base de datos, usuario o contraseña, copia `app/conexion.ejemplo.php` como `app/conexion.local.php` y ajusta los valores.

## Cuentas ficticias

Contraseña de demostración para las tres cuentas: `Almacen03Demo!`

| Usuario | Permisos |
|---|---|
| `solicitante` | Crea pedidos y consulta sus propios registros. |
| `almacenero` | Consulta pedidos y existencias, confirma salidas y revisa el kardex. |
| `solicitante2` | Segunda cuenta para comprobar la separación de pedidos. |

## Resultado esperado

- Inicio: `C-01` con 8 cuadernos y `CT-04` con 2 cintas.
- Primer pedido: 3 cuadernos y 2 cintas. Al confirmar, quedan 5 cuadernos y 0 cintas.
- Segundo pedido: 1 cuaderno y 1 cinta. Al confirmar, se muestra el rechazo por stock insuficiente de `CT-04`. El pedido sigue pendiente, el kardex conserva solo las salidas del primer pedido y los saldos quedan en 5 y 0.

PHP verifica el rol y la propiedad del pedido. La confirmación bloquea el pedido y los insumos en un orden fijo, valida todos los saldos y guarda los descuentos, el kardex y el estado dentro de una transacción. Así se impiden las salidas parciales y la confirmación duplicada.

La [guía en PDF](Guia_Caso03_Michael_Sosa.pdf) indica cuándo tomar las capturas, cómo publicarlas con el código y qué adjuntar al entregar. Completa `Enlace_Git.txt` con la URL real del repositorio después de publicarlo.
