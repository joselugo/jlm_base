<?php

namespace App\Models;

use App\DTO\ClienteListado;
use App\Entities\Cliente;
use App\Libraries\FiltroSucursal;
use CodeIgniter\Model;

/**
 * Clientes (tabla usuarios2).
 *
 * Se irá ampliando a medida que se migren los casos de uso de Model_clientes.
 */
class ClienteModel extends Model
{
    protected $table         = 'usuarios2';
    protected $primaryKey    = 'id';
    protected $returnType    = Cliente::class;
    protected $useTimestamps = false;
    protected $allowedFields = [
        'nombre', 'estado', 'correo', 'telefono', 'movil', 'cedula', 'pasarela', 'codigo',
        'direccion_principal', 'sucursal', 'tipo_persona', 'origen', 'notas', 'creado_en',
    ];

    /** Tipos de persona (F2-1). */
    public const TIPOS_PERSONA = ['FISICA', 'MORAL'];

    // F2-1: validación del alta y la edición (antes no había ninguna). Los largos son los de las columnas.
    protected $validationRules = [
        'nombre'       => 'required|max_length[400]',
        'tipo_persona' => 'permit_empty|in_list[FISICA,MORAL]',
        'origen'       => 'permit_empty|max_length[60]',
        'codigo'       => 'permit_empty|max_length[15]',
        'telefono'     => 'permit_empty|max_length[50]',
        'cedula'       => 'permit_empty|max_length[100]',
        'estado'       => 'permit_empty|in_list[ACTIVO,SUSPENDIDO,RETIRADO]',
        'sucursal'     => 'permit_empty|is_natural_no_zero',
    ];

    protected $validationMessages = [
        'nombre'       => ['required' => 'Indica el nombre del cliente.', 'max_length' => 'El nombre es demasiado largo.'],
        'tipo_persona' => ['in_list' => 'Tipo de persona no válido (física o moral).'],
        'origen'       => ['max_length' => 'El origen es demasiado largo (máx. 60).'],
        'codigo'       => ['max_length' => 'El código de cliente es demasiado largo (máx. 15).'],
        'telefono'     => ['max_length' => 'El teléfono es demasiado largo (máx. 50).'],
        'cedula'       => ['max_length' => 'El número de identificación es demasiado largo (máx. 100).'],
        'estado'       => ['in_list' => 'Estado no válido.'],
        'sucursal'     => ['is_natural_no_zero' => 'Sucursal no válida.'],
    ];

    /**
     * Lista de clientes visibles para las sucursales del usuario.
     *
     * Reemplaza a Model_clientes::get_all_clientes, get_clientes y
     * get_clientes_retirados, que traían u.* con un JOIN a tblavisouser sin
     * usar y "GROUP BY ta.cliente": los clientes sin tblavisouser (NULL) se
     * juntaban en una sola fila, y MySQL 8 rechaza ese GROUP BY.
     *
     * @param string|null $estado         null = todos
     *
     * @return list<ClienteListado>
     */
    public function listado(?string $estado): array
    {
        $builder = $this->db->table('usuarios2 u')
            ->select('u.id, u.nombre, u.estado, u.direccion_principal, u.movil, u.correo, su.sucursal, su.color_su')
            ->join('sucursal su', 'su.id = u.sucursal')
            ->orderBy('u.id', 'ASC');
        // Solo clientes de las sucursales del usuario (antes usaba t.sucursal sin unir
        // tblservicios: error 500 para cualquier usuario sin todas las sucursales).
        FiltroSucursal::aplicar($builder, 'u.sucursal');

        if ($estado !== null) {
            $builder->where('u.estado', $estado);
        }

        return array_map(ClienteListado::desdeFila(...), $builder->get()->getResultArray());
    }
}
