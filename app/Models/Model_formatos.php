<?php namespace App\Models;
use CodeIgniter\Model;
#[\AllowDynamicProperties]
class Model_formatos extends Model{

  var $db1;
    function __construct()
    {
        $db1 = \Config\Database::connect('default');
        $this->db1=$db1;
    }










        function get_facturas_by_cliente($id_cliente){
        $builder = $this->db1->table('facturas');
        $builder->selectSum('total');
        $builder->where('idcliente', $id_cliente);
        $builder->where('estado', 'No pagado');  
                   
        $query=$builder->get();
        if($query != false) return $query->getRow();
        else return false;
    }

      function get_facturas_by_cliente2($id_cliente){
         $builder = $this->db1->table('facturas');
        $builder->select('*');
        $builder->where('idcliente', $id_cliente);
        $builder->where('estado', 'No pagado');  
                   
        $query=$builder->get();
        if($query != false) return $query->getResult();
        else return false;
    }

       function get_ultimo_id(){
        $builder = $this->db1->newQuery();
        $builder->select("id_lista_facturas, MAX(id_lista_facturas) ultimo");
        $builder->from('lista_facturas');          
        $query = $builder->get();

        if($query->getNumRows()>0){
           $row=$query->getRow();
           $ultimo=$row->ultimo;
           return $ultimo;
        }else{
            return false;
        }
    	}

	public function get_formato_factura(){
   	 $builder = $this->db1->table('formatos');
   	 $builder->select('*');
   	 $builder->where('id', 8);
   	 $query = $builder->get();
   	 return $query ? $query->getResult() : false;
 	 }
  	
	public function get_formato_recibo(){
   	 $builder = $this->db1->table('formatos');
   	 $builder->select('*');
   	 $builder->where('tipoaviso', 'recibo');
   	 $query = $builder->get();
   	 return $query ? $query->getResult() : false;
  	}

  	public function get_formato_recibopos(){
   	 $builder = $this->db1->table('formatos');
   	 $builder->select('*');
   	 $builder->where('tipoaviso', 'recibopos');
   	 $query = $builder->get();
   	 return $query ? $query->getResult() : false;
  	}

  	public function save_formato($id, $data){
   	 $builder = $this->db1->table('formatos');
   	 $builder->where('id', $id);
   	 $builder->update($data);
   	 $result = $this->db1->affectedRows();
   	 return $result >= 0 ? true : false;
  	}

  	public function id_prueba_factura(){
    	 $builder = $this->db1->table('facturas');
    	 $builder->selectMax('id');
    	 $query = $builder->get();
    	 if ($query) {
    	   return $query->getResult()[0]->id;
    	 } else {
      	   return false;
    	 }
  	}

	 public function id_prueba_factura_operacion(){
   	 $builder = $this->db1->table('operaciones');
    	$builder->selectMax('nfactura');
    	$query = $builder->get();
    	if ($query) {
      	return $query->getResult()[0]->nfactura;
    	} else {
      	return false;
    	}
  	}
	 public function get_formato_edit($idformato)
  {
    $builder = $this->db1->table('formatos');
    $builder->select('*');
    $builder->where('id', $idformato);
    $query = $builder->get();
    return $query ? $query->getResult() : false;
  }	  public function get_primer_sucursal($where){
  	  $builder = $this->db1->table('sucursal');
  	  $builder->select('id');
 	   $builder->where($where);
  	  $builder->limit(1);
 	   $builder->orderBy('id', 'ASC');
 	   $query = $builder->get();
 	 return $query ? $query->getResult() : false;
 	 }
	 public function get_formatos(){
    $builder = $this->db1->table('tipoformato');
    $builder->select('id,descripcion');
    $builder->orderBy('id ASC');
    $query = $builder->get();
  return $query ? $query->getResult() : false;
  }
	 public function get_documentos($idtipoformato,$idsucursal){
    $builder = $this->db1->table('formatos f');
    $builder->select('f.id,f.tipoaviso');
    $builder->where('idtipoformato',$idtipoformato);
    $builder->where('idsucursal',$idsucursal);
    $builder->orderBy('id ASC');
    $query = $builder->get();
  return $query ? $query->getResult() : false;
  }

public function get_formato_install($idsucursal)
  {
    $builder = $this->db1->table('formatos');
    $builder->select('*');
    $builder->where('tipoaviso', 'instalacion');
    $builder->where('idsucursal', $idsucursal);
    $query = $builder->get();
    return $query ? $query->getResult() : false;
  }

}