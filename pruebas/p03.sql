USE liquidacion;
UPDATE cotizacion SET vence = NOW() - INTERVAL 1 DAY WHERE tramo_id = 2;
