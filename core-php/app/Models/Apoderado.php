<?php

declare(strict_types=1);

namespace App\Models;

/** Apoderados y su vínculo con alumnos. */
final class Apoderado
{
    public static function find(int $cid, int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM apoderados WHERE id = :id AND colegio_id = :cid LIMIT 1');
        $stmt->execute([':id' => $id, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function findByDni(int $cid, string $dni): ?array
    {
        $stmt = db()->prepare('SELECT * FROM apoderados WHERE colegio_id = :cid AND dni = :dni LIMIT 1');
        $stmt->execute([':cid' => $cid, ':dni' => $dni]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $cid, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO apoderados (colegio_id, dni, nombres, apellidos, telefono_whatsapp, email)
             VALUES (:cid, :dni, :n, :a, :tel, :email)'
        );
        $stmt->execute([
            ':cid'   => $cid,
            ':dni'   => $data['dni'],
            ':n'     => $data['nombres'],
            ':a'     => $data['apellidos'],
            ':tel'   => $data['telefono_whatsapp'] ?: null,
            ':email' => $data['email'] ?: null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $cid, int $id, array $data): void
    {
        $stmt = db()->prepare(
            'UPDATE apoderados SET dni = :dni, nombres = :n, apellidos = :a,
             telefono_whatsapp = :tel, email = :email
             WHERE id = :id AND colegio_id = :cid'
        );
        $stmt->execute([
            ':dni'   => $data['dni'],
            ':n'     => $data['nombres'],
            ':a'     => $data['apellidos'],
            ':tel'   => $data['telefono_whatsapp'] ?: null,
            ':email' => $data['email'] ?: null,
            ':id'    => $id,
            ':cid'   => $cid,
        ]);
    }

    public static function link(int $alumnoId, int $apoderadoId, string $parentesco, bool $responsable): void
    {
        $stmt = db()->prepare(
            'INSERT INTO alumno_apoderado (alumno_id, apoderado_id, parentesco, es_responsable_pago)
             VALUES (:a, :ap, :p, :r)
             ON DUPLICATE KEY UPDATE parentesco = VALUES(parentesco), es_responsable_pago = VALUES(es_responsable_pago)'
        );
        $stmt->execute([
            ':a'  => $alumnoId,
            ':ap' => $apoderadoId,
            ':p'  => $parentesco,
            ':r'  => $responsable ? 1 : 0,
        ]);
    }

    /** Apoderado responsable de pago (destinatario de la alerta). */
    public static function responsableDePago(int $cid, int $alumnoId): ?array
    {
        $stmt = db()->prepare(
            'SELECT ap.* FROM alumno_apoderado aa
             INNER JOIN apoderados ap ON ap.id = aa.apoderado_id
             WHERE aa.alumno_id = :a AND ap.colegio_id = :cid AND aa.es_responsable_pago = 1
             ORDER BY ap.id LIMIT 1'
        );
        $stmt->execute([':a' => $alumnoId, ':cid' => $cid]);
        return $stmt->fetch() ?: null;
    }

    public static function findByUsuarioId(int $cid, int $usuarioId): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM apoderados WHERE colegio_id = :cid AND usuario_id = :u LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':u' => $usuarioId]);
        return $stmt->fetch() ?: null;
    }

    public static function setUsuario(int $cid, int $id, ?int $usuarioId): void
    {
        $stmt = db()->prepare('UPDATE apoderados SET usuario_id = :u WHERE id = :id AND colegio_id = :cid');
        $stmt->execute([':u' => $usuarioId, ':id' => $id, ':cid' => $cid]);
    }

    /** Alumnos con matrícula vigente vinculados al apoderado. */
    public static function hijos(int $cid, int $apoderadoId): array
    {
        $stmt = db()->prepare(
            'SELECT DISTINCT a.id, a.dni, a.codigo_carnet,
                    CONCAT(a.apellidos, ", ", a.nombres) AS alumno,
                    m.id AS matricula_id, CONCAT(gs.grado, " - ", gs.seccion) AS curso,
                    p.nombre AS periodo
             FROM alumno_apoderado aa
             INNER JOIN alumnos a ON a.id = aa.alumno_id AND a.colegio_id = :cid1
             INNER JOIN matriculas m ON m.alumno_id = a.id AND m.estado = "vigente" AND m.colegio_id = :cid2
             INNER JOIN grados_secciones gs ON gs.id = m.grado_seccion_id
             INNER JOIN periodos_escolares p ON p.id = m.periodo_id
             WHERE aa.apoderado_id = :ap
             ORDER BY a.apellidos, a.nombres'
        );
        $stmt->execute([':cid1' => $cid, ':cid2' => $cid, ':ap' => $apoderadoId]);
        return $stmt->fetchAll();
    }

    public static function vinculadoAAlumno(int $cid, int $apoderadoId, int $alumnoId): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM alumno_apoderado aa
             INNER JOIN alumnos a ON a.id = aa.alumno_id AND a.colegio_id = :cid
             WHERE aa.apoderado_id = :ap AND aa.alumno_id = :a LIMIT 1'
        );
        $stmt->execute([':cid' => $cid, ':ap' => $apoderadoId, ':a' => $alumnoId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Listado para el formulario de envío de avisos. */
    public static function paraSelect(int $cid): array
    {
        $stmt = db()->prepare(
            'SELECT ap.id, ap.dni, CONCAT(ap.apellidos, ", ", ap.nombres) AS nombre,
                    ap.telefono_whatsapp, ap.email
             FROM apoderados ap WHERE ap.colegio_id = :cid
             ORDER BY ap.apellidos, ap.nombres'
        );
        $stmt->execute([':cid' => $cid]);
        return $stmt->fetchAll();
    }

    public static function count(int $cid): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM apoderados WHERE colegio_id = :cid');
        $stmt->execute([':cid' => $cid]);
        return (int) $stmt->fetchColumn();
    }
}
