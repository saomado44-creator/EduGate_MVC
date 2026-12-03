USE carnetizacion_db;

-- Cuenta administrativa de demostración incluida en el SQL original:
-- Documento: 1012345678
-- Contraseña de demostración: EduGate#2026
-- El valor almacenado es un hash BCRYPT generado con password_hash() de PHP.
UPDATE usuarios
SET contrasena_hash = '$2y$12$AI.n0vtHJUTqOcg/j0gfzeb0kzxJxaSwgVgCZUX1LzoEv91sH1rRC'
WHERE id_usuario = 1
  AND numero_documento = '1012345678';

-- Debe indicar 1 fila afectada para confirmar que se actualizó la cuenta.
SELECT ROW_COUNT() AS filas_actualizadas;
