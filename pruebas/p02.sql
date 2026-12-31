USE liquidacion;
UPDATE cotizacion SET precio = IF(tramo_id = 1, 9000, 13000);
