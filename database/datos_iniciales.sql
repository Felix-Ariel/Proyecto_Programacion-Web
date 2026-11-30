-- Datos mínimos para arrancar (válidos en SQLite y MySQL).
-- Administrador inicial: admin@servitech.com (la clave NO se publica; se entrega al docente por separado)
INSERT INTO usuarios (nombre, correo, contrasena, rol, activo, creado_en) VALUES ('Administrador General', 'admin@servitech.com', '$2y$12$UHvkjkhaNkJZaLnJuOQFPuEUlGHqsfKW3z8NMNaKr5uHEUNpO4kIq', 'administrador', 1, '2026-01-01 08:00:00');
INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES ('Soporte técnico remoto', 'Asistencia a distancia para fallas de software, correo y configuración de equipos.', 1500, 1);
INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES ('Mantenimiento de computadoras', 'Limpieza física, optimización y revisión preventiva de equipos de escritorio y portátiles.', 2500, 1);
INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES ('Instalación de redes', 'Cableado estructurado, configuración de routers, access points y segmentación de red.', 8500, 1);
INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES ('Desarrollo de sitio web', 'Diseño y programación de sitios web institucionales y tiendas en línea.', 25000, 1);
INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES ('Seguridad y antivirus', 'Auditoría básica, eliminación de malware y configuración de protección.', 3500, 1);
INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES ('Recuperación de datos', 'Recuperación de información en discos dañados o eliminados accidentalmente.', 4500, 1);
INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES ('Configuración de servidores', 'Instalación y puesta en marcha de servidores locales o en la nube.', 12000, 1);
INSERT INTO servicios (nombre, descripcion, precio, activo) VALUES ('Capacitación en herramientas digitales', 'Talleres para personal sobre ofimática, correo y seguridad digital.', 3000, 1);
