<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Middlewares\RbacMiddleware;
use App\Models\Alumno;
use App\Models\Apoderado;
use App\Models\Beca;
use App\Models\Usuario;
use Session;
use Throwable;

/** Inscripción de estudiantes y sus apoderados. */
final class InscripcionController extends Controller
{
    public function index(): void
    {
        RbacMiddleware::forModule('inscripcion');

        $cid = Auth::colegioId() ?? 0;
        $q = trim((string) ($_GET['q'] ?? ''));
        $estado = (string) ($_GET['estado'] ?? 'todos');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $this->view('inscripcion/index', [
            'alumnos'  => Alumno::all($q, $estado, $perPage, ($page - 1) * $perPage),
            'total'    => Alumno::count($q, $estado),
            'page'     => $page,
            'perPage'  => $perPage,
            'q'        => $q,
            'estado'   => $estado,
            'stats'    => Alumno::stats($cid),
            'errors'   => Session::pullFlash('errors', []),
            'success'  => Session::pullFlash('success'),
        ]);
    }

    public function create(): void
    {
        RbacMiddleware::forModule('inscripcion');
        $this->form(null);
    }

    public function edit(): void
    {
        RbacMiddleware::forModule('inscripcion');
        $alumno = Alumno::find((int) ($_GET['id'] ?? 0));
        if ($alumno === null) {
            abort(404, 'Alumno no encontrado');
        }
        $this->form($alumno);
    }

    private function form(?array $alumno): void
    {
        $apoderado = null;
        if ($alumno !== null) {
            $apoderados = Alumno::apoderados(Auth::colegioId() ?? 0, (int) $alumno['id']);
            $apoderado = $apoderados[0] ?? null;
        }

        $this->view('inscripcion/form', [
            'alumno'    => $alumno,
            'apoderado' => $apoderado,
            'errors'    => Session::pullFlash('errors', []),
        ]);
    }

    public function store(): void
    {
        RbacMiddleware::forModule('inscripcion');
        $this->guardar(false);
    }

    public function update(): void
    {
        RbacMiddleware::forModule('inscripcion');
        $this->guardar(true);
    }

    private function guardar(bool $esEdicion): void
    {
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido. Vuelve a intentarlo.']);
            $this->redirect(url('inscripcion'));
        }

        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $input = [
            'dni'               => trim((string) ($_POST['dni'] ?? '')),
            'codigo_carnet'     => trim((string) ($_POST['codigo_carnet'] ?? '')),
            'nombres'           => trim((string) ($_POST['nombres'] ?? '')),
            'apellidos'         => trim((string) ($_POST['apellidos'] ?? '')),
            'fecha_nacimiento'  => trim((string) ($_POST['fecha_nacimiento'] ?? '')),
            'sexo'              => trim((string) ($_POST['sexo'] ?? '')),
            'foto_url'          => trim((string) ($_POST['foto_url'] ?? '')),
            'estado'            => trim((string) ($_POST['estado'] ?? 'activo')),
            'apo_dni'           => trim((string) ($_POST['apo_dni'] ?? '')),
            'apo_nombres'       => trim((string) ($_POST['apo_nombres'] ?? '')),
            'apo_apellidos'     => trim((string) ($_POST['apo_apellidos'] ?? '')),
            'apo_telefono'      => trim((string) ($_POST['apo_telefono'] ?? '')),
            'apo_email'         => trim((string) ($_POST['apo_email'] ?? '')),
            'parentesco'        => trim((string) ($_POST['parentesco'] ?? 'Madre')),
            'responsable_pago'  => isset($_POST['responsable_pago']) ? '1' : '0',
            'apoderado_id'      => (int) ($_POST['apoderado_id'] ?? 0),
            'crear_acceso'      => isset($_POST['crear_acceso']) ? '1' : '0',
            'apo_password'      => (string) ($_POST['apo_password'] ?? ''),
        ];
        $inputSeguro = $input;
        unset($inputSeguro['apo_password']);

        $rules = [
            'dni'           => 'required|min:8',
            'nombres'       => 'required|min:2',
            'apellidos'     => 'required|min:2',
            'fecha_nacimiento' => 'required|date',
            'sexo'          => 'required|in:M,F',
            'estado'        => 'in:activo,retirado,trasladado',
            'apo_dni'       => 'required|min:8',
            'apo_nombres'   => 'required|min:2',
            'apo_apellidos' => 'required|min:2',
            'parentesco'    => 'required',
        ];
        if ($input['apo_email'] !== '') {
            $rules['apo_email'] = 'email';
        }
        if ($input['crear_acceso'] === '1') {
            $rules['apo_email'] = 'required|email';
            $rules['apo_password'] = 'required|min:6';
        }

