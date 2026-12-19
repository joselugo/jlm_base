<?php

namespace App\Models;

use CodeIgniter\Model;

#[\AllowDynamicProperties]
class Model_bdatabase extends Model
{
	var $db1;
	function __construct()
	{
		$db1 = \Config\Database::connect('default');
		$this->db1 = $db1;
	}

	public function get_tables_database()
	{
		$builder = $this->db1->table('information_schema.tables');
		$builder->select('table_name,table_rows,data_length');
		$builder->where('table_schema', $this->db1->getDatabase()); // F2-1: la base configurada (antes 'Mikrowisp6', que no existe)
		$query = $builder->get();
		if ($query != false) {
			return $query->getResult();
		} else {
			return false;
		}
	}

	public function get_size_MB()
	{
		$builder = $this->db1->table('information_schema.TABLES');
		$builder->select('table_schema as database, ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as Tamaño');
		$builder->where('table_schema', $this->db1->getDatabase()); // F2-1: la base configurada (antes 'Mikrowisp6', que no existe)
		$query = $builder->get();
		return $query ? $query->getRow() : false;
	}

	// =============================================== System ====================================
	public function get_log_conexion()
	{
		$builder = $this->db1->table('logsistema');
		$builder->select('count(id) as total');
		$builder->where('tipolog', 1);
		$query = $builder->get();
		return $query ? $query->getRow() : false;
	}

	public function get_emails()
	{
		$builder = $this->db1->table('mail');
		$builder->select('count(id) as total');
		$query = $builder->get();
		return $query ? $query->getRow() : false;
	}

	public function get_log_sistema()
	{
		$builder = $this->db1->table('logsistema');
		$builder->select('count(id) as total');
		$builder->where('tipolog', !1);
		$query = $builder->get();
		return $query ? $query->getRow() : false;
	}

	public function purgeconexion($where)
	{
		$builder = $this->db1->table('logsistema');
		$builder->where('tipolog', 1);
		$builder->where('fechalog <', $where);
		return $builder->delete() ? true : false;
	}

	public function purgeemail($where)
	{
		$builder = $this->db1->table('mail');
		$builder->where('fechalog <', $where);
		return $builder->delete() ? true : false;
	}

	public function purgesistema($where)
	{
		$builder = $this->db1->table('logsistema');
		$builder->where('tipolog', !1);
		$builder->where('fechalog <', $where);
		return $builder->delete() ? true : false;
	}
}
