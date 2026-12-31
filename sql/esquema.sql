DROP DATABASE IF EXISTS liquidacion;
CREATE DATABASE liquidacion CHARACTER SET utf8mb4;
USE liquidacion;
CREATE TABLE usuario (id INT PRIMARY KEY, login VARCHAR(30) UNIQUE, hash VARCHAR(255), rol ENUM('operador','supervisor','auditor'), sede VARCHAR(20)) ENGINE=InnoDB;
CREATE TABLE boleto (id INT PRIMARY KEY, codigo VARCHAR(10) UNIQUE, sede VARCHAR(20)) ENGINE=InnoDB;
CREATE TABLE tramo (id INT PRIMARY KEY, boleto_id INT NOT NULL, codigo VARCHAR(10), precio INT NOT NULL, FOREIGN KEY (boleto_id) REFERENCES boleto(id)) ENGINE=InnoDB;
CREATE TABLE cotizacion (id INT AUTO_INCREMENT PRIMARY KEY, tramo_id INT NOT NULL, precio INT NOT NULL, vence DATETIME NOT NULL, FOREIGN KEY (tramo_id) REFERENCES tramo(id)) ENGINE=InnoDB;
CREATE TABLE solicitud (id INT AUTO_INCREMENT PRIMARY KEY, boleto_id INT NOT NULL, autor_id INT NOT NULL, sede VARCHAR(20), estado ENUM('revision','devuelta','confirmada'), version INT, actualizada DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (boleto_id) REFERENCES boleto(id), FOREIGN KEY (autor_id) REFERENCES usuario(id)) ENGINE=InnoDB;
CREATE TABLE version_solicitud (solicitud_id INT, numero INT, estado VARCHAR(12), diferencias INT, cargo INT, usuario_id INT, motivo VARCHAR(200), fecha DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (solicitud_id, numero), FOREIGN KEY (solicitud_id) REFERENCES solicitud(id)) ENGINE=InnoDB;
CREATE TABLE detalle (solicitud_id INT, numero INT, tramo_id INT, cotizacion_id INT, anterior INT, nuevo INT, diferencia INT, PRIMARY KEY (solicitud_id, numero, tramo_id), FOREIGN KEY (solicitud_id, numero) REFERENCES version_solicitud(solicitud_id, numero), FOREIGN KEY (tramo_id) REFERENCES tramo(id), FOREIGN KEY (cotizacion_id) REFERENCES cotizacion(id)) ENGINE=InnoDB;
CREATE TABLE envio (cuenta_id INT, clave VARCHAR(64), solicitud_id INT, huella CHAR(64), comprobante VARCHAR(20), PRIMARY KEY (cuenta_id, clave)) ENGINE=InnoDB;

DELIMITER //
CREATE PROCEDURE resumen(IN p_sede VARCHAR(20), IN p_desde DATE, IN p_hasta DATE)
BEGIN
  SELECT s.id solicitud, b.codigo boleto, s.estado, s.version, COUNT(d.tramo_id) tramos,
    GROUP_CONCAT(CONCAT(t.codigo, ':', d.diferencia DIV 100) ORDER BY t.id SEPARATOR ' ') detalle,
    v.diferencias, v.cargo gestion, v.diferencias + v.cargo total
  FROM solicitud s
  JOIN boleto b ON b.id = s.boleto_id
  JOIN version_solicitud v ON v.solicitud_id = s.id AND v.numero = s.version
  JOIN detalle d ON d.solicitud_id = v.solicitud_id AND d.numero = v.numero
  JOIN tramo t ON t.id = d.tramo_id
  WHERE s.sede = p_sede AND s.actualizada >= p_desde AND s.actualizada < p_hasta + INTERVAL 1 DAY
  GROUP BY s.id, b.codigo, s.estado, s.version, v.diferencias, v.cargo
  ORDER BY s.id;
END //
DELIMITER ;
