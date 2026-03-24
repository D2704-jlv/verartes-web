-- Agregar columna descripcion a la tabla categorias (si no existe)
ALTER TABLE categorias 
ADD COLUMN descripcion TEXT DEFAULT NULL AFTER nombre;

-- Asegurar que la tabla productos tiene todas las columnas necesarias
ALTER TABLE productos
MODIFY COLUMN id int(11) NOT NULL AUTO_INCREMENT,
MODIFY COLUMN nombre varchar(255) NOT NULL,
MODIFY COLUMN descripcion TEXT NOT NULL,
MODIFY COLUMN precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
MODIFY COLUMN imagen varchar(255) NOT NULL,
MODIFY COLUMN stock int(11) NOT NULL DEFAULT 0,
MODIFY COLUMN id_categoria int(11) NOT NULL;

-- Agregar índice para optimizar consultas
ALTER TABLE productos 
ADD INDEX idx_categoria (id_categoria);

-- Asegurar la integridad referencial con restricción de clave foránea
ALTER TABLE productos
ADD CONSTRAINT fk_categoria
FOREIGN KEY (id_categoria) REFERENCES categorias(id)
ON DELETE RESTRICT ON UPDATE CASCADE;
