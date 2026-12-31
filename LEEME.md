# Liquidación por cambio de itinerario (Actividad 08, Caso 02)

## Instalación
Requiere PHP 8.1+ (pdo_mysql), MySQL o MariaDB y Composer.

    composer install
    copy config.ejemplo.php config.php      (Linux: cp)
    mysql -u root -p -e "source sql/esquema.sql"
    mysql -u root -p -e "source sql/semillas.sql"
    php -S localhost:8000 -t public

## Cuentas locales (contraseña: Prueba123)
operador, supervisor, supervisor2, auditor (Centro); supsur, audsur (Sur)

## Reinicio
Volver a ejecutar esquema.sql y semillas.sql.

## Pruebas
- P01: supervisor confirma la 101. P02 y P03: ejecutar antes pruebas/p02.sql o p03.sql.
- P04: supsur recibe 403; audsur no ve la 101; el autor (operador) no puede confirmar.
- P05: 'fallo_prueba' => true, confirmar, revisar con verificar.sql, volver a false y reenviar.
- P06: repetir el POST de P01 desde las herramientas del navegador.
- P07: supervisor y supervisor2 en dos navegadores con la 101 abierta.

## Decisiones
- El cargo se calcula fuera del recorrido de tramos (Propuesta::cargo).
- Al confirmar se vuelven a leer el precio del tramo y la cotización vigente.
- R3: el servicio recibe la interfaz Repositorio; en una prueba se sustituye por uno en memoria.
- Alternativa descartada: guardar el cargo en cada detalle, porque se duplicaba al sumar.

## Uso de IA
usé asistente de inteligencia artificial para verificar que estuviese bien los diagramas como tambien en ayuda en la documenta ci o n 
y en comprender la actividad