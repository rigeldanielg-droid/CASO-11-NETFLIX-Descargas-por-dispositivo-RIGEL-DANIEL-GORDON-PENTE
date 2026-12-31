```mermaid
classDiagram
  Boleto "1" --> "1..*" Tramo
  Tramo "1" --> "0..*" Cotizacion
  Solicitud "1" *-- "1..*" Version
  Propuesta "1" *-- "1..*" Detalle
  Servicio ..> Repositorio
  Repositorio <|.. RepositorioPdo
  Reporte <|-- ReporteHtml
  Reporte <|-- ReporteCsv
```
