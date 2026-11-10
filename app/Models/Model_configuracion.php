<?php namespace App\Models;
use CodeIgniter\Model;
#[\AllowDynamicProperties]
class Model_configuracion extends Model {
var $db1;
    function __construct()
    {
        $db1 = \Config\Database::connect('default');
        $this->db1=$db1;
    }



    function get_cron_pantalla()
    {
        $builder = $this->db1->table('tblconfiguration');
        $builder->where('setting','cron_pantalla');            
         $query=$builder->get();
        if($query != false){
            $row=$query->getRow();
            return $row->value;
        }
        else return false;
    }

     function get_cron_factura()
    {
        $builder = $this->db1->table('tblconfiguration');
        $builder->where('setting','cron_factura');            
         $query=$builder->get();
        if($query != false){
            $row=$query->getRow();
            return $row->value;
        }
        else return false;
    }

     function get_cron_corte()
    {
        $builder = $this->db1->table('tblconfiguration');
        $builder->where('setting','cron_corte');            
         $query=$builder->get();
        if($query != false){
            $row=$query->getRow();
            return $row->value;
        }
        else return false;
    }
    public function get_configuracion(array $ids)
    {
        $builder = $this->db1->table('tblconfiguration');
        $builder->select('*');
        foreach ($ids as $key => $value) {
            $key == 0 ? $builder->where('id', $value) : $builder->orWhere('id', $value);
        }
        $query = $builder->get();
        $values = $query->getResultArray();
        $values = array_column($values, "value");
        return $values ?: false;
    }
    public function get_configuracion_name(array $ids)
    {
        $valores = array();
        $builder = $this->db1->table('tblconfiguration');
        $builder->select('*');
        foreach ($ids as $key => $value) {
            $key == 0 ? $builder->where('id', $value) : $builder->orWhere('id', $value);
        }
        $query = $builder->get();
        $values = $query->getResultArray();
        foreach ($values as $key => $value) {
            $valores[$value['setting']] = $value['value'];
        }
        return $valores ?: false;
    }
    public function update_batch(array $data, string $columna)
    {
        $builder = $this->db1->table('tblconfiguration');
        $builder->updateBatch($data, $columna);
        $result = $this->db1->affectedRows();
        return $result ? true : false;
    }
    public function get_pasarelas()
    {
        $builder = $this->db1->table('pasarelaotros');
        $builder->select('*');
        $builder->orderBy('id ASC');
        $query = $builder->get();
        return $query ? $query->getResult() : false;
    }
    public function new_pasarela_otros(array $data)
    {
        $builder = $this->db1->table('pasarelaotros');
        $builder->insert($data);
        $result = $this->db1->affectedRows();
        $id = $this->db1->insertID();
        return $result ? $id : false;
    }
    public function get_pasarela_otro(string $id)
    {
        $builder = $this->db1->table('pasarelaotros');
        $builder->select('*');
        $builder->where('id', $id);
        $query = $builder->get();
        return $query ? $query->getRow() : false;
    }
    public function update_pasarela_otro(string $id, array $data)
    {
        $builder = $this->db1->table('pasarelaotros');
        $builder->where('id', $id);
        $builder->update($data);
        $result = $this->db1->affectedRows();
        return $result > 0 ? true : false;
    }
    public function delete_pasarela_otros($id)
    {
        $builder = $this->db1->table('pasarelaotros');
        $builder->where('id', $id);
        return $builder->delete() ? true : false;
    }
    public function get_departamentos()
    {
        $builder = $this->db1->table('departamentos');
        $builder->select('id,dp,dsp,maildp');
        $builder->orderBy('id ASC');
        $query = $builder->get();
        return $query ? $query->getResult() : false;
    }
    public function get_sms()
    {
        $builder = $this->db1->table('smsconfig');
        $builder->select('*');
        $builder->where('id', 2);
        $query = $builder->get();
        return $query ? $query->getRow() : false;
    }
    public function update_sms($id, $data)
    {
        $builder = $this->db1->table('smsconfig');
        $builder->where('id', $id);
        $builder->update($data);
        $result = $this->db1->affectedRows();
        return $result > 0 ? true : false;
    }
    public function save_google($id, $data)
    {
        $builder = $this->db1->table('tblconfiguration');
        $builder->where('id', $id);
        $builder->update($data);
        $result = $this->db1->affectedRows();
        return $result > 0 ? true : false;
    }
    public function delete_sucursal($id){
        $builder = $this->db1->table('sucursal');
        $builder->where('id', $id);
        return $builder->delete() ? true : false;
    }
}
