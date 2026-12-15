-- Biblioteca v0.2.16: incorporar Hardcover como fuente de valoración.
-- Ejecutar UNA SOLA VEZ sobre una instalación con v0.2.13 o posterior.
-- Mantener googlebooks en el ENUM para conservar caché histórica y facilitar volver a v0.2.15.
ALTER TABLE valoraciones_externas
    MODIFY COLUMN fuente ENUM('googlebooks','openlibrary','hardcover') NOT NULL;
