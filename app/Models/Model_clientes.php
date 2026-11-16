<?php

namespace App\Models;

use CodeIgniter\Model;

#[\AllowDynamicProperties]
class Model_clientes extends Model
{
	var $db1;
	var $db2;
	function __construct()
	{
		$db1 = \Config\Database::connect('default');
		$this->db1 = $db1;
	}


	/**
	 * Buscador global (Clientes::searchcliente). F2-0a4 (N46, D7): antes recibía el WHERE ya armado con
	 * el término concatenado (inyección SQL), unía tblservicios/tblavisouser/server y agrupaba por u.id
	 * (falla con ONLY_FULL_GROUP_BY). Ahora solo usuarios2, término por parámetro en nombre, móvil o
	 * correo, filtro por sucursal del operador y sin GROUP BY (una fila por cliente).
	 */
	public function get_all_search(string $termino, int $limite = 20): array
	{
		$builder = $this->db1->table('usuarios2 u');
		$builder->select('u.id, u.nombre, u.movil, u.correo, u.direccion_principal');
		$builder->groupStart()
			->like('u.nombre', $termino)
			->orLike('u.movil', $termino)
			->orLike('u.correo', $termino)
			->groupEnd();
		\App\Libraries\FiltroSucursal::aplicar($builder, 'u.sucursal');
		$builder->orderBy('u.nombre', 'ASC');
		$builder->limit($limite);
		$query = $builder->get();
		return $query ? $query->getResult() : [];
	}

	function get_user_data($id_cliente, $where_permiso_nodo = null)
	{

		$builder = $this->db1->table('usuarios2 u');
		// F2-0a4 (D4): sin JOIN a tblavisouser (era INNER: un cliente sin esa fila no tenía ficha).
		$builder->select('u.*, u.id as id_user');
		// Solo clientes de las sucursales del usuario (antes recibía "t.sucursal ..." sin unir
		// tblservicios: error 500 para usuarios sin todas las sucursales). $where_permiso_nodo ya no se usa.
		\App\Libraries\FiltroSucursal::aplicar($builder, 'u.sucursal');
		$builder->where('u.id', $id_cliente);


		$query = $builder->get();
		if ($query != false)	return $query->getRow();
		else return false;
	}


	function get_user_private($id_cliente)
	{
		$builder = $this->db1->table('tbldatauserprivate');
		$builder->select('*');
		$builder->where('iduser', $id_cliente);
		$query = $builder->get();
		if ($query != false)	return $query->getRow();
		else return false;
	}

	public function get_tipodocumento()
	{

		$builder = $this->db1->table('tipodocumento');
		$builder->select('*');
		$builder->orderBy('id', "ASC");
		$query = $builder->get();
		if ($query != false)	return $query->getResult();
		else return false;
	}

	public function get_documentos_by_cliente($id_socio, $tipo, $permiso)
	{

		$builder = $this->db1->table('documentos do');
		$builder->select('do.*,cli.id as id_socio');
		$builder->join('usuarios2 cli', 'cli.id = do.idcliente');
		$builder->join('tipodocumento ti', 'ti.id = do.tipo');
		$builder->where('cli.id', $id_socio);
		$builder->where('do.tipo', $tipo);
		//$builder->where($permiso);
		$builder->orderBy('do.id', "ASC");
		$query = $builder->get();
		if ($query != false)	return $query->getResult();
		else return false;
	}


	public function new_usuario($data)
	{
		$builder = $this->db1->table('usuarios2');
		$builder->insert($data);
		$result = $this->db1->affectedRows();
		$id = $this->db1->insertID();
		return $result ? $id : false;
	}
	// inicio funciones usuarios2

