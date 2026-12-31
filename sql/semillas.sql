USE liquidacion;
INSERT INTO usuario VALUES (1,'operador','$2y$10$JUTSw3fN1rzirv54lZ0ST.9hYe.aS3wpmzVMH8mfzrd9JuicOlFPy','operador','Centro'),(2,'supervisor','$2y$10$JUTSw3fN1rzirv54lZ0ST.9hYe.aS3wpmzVMH8mfzrd9JuicOlFPy','supervisor','Centro'),
(3,'supsur','$2y$10$JUTSw3fN1rzirv54lZ0ST.9hYe.aS3wpmzVMH8mfzrd9JuicOlFPy','supervisor','Sur'),(4,'auditor','$2y$10$JUTSw3fN1rzirv54lZ0ST.9hYe.aS3wpmzVMH8mfzrd9JuicOlFPy','auditor','Centro'),(5,'audsur','$2y$10$JUTSw3fN1rzirv54lZ0ST.9hYe.aS3wpmzVMH8mfzrd9JuicOlFPy','auditor','Sur'),
(6,'supervisor2','$2y$10$JUTSw3fN1rzirv54lZ0ST.9hYe.aS3wpmzVMH8mfzrd9JuicOlFPy','supervisor','Centro');
INSERT INTO boleto VALUES (1,'B4','Centro');
INSERT INTO tramo VALUES (1,1,'T1',9000),(2,1,'T2',14000);
INSERT INTO cotizacion VALUES (1,1,12000,NOW() + INTERVAL 30 DAY),(2,2,11500,NOW() + INTERVAL 30 DAY);
INSERT INTO solicitud (id,boleto_id,autor_id,sede,estado,version) VALUES (101,1,1,'Centro','revision',1);
INSERT INTO version_solicitud (solicitud_id,numero,estado,diferencias,cargo,usuario_id,motivo) VALUES (101,1,'revision',3000,2500,1,'');
INSERT INTO detalle VALUES (101,1,1,1,9000,12000,3000),(101,1,2,2,14000,11500,0);
