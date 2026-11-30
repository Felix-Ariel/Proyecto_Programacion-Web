<?php
declare(strict_types=1);

/** Crea el esquema, carga los datos iniciales y (opcionalmente) datos de demostración. */
final class Installer
{
    public static function install(PDO $pdo, string $driver, bool $demo): void
    {
        $dir = BASE_PATH . '/database/';
        self::ejecutarSql($pdo, $dir . ($driver === 'mysql' ? 'schema_mysql.sql' : 'schema_sqlite.sql'));
        self::ejecutarSql($pdo, $dir . 'datos_iniciales.sql');
        if ($demo) {
            self::datosDemo($pdo);
        }
    }

    private static function ejecutarSql(PDO $pdo, string $archivo): void
    {
        $sql = (string) file_get_contents($archivo);
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $sentencia) {
            $pdo->exec($sentencia);
        }
    }

    private static function datosDemo(PDO $pdo): void
    {
        mt_srand(2026);   // datos reproducibles
        $fecha = fn(int $horasAtras) => date('Y-m-d H:i:s', time() - $horasAtras * 3600);

        $usuario = $pdo->prepare('INSERT INTO usuarios (nombre, correo, contrasena, rol, activo, creado_en) VALUES (?,?,?,?,1,?)');
        $empleado = $pdo->prepare('INSERT INTO empleados (usuario_id, especialidad, telefono, estado) VALUES (?,?,?,?)');
        $cliente = $pdo->prepare('INSERT INTO clientes (usuario_id, nombre, identificacion, telefono, correo, direccion, activo, creado_en) VALUES (?,?,?,?,?,?,?,?)');
        $pdo->beginTransaction();

        // Empleados (clave: Empleado123*)
        $hashE = password_hash('Empleado123*', PASSWORD_DEFAULT);
        $emps = [
            ['Carlos Méndez', 'empleado1@servitech.com', 'Soporte técnico', '809-555-0101', 'Disponible'],
            ['Laura Peña', 'empleado2@servitech.com', 'Redes y conectividad', '809-555-0102', 'Ocupado'],
            ['Miguel Santos', 'empleado3@servitech.com', 'Desarrollo de software', '829-555-0103', 'Disponible'],
            ['Ana Rodríguez', 'empleado4@servitech.com', 'Seguridad informática', '849-555-0104', 'Disponible'],
            ['Pedro Núñez', 'empleado5@servitech.com', 'Mantenimiento de equipos', '809-555-0105', 'Ocupado'],
        ];
        $empIds = [];
        foreach ($emps as $e) {
            $usuario->execute([$e[0], $e[1], $hashE, 'empleado', $fecha(24 * 160)]);
            $uid = (int) $pdo->lastInsertId();
            $empleado->execute([$uid, $e[2], $e[3], $e[4]]);
            $empIds[] = ['id' => (int) $pdo->lastInsertId(), 'uid' => $uid];
        }

        // Clientes (los dos primeros tienen cuenta de acceso; clave: Cliente123*)
        $hashC = password_hash('Cliente123*', PASSWORD_DEFAULT);
        $clis = [
            ['María Fernández', 'cliente@servitech.com', '402-1234567-1', '809-555-0201', 'Calle Duarte #12, Jarabacoa'],
            ['Juan Pérez', 'cliente2@servitech.com', '402-2345678-2', '829-555-0202', 'Av. Independencia #45, La Vega'],
            ['Distribuidora Caribe SRL', 'info@distcaribe.example', '131-45678-9', '809-555-0203', 'Zona industrial, Santiago'],
            ['Rosa Martínez', 'rosa.martinez@example.com', '402-3456789-3', '849-555-0204', 'Calle Mella #8, Constanza'],
            ['Farmacia Salud Plus', 'contacto@saludplus.example', '131-98765-4', '809-555-0205', 'Av. Central #100, Jarabacoa'],
            ['Luis Almonte', 'luis.almonte@example.com', '402-4567890-4', '829-555-0206', 'Residencial Los Pinos, Jarabacoa'],
            ['Colegio San Rafael', 'admin@sanrafael.example', '131-22334-5', '809-555-0207', 'Calle Principal #3, La Vega'],
            ['Elena Castillo', 'elena.castillo@example.com', '402-5678901-5', '849-555-0208', 'Los Jardines #22, Santiago'],
            ['Taller Mecánico Rápido', 'taller@rapido.example', '131-55667-8', '809-555-0209', 'Carretera Duarte km 5, Bonao'],
            ['Pablo Reyes', 'pablo.reyes@example.com', '402-6789012-6', '829-555-0210', 'Calle 4 #17, Jarabacoa'],
        ];
        $cliIds = [];
        foreach ($clis as $i => $c) {
            $uid = null;
            if ($i < 2) {
                $usuario->execute([$c[0], $c[1], $hashC, 'cliente', $fecha(24 * 150)]);
                $uid = (int) $pdo->lastInsertId();
            }
            $cliente->execute([$uid, $c[0], $c[2], $c[3], $c[1], $c[4], $i === 9 ? 0 : 1, $fecha(24 * (150 - $i * 8))]);
            $cliIds[] = (int) $pdo->lastInsertId();
        }

        // Solicitudes con su historial
        $servicios = $pdo->query('SELECT id, nombre FROM servicios ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $textos = [
            'Soporte técnico remoto' => ['El correo corporativo no sincroniza en los teléfonos.', 'Error al abrir el programa de facturación.', 'Necesito configurar la impresora en red.'],
            'Mantenimiento de computadoras' => ['La computadora está muy lenta y se calienta.', 'Mantenimiento preventivo de 6 equipos de oficina.', 'El ventilador hace ruido excesivo.'],
            'Instalación de redes' => ['Instalar cableado y 3 puntos de red en la nueva oficina.', 'El Wi-Fi no llega al segundo piso.', 'Configurar VLAN para invitados.'],
            'Desarrollo de sitio web' => ['Sitio web institucional con catálogo de productos.', 'Rediseño de la página actual y formulario de contacto.', 'Tienda en línea con pasarela de pago.'],
            'Seguridad y antivirus' => ['Sospecha de virus: aparecen ventanas emergentes.', 'Instalar protección en todos los equipos.', 'Revisión de seguridad de la red interna.'],
            'Recuperación de datos' => ['El disco externo no es reconocido por el sistema.', 'Se borraron carpetas por error, requiero recuperarlas.'],
            'Configuración de servidores' => ['Montar servidor de archivos para la empresa.', 'Migrar el correo a la nube.'],
            'Capacitación en herramientas digitales' => ['Taller de Excel y correo para 10 empleados.', 'Capacitación en seguridad digital para docentes.'],
        ];
        $prioridades = ['Baja', 'Media', 'Media', 'Alta', 'Urgente'];
        $canales = ['Llamada', 'Mensaje', 'Presencial', 'Web'];
        $sol = $pdo->prepare('INSERT INTO solicitudes (cliente_id, servicio_id, empleado_id, fecha, descripcion, estado, prioridad, canal) VALUES (?,?,?,?,?,?,?,?)');
        $his = $pdo->prepare('INSERT INTO historial (solicitud_id, usuario_id, estado_anterior, estado_nuevo, comentario, fecha) VALUES (?,?,?,?,?,?)');
        $adminId = 1;

        for ($i = 0; $i < 48; $i++) {
            $r = mt_rand(1, 100);
            $final = $r <= 46 ? 'Finalizada' : ($r <= 66 ? 'En proceso' : ($r <= 82 ? 'Pendiente' : 'En espera'));
            $horasAtras = $final === 'Pendiente' ? mt_rand(4, 24 * 12) : mt_rand(24 * 8, 24 * 150);
            $serv = $servicios[mt_rand(0, count($servicios) - 1)];
            $cli = $cliIds[mt_rand(0, count($cliIds) - 1)];
            $emp = ($final === 'Pendiente' && mt_rand(0, 1)) ? null : $empIds[mt_rand(0, count($empIds) - 1)];
            if ($final !== 'Pendiente' && $emp === null) {
                $emp = $empIds[0];
            }
            $opciones = $textos[$serv['nombre']];
            $f0 = $fecha($horasAtras);
            $sol->execute([$cli, $serv['id'], $emp['id'] ?? null, $f0, $opciones[mt_rand(0, count($opciones) - 1)], $final, $prioridades[mt_rand(0, 4)], $canales[mt_rand(0, 3)]]);
            $sid = (int) $pdo->lastInsertId();
            $his->execute([$sid, $adminId, null, 'Pendiente', 'Solicitud creada', $f0]);

            $ruta = match ($final) {
                'En proceso' => ['En proceso'],
                'En espera' => ['En proceso', 'En espera'],
                'Finalizada' => ['En proceso', 'Finalizada'],
                default => [],
            };
            $t = strtotime($f0);
            $ant = 'Pendiente';
            foreach ($ruta as $paso) {
                $t = min(time() - 60, $t + mt_rand(4, 60) * 3600);
                $coment = match ($paso) {
                    'En proceso' => 'Se inició la atención.',
                    'En espera' => 'A la espera de respuesta o repuestos del cliente.',
                    default => 'Servicio completado y entregado al cliente.',
                };
                $his->execute([$sid, $emp['uid'] ?? $adminId, $ant, $paso, $coment, date('Y-m-d H:i:s', $t)]);
                $ant = $paso;
            }
        }
        $pdo->commit();
    }
}
