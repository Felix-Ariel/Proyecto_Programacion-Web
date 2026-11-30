-- ServiTech - Esquema SQLite
CREATE TABLE usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    correo TEXT NOT NULL UNIQUE,
    contrasena TEXT NOT NULL,
    rol TEXT NOT NULL CHECK (rol IN ('administrador','empleado','cliente')),
    activo INTEGER NOT NULL DEFAULT 1,
    token_recuperacion TEXT NULL,
    token_expira TEXT NULL,
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE clientes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NULL UNIQUE REFERENCES usuarios(id) ON DELETE SET NULL,
    nombre TEXT NOT NULL,
    identificacion TEXT NOT NULL UNIQUE,
    telefono TEXT NOT NULL,
    correo TEXT NULL,
    direccion TEXT NULL,
    activo INTEGER NOT NULL DEFAULT 1,
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE empleados (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL UNIQUE REFERENCES usuarios(id) ON DELETE CASCADE,
    especialidad TEXT NOT NULL,
    telefono TEXT NULL,
    estado TEXT NOT NULL DEFAULT 'Disponible' CHECK (estado IN ('Disponible','Ocupado','Inactivo'))
);

CREATE TABLE servicios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL UNIQUE,
    descripcion TEXT NULL,
    precio REAL NOT NULL DEFAULT 0 CHECK (precio >= 0),
    activo INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE solicitudes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    cliente_id INTEGER NOT NULL REFERENCES clientes(id) ON DELETE RESTRICT,
    servicio_id INTEGER NOT NULL REFERENCES servicios(id) ON DELETE RESTRICT,
    empleado_id INTEGER NULL REFERENCES empleados(id) ON DELETE SET NULL,
    fecha TEXT NOT NULL,
    descripcion TEXT NOT NULL,
    estado TEXT NOT NULL DEFAULT 'Pendiente' CHECK (estado IN ('Pendiente','En proceso','En espera','Finalizada')),
    prioridad TEXT NOT NULL DEFAULT 'Media' CHECK (prioridad IN ('Baja','Media','Alta','Urgente')),
    canal TEXT NOT NULL DEFAULT 'Web' CHECK (canal IN ('Llamada','Mensaje','Presencial','Web'))
);

CREATE TABLE historial (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    solicitud_id INTEGER NOT NULL REFERENCES solicitudes(id) ON DELETE CASCADE,
    usuario_id INTEGER NULL REFERENCES usuarios(id) ON DELETE SET NULL,
    estado_anterior TEXT NULL,
    estado_nuevo TEXT NOT NULL,
    comentario TEXT NULL,
    fecha TEXT NOT NULL
);

CREATE INDEX idx_clientes_nombre ON clientes(nombre);
CREATE INDEX idx_clientes_telefono ON clientes(telefono);
CREATE INDEX idx_solicitudes_estado ON solicitudes(estado);
CREATE INDEX idx_solicitudes_cliente ON solicitudes(cliente_id);
CREATE INDEX idx_solicitudes_empleado ON solicitudes(empleado_id);
CREATE INDEX idx_historial_solicitud ON historial(solicitud_id);
