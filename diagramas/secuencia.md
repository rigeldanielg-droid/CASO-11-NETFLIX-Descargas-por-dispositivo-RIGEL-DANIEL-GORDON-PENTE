```mermaid
sequenceDiagram
  Supervisor->>Controlador: POST confirmar
  Controlador->>Servicio: operar()
  Servicio->>Repositorio: solicitud (permisos)
  Repositorio->>MySQL: BEGIN y SELECT FOR UPDATE
  Servicio->>Repositorio: envio, boleto, guardarVersion
  Servicio->>Repositorio: aplicarPrecios, guardarEnvio
  Repositorio->>MySQL: COMMIT o ROLLBACK
  Controlador-->>Supervisor: comprobante
```
