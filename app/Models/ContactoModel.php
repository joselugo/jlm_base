<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Contactos de un cliente (tabla cliente_contactos, F2-1): varias personas por cliente, con rol y uno principal.
 *
 * Toda operación lleva el cliente y el contacto juntos (where id_cliente + id): un id de contacto de otro cliente
 * no se lee ni se modifica. La sucursal del cliente la revisa SucursalFilter (id_cliente e id_contacto).
 */
class ContactoModel extends Model
{
    protected $table         = 'cliente_contactos';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['id_cliente', 'nombre', 'rol', 'telefono', 'correo', 'principal'];

    protected $validationRules = [
        'id_cliente' => 'required|is_natural_no_zero',
        'nombre'     => 'required|max_length[150]',
        'rol'        => 'permit_empty|max_length[60]',
        'telefono'   => 'permit_empty|max_length[50]',
        'correo'     => 'permit_empty|max_length[150]|valid_email',
        'principal'  => 'permit_empty|in_list[0,1]',
    ];

    protected $validationMessages = [
        'nombre'   => ['required' => 'Indica el nombre del contacto.', 'max_length' => 'El nombre es demasiado largo (máx. 150).'],
        'rol'      => ['max_length' => 'El rol es demasiado largo (máx. 60).'],
        'telefono' => ['max_length' => 'El teléfono es demasiado largo (máx. 50).'],
        'correo'   => ['max_length' => 'El correo es demasiado largo (máx. 150).', 'valid_email' => 'El correo no es válido.'],
    ];

    /** @return list<array<string, mixed>> El principal primero. */
    public function deCliente(int $idCliente): array
    {
        return $this->where('id_cliente', $idCliente)->orderBy('principal', 'DESC')->orderBy('id', 'ASC')->findAll();
    }

    /** @return array<string, mixed>|null */
    public function delCliente(int $idCliente, int $idContacto): ?array
    {
        return $this->where('id_cliente', $idCliente)->where('id', $idContacto)->first();
    }

    /**
     * Alta ($idContacto = 0) o edición. Si queda como principal, los demás del cliente dejan de serlo; el primer
     * contacto de un cliente es principal aunque no se marque.
     *
     * @param array<string, mixed> $datos nombre, rol, telefono, correo, principal
     *
     * @return int|false id del contacto, o false (ver errors())
     */
    public function guardar(int $idCliente, int $idContacto, array $datos): int|false
    {
        $datos = ['id_cliente' => $idCliente] + array_intersect_key($datos, array_flip(['nombre', 'rol', 'telefono', 'correo', 'principal']));
        $datos['principal'] = ! empty($datos['principal']) ? 1 : 0;
        if ($idContacto > 0 && $this->delCliente($idCliente, $idContacto) === null) {
            return false;
        }
        if ($idContacto === 0 && $this->where('id_cliente', $idCliente)->countAllResults() === 0) {
            $datos['principal'] = 1;
        }

        $this->db->transStart();
        if ($idContacto > 0) {
            if ($this->update($idContacto, $datos) === false) {
                $this->db->transRollback();

                return false;
            }
        } else {
            $idContacto = (int) $this->insert($datos);
            if ($idContacto === 0) {
                $this->db->transRollback();

                return false;
            }
        }
        if ($datos['principal'] === 1) {
            $this->marcarPrincipal($idCliente, $idContacto);
        }
        $this->db->transComplete();

        return $this->db->transStatus() ? $idContacto : false;
    }

    public function marcarPrincipal(int $idCliente, int $idContacto): bool
    {
        if ($this->delCliente($idCliente, $idContacto) === null) {
            return false;
        }
        $this->db->table($this->table)->where('id_cliente', $idCliente)->update(['principal' => 0]);
        $this->db->table($this->table)->where('id_cliente', $idCliente)->where('id', $idContacto)->update(['principal' => 1]);

        return true;
    }

    public function borrar(int $idCliente, int $idContacto): bool
    {
        $contacto = $this->delCliente($idCliente, $idContacto);
        if ($contacto === null) {
            return false;
        }
        $this->db->table($this->table)->where('id_cliente', $idCliente)->where('id', $idContacto)->delete();
        // Si se borró el principal, el más antiguo que quede pasa a serlo.
        if ((int) $contacto['principal'] === 1) {
            $siguiente = $this->where('id_cliente', $idCliente)->orderBy('id', 'ASC')->first();
            if ($siguiente !== null) {
                $this->marcarPrincipal($idCliente, (int) $siguiente['id']);
            }
        }

        return true;
    }
}