	public function delete_join_facturas_items($idcliente)
	{
		// F2-0a4: filtraba "f.id = <idcliente>" (concatenado): borraba los items de la factura cuyo id
		// coincidía con el id del cliente, no los de sus facturas. Ahora f.idcliente con parámetro.
		$this->db1->query("
			DELETE i.* FROM facturaitems i
			INNER JOIN
				 facturas f ON i.idfactura = f.id
			WHERE
				 f.idcliente = ?
		", [(int) $idcliente]);
		$result = $this->db1->affectedRows();
		return  $result >= 0 ? true : false;
	}
	public function delete_facturas($idcliente)
	{
		$builder = $this->db1->table('facturas');
		$builder->where('idcliente', $idcliente);
		return $builder->delete() ? true : false;
	}
	public function delete_saldos($idcliente)
	{
		$builder = $this->db1->table('saldos');
		$builder->where('iduser', $idcliente);
		return $builder->delete() ? true : false;
	}
	public function delete_operaciones($idcliente)
	{
		$builder = $this->db1->table('operaciones');
		$builder->where('idcliente', $idcliente);
		return $builder->delete() ? true : false;
	}
	public function delete_usuario($idcliente)
	{
		$builder = $this->db1->table('usuarios2');
		$builder->where('id', $idcliente);
		return $builder->delete() ? true : false;
	}
	public function update_cliente($id_cliente, $data_cliente)
	{
		$builder = $this->db1->table('usuarios2');
		$builder->where('id', $id_cliente);
		$builder->update($data_cliente);
		$result = $this->db1->affectedRows();
		return $result;
	}
	public function update_cliente_private($id_cliente, $data_cliente)
	{
		$builder = $this->db1->table('tbldatauserprivate');
		$builder->where('iduser', $id_cliente);
		$builder->update($data_cliente);
		$result = $this->db1->affectedRows();
		return $result;
	}

	public function insert_cliente_private($data_cliente)
	{
		$builder = $this->db1->table('tbldatauserprivate');
		$builder->insert($data_cliente);
		$result = $this->db1->affectedRows();
		return $result;
	}

	public function check_folio_tabla_private($id_cliente)
	{
		$builder = $this->db1->table('tbldatauserprivate');
		$builder->select('*');
		$builder->where('iduser', $id_cliente);

		if ($builder->countAllResults() > 0) return true;
		else return false;
	}
	public function update_almacen($idcliente, $data)
	{
		$builder = $this->db1->table('almacen');
		$builder->where('userid', $idcliente);
		$builder->update($data);
		$result = $this->db1->affectedRows();
		return $result > 0 ? true : false;
	}
	function get_user_data_retirado($id_cliente)
	{

		$builder = $this->db1->table('usuarios2 u');
		// F2-0a4 (D4): sin JOIN a tblavisouser (zona y avatar eran ISP).
		$builder->select('u.*,u.id as id_user,u.direccion_principal direccion');
		$builder->where('u.id', $id_cliente);
		$query = $builder->get();
		if ($query != false)	return $query->getRow();
		else return false;
	}

	// END funciones de usuarios2

	public function get_historial_personal($idusuario)
	{
		$builder = $this->db1->table('logsistema');
		$builder->select('*');
		$builder->where('operador', $idusuario);
		$builder->orderBy('id DESC');
		$builder->limit(50);
		$query = $builder->get();
		return $query ? $query->getResult() : false;
	}
	public function get_sms_cliente(int $idcliente)
	{
		$builder = $this->db1->table('smsmensajes');
		$builder->select('*');
		$builder->where('user', $idcliente);
		$builder->orderBy('id DESC');
		$query = $builder->get();
		return $query ? $query->getResult() : false;
	}
	public function get_notas_cliente(int $idcliente)
	{
		$builder = $this->db1->table('notas n');
		$builder->select("n.*,IF(l.nombre='','Usuario eliminado',l.nombre) nombre");
		$builder->join('login l', 'n.idoperador=l.id', 'left');
		$builder->where('n.idcliente', $idcliente);
		$builder->orderBy('n.id DESC');
		$query = $builder->get();
		return $query ? $query->getResult() : false;
	}
	public function delete_nota(int $id)
	{
		$builder = $this->db1->table('notas');
		$builder->where('id', $id);
		return $builder->delete() ? true : false;
	}
	public function get_nota($id)
	{
		$builder = $this->db1->table('notas');
		$builder->select('*');
		$builder->where('id', $id);
		$query = $builder->get();
		return $query ? $query->getRow() : false;
	}
	public function new_nota($data)
	{
		$builder = $this->db1->table('notas');
		$builder->insert($data);
		$result = $this->db1->affectedRows();
		$id = $this->db1->insertID();
		return $result ? $id : false;
	}
	public function new_documento($data)
	{
		$builder = $this->db1->table('documentos');
		$builder->insert($data);
		$result = $this->db1->affectedRows();
		$id = $this->db1->insertID();
		return $result ? $id : false;
	}
	public function edit_documento($id, $data)
	{
		$builder = $this->db1->table('documentos');
		$builder->where('id', $id);
		$builder->update($data);
		$result = $this->db1->affectedRows();
		return $result > 0 ? true : false;
	}
	public function get_documento($id)
	{
		$builder = $this->db1->table('documentos');
		$builder->select('*');
		$builder->where('id', $id);
		$query = $builder->get();
		return $query ? $query->getRow() : false;
	}
	public function get_documentos_cliente()
	{
		$builder = $this->db1->table('documentos d');
		$builder->select('d.*,l.nombre');
		$builder->join('login l', "d.operador=l.id", "left");
		$builder->orderBy('d.id DESC');
		$query = $builder->get();
		return $query ? $query->getResult() : false;
	}
	public function delete_documento($id)
	{
		$builder = $this->db1->table('documentos');
		$builder->where('id', $id);
		return $builder->delete() ? true : false;
	}
}
