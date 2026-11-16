<?php namespace App\Models;
use CodeIgniter\Model;
#[\AllowDynamicProperties]
class Model_reportes extends Model {
 var $db1;
	function __construct()
	{
		$db1 = \Config\Database::connect('default');
		$this->db1=$db1;
	}


     function get_gastos_tipo(){
     	$builder = $this->db1->table('gastos_tipo');
        $builder->select('*');
        $builder->orderBy('tipo');  

         $query=$builder->get();
		if($query != false)	return $query->getResult();
		else return false;             
        
    }

     function get_all_gastos_por_tipo($fecha_inicio,$fecha_fin,$id_tipo_gasto){
     	$builder = $this->db1->table('gastos');
        $builder->select('*');
        $builder->where("tipo_gasto",$id_tipo_gasto); 
        $builder->where('fecha BETWEEN ' . $this->db1->escape($fecha_inicio) . ' AND ' . $this->db1->escape($fecha_fin));   
        
                      
        // Solo datos de las sucursales del usuario
        \App\Libraries\FiltroSucursal::aplicar($builder, 'idsucursal');
        $query = $builder-> get();

        if($query != false)	return $query->getResult();
		else return false;     
    }


     function get_gastos_tipo_restricted(){
     	$builder = $this->db1->table('gastos_tipo');
        $builder->select('*');
        $builder->where('onview',0); 
        $builder->orderBy('tipo');               
        $query = $builder -> get();

		if($query != false)	return $query->getResult();
		else return false;

    }

     function get_facturado($fecha_inicio,$fecha_fin){
        $builder = $this->db1->table('operaciones');	
        $builder->select('*');
     
        $builder->where('fecha_pago BETWEEN ' . $this->db1->escape($fecha_inicio) . ' AND ' . $this->db1->escape($fecha_fin));  
                      
        // Solo datos de las sucursales del usuario
        if (!\App\Libraries\FiltroSucursal::todas()) { $builder->where('idcliente IN (SELECT id FROM usuarios2 WHERE ' . \App\Libraries\FiltroSucursal::sql('sucursal') . ')', null, false); }
        $query=$builder->get();
		if($query != false)	return $query->getResult();
		else return false;  

    }

       function get_ingresos($fecha_inicio,$fecha_fin){
       	 $builder = $this->db1->table('gastos');
        $builder->select('*');
         $builder->where('fecha BETWEEN ' . $this->db1->escape($fecha_inicio) . ' AND ' . $this->db1->escape($fecha_fin));  
         $builder->where("tipo","ingreso"); 


       // Solo datos de las sucursales del usuario
       \App\Libraries\FiltroSucursal::aplicar($builder, 'idsucursal');
       $query=$builder->get();
		if($query != false)	return $query->getResult();
		else return false;  
    }

    function get_total_tipo($id_tipo_gasto,$fecha_inicio,$fecha_fin){
        $builder = $this->db1->table('gastos');	
        $builder->select('*');
        $builder->where("tipo_gasto",$id_tipo_gasto); 
        $builder->where('fecha BETWEEN ' . $this->db1->escape($fecha_inicio) . ' AND ' . $this->db1->escape($fecha_fin));   
        
                      
        // Solo datos de las sucursales del usuario
        \App\Libraries\FiltroSucursal::aplicar($builder, 'idsucursal');
        $query=$builder->get();
		if($query != false)	return $query->getResult();
		else return false;  
    }


      function get_all_login(){
      	$builder = $this->db1->table('login');
        $builder->select('*'); 
        $builder->where('estado',"Habilitado"); 
        $builder->orderBy('nombre');               
        $query = $builder -> get();

        $query=$builder->get();
		if($query != false)	return $query->getResult();
		else return false;

    }




}