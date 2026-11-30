#!/usr/bin/env python3
"""
ServiTech - Reporte estadístico con Python.

Lee la base de datos SQLite del proyecto (database/servitech.sqlite) usando solo la
biblioteca estándar y genera:
  * un resumen en consola
  * reporte_resumen.csv (indicadores por servicio y por empleado)
  * reporte_estadistico.png (gráficos) si matplotlib está instalado (pip install matplotlib)

Uso:   python python/reporte_estadistico.py
"""
import csv
import sqlite3
import sys
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
BD = RAIZ / "database" / "servitech.sqlite"
SALIDA = RAIZ / "python" / "salida"


def consultar(con, sql):
    return [dict(f) for f in con.execute(sql)]


def main():
    if not BD.exists():
        sys.exit("No existe la base de datos. Ejecute primero: php database/install.php")
    con = sqlite3.connect(BD)
    con.row_factory = sqlite3.Row
    SALIDA.mkdir(exist_ok=True)

    por_estado = consultar(con, "SELECT estado, COUNT(*) AS total FROM solicitudes GROUP BY estado ORDER BY total DESC")
    por_servicio = consultar(con, """
        SELECT sv.nombre AS servicio, COUNT(s.id) AS total,
               SUM(CASE WHEN s.estado='Finalizada' THEN 1 ELSE 0 END) AS finalizadas
        FROM servicios sv LEFT JOIN solicitudes s ON s.servicio_id = sv.id
        GROUP BY sv.id ORDER BY total DESC""")
    por_empleado = consultar(con, """
        SELECT u.nombre AS empleado, COUNT(s.id) AS asignadas,
               SUM(CASE WHEN s.estado='Finalizada' THEN 1 ELSE 0 END) AS finalizadas
        FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
        LEFT JOIN solicitudes s ON s.empleado_id = e.id
        GROUP BY e.id ORDER BY finalizadas DESC""")
    clientes = con.execute("SELECT COUNT(*) FROM clientes").fetchone()[0]
    total = sum(f["total"] for f in por_estado)

    print(f"Clientes registrados: {clientes}")
    print(f"Total de solicitudes: {total}")
    for f in por_estado:
        print(f"  - {f['estado']}: {f['total']} ({f['total'] * 100 / total:.1f}%)")
    print("Servicios más solicitados:")
    for f in por_servicio[:5]:
        print(f"  - {f['servicio']}: {f['total']}")

    with open(SALIDA / "reporte_resumen.csv", "w", newline="", encoding="utf-8-sig") as fh:
        w = csv.writer(fh, delimiter=";")
        w.writerow(["Servicio", "Solicitudes", "Finalizadas"])
        w.writerows([[f["servicio"], f["total"], f["finalizadas"]] for f in por_servicio])
        w.writerow([])
        w.writerow(["Empleado", "Asignadas", "Finalizadas"])
        w.writerows([[f["empleado"], f["asignadas"], f["finalizadas"]] for f in por_empleado])
    print(f"CSV generado en {SALIDA / 'reporte_resumen.csv'}")

    try:
        import matplotlib
        matplotlib.use("Agg")
        import matplotlib.pyplot as plt
    except ImportError:
        print("matplotlib no está instalado: se omite el gráfico (pip install matplotlib).")
        return
    fig, ax = plt.subplots(1, 2, figsize=(11, 4))
    ax[0].pie([f["total"] for f in por_estado], labels=[f["estado"] for f in por_estado], autopct="%1.0f%%")
    ax[0].set_title("Solicitudes por estado")
    ax[1].barh([f["servicio"] for f in por_servicio][::-1], [f["total"] for f in por_servicio][::-1], color="#155eef")
    ax[1].set_title("Servicios más solicitados")
    fig.tight_layout()
    fig.savefig(SALIDA / "reporte_estadistico.png", dpi=130)
    print(f"Gráfico generado en {SALIDA / 'reporte_estadistico.png'}")


if __name__ == "__main__":
    main()
