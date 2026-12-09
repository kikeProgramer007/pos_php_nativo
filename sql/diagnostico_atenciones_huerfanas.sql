-- Atenciones ABIERTAS sin ninguna venta PENDIENTE (candidatas a cerrar)
SELECT
  a.id              AS id_atencion,
  a.id_mesa,
  m.numero          AS mesa_numero,
  m.estado          AS mesa_estado,
  a.estado          AS atencion_estado,
  a.fecha_apertura,
  COUNT(v.id)                                                    AS ventas_activas,
  SUM(CASE WHEN v.estado_pago = 'PENDIENTE' THEN 1 ELSE 0 END) AS ventas_pendientes,
  SUM(CASE WHEN v.estado_pago = 'PAGADA'    THEN 1 ELSE 0 END) AS ventas_pagadas,
  CASE
    WHEN m.estado <> 'ocupada' THEN 'DESFASE: mesa no ocupada + atención abierta'
    ELSE 'OK estado mesa / pendiente de liberar'
  END AS situacion
FROM atencion_mesa a
INNER JOIN mesas m
  ON m.id = a.id_mesa
LEFT JOIN ventas v
  ON v.id_atencion_mesa = a.id
 AND v.estado = 1
WHERE a.estado = 'abierta'
GROUP BY
  a.id, a.id_mesa, m.numero, m.estado, a.estado, a.fecha_apertura
HAVING ventas_pendientes = 0
ORDER BY a.id;


-- Tras el SELECT del paso 1, anota los id_atencion y:
UPDATE atencion_mesa
SET estado = 'finalizada', fecha_cierre = NOW()
WHERE id IN (/* ids del SELECT */)
  AND estado = 'abierta';

UPDATE mesas
SET estado = 'disponible'
WHERE id IN (
  SELECT id_mesa FROM atencion_mesa WHERE id IN (/* mismos ids */)
);

-- Solo crea el permiso. La asignación a perfiles se hace desde la interfaz.
INSERT INTO permisos (modulo, codigo, nombre, descripcion, orden, estado)
SELECT 'Mesas', 'mesas.ver_atencion', 'Ver atención en mesa', 'Ver pedidos, tickets y liberar atención de mesas ocupadas', 95, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM permisos WHERE codigo = 'mesas.ver_atencion');