        $errors = Validator::validate($input, $rules);
        if ($input['crear_acceso'] === '1') {
            $existente = Usuario::findByEmail($cid, $input['apo_email']);
            if ($existente !== null && $existente['rol'] !== 'apoderado') {
                $errors['apo_email'] = 'Ese correo ya pertenece a otro rol del sistema.';
            }
        }
        if (Alumno::dniExiste($cid, $input['dni'], $esEdicion ? $id : null)) {
            $errors['dni'] = 'Ya existe un alumno con este DNI en el colegio.';
        }

        if ($errors !== []) {
            Session::set('_old_input', $inputSeguro);
            Session::flash('errors', $errors);
            $this->redirect(url($esEdicion ? 'inscripcion/edit' : 'inscripcion/create', $esEdicion ? ['id' => $id] : []));
        }

        try {
            db()->beginTransaction();

            if ($input['codigo_carnet'] === '') {
                $input['codigo_carnet'] = Alumno::siguienteCarnet($cid);
            }

            if ($esEdicion) {
                $alumno = Alumno::find($id);
                if ($alumno === null) {
                    throw new \RuntimeException('Alumno no encontrado.');
                }
                Alumno::update($cid, $id, $input);
                $alumnoId = $id;
                $apoderadoId = $input['apoderado_id'];
                if ($apoderadoId > 0) {
                    Apoderado::update($cid, $apoderadoId, $this->apoData($input));
                } else {
                    $apoderadoId = $this->resolverApoderado($cid, $input);
                }
            } else {
                $alumnoId = Alumno::create($cid, $input);
                $apoderadoId = $this->resolverApoderado($cid, $input);
            }

            Apoderado::link($alumnoId, $apoderadoId, $input['parentesco'], $input['responsable_pago'] === '1');

            if ($input['crear_acceso'] === '1') {
                $usuario = Usuario::findByEmail($cid, $input['apo_email']);
                if ($usuario === null) {
                    $usuarioId = Usuario::create($cid, [
                        'nombres'   => $input['apo_nombres'],
                        'apellidos' => $input['apo_apellidos'],
                        'email'     => $input['apo_email'],
                        'password'  => $input['apo_password'],
                        'rol'       => 'apoderado',
                        'activo'    => 1,
                    ]);
                } else {
                    $usuarioId = (int) $usuario['id'];
                }
                Apoderado::setUsuario($cid, $apoderadoId, $usuarioId);
            }

            db()->commit();

            Session::forget('_old_input');
            Session::flash('success', $esEdicion ? 'Alumno actualizado correctamente.' : 'Alumno inscrito correctamente.');
            $this->redirect(url('inscripcion/show', ['id' => $alumnoId]));
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $detail = env('APP_DEBUG', false) === true ? ' ' . $e->getMessage() : '';
            Session::flash('errors', ['general' => 'No se pudo guardar.' . $detail]);
            Session::set('_old_input', $inputSeguro);
            $this->redirect(url('inscripcion'));
        }
    }

    private function apoData(array $input): array
    {
        return [
            'dni'               => $input['apo_dni'],
            'nombres'           => $input['apo_nombres'],
            'apellidos'         => $input['apo_apellidos'],
            'telefono_whatsapp' => $input['apo_telefono'],
            'email'             => $input['apo_email'],
        ];
    }

    private function resolverApoderado(int $cid, array $input): int
    {
        $existente = Apoderado::findByDni($cid, $input['apo_dni']);
        if ($existente !== null) {
            Apoderado::update($cid, (int) $existente['id'], $this->apoData($input));
            return (int) $existente['id'];
        }
        return Apoderado::create($cid, $this->apoData($input));
    }

    public function show(): void
    {
        RbacMiddleware::forModule('inscripcion');
        $cid = Auth::colegioId() ?? 0;
        $alumno = Alumno::find((int) ($_GET['id'] ?? 0));
        if ($alumno === null) {
            abort(404, 'Alumno no encontrado');
        }
        $periodo = \App\Models\Periodo::active($cid);

        $this->view('inscripcion/show', [
            'alumno'     => $alumno,
            'apoderados' => Alumno::apoderados($cid, (int) $alumno['id']),
            'matriculas' => Alumno::matriculas($cid, (int) $alumno['id']),
            'becas'      => Beca::asignaciones($cid, (int) $alumno['id'], (int) ($periodo['id'] ?? 0)),
            'periodo'    => $periodo,
            'success'    => Session::pullFlash('success'),
        ]);
    }

    public function setEstado(): void
    {
        RbacMiddleware::forModule('inscripcion');
        if (!verify_csrf()) {
            Session::flash('errors', ['csrf' => 'Token inválido.']);
            $this->redirect(url('inscripcion'));
        }
        $cid = Auth::colegioId() ?? 0;
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        if (!in_array($estado, ['activo', 'retirado', 'trasladado'], true)) {
            Session::flash('errors', ['estado' => 'Estado no válido.']);
            $this->redirect(url('inscripcion/show', ['id' => $id]));
        }
        Alumno::setEstado($cid, $id, $estado);
        Session::flash('success', 'Estado del alumno actualizado.');
        $this->redirect(url('inscripcion/show', ['id' => $id]));
    }
}
