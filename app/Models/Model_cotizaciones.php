<?php namespace App\Models;
use CodeIgniter\Model;
#[\AllowDynamicProperties]
class Model_cotizaciones extends Model{
     var $db1;
    var $db2;
    public function __construct(){
       $db1 = \Config\Database::connect('default');
        $this->db1=$db1;

        $db2 = \Config\Database::connect('version5');
        $this->db2=$db2;


    }

    function getAll($where_permiso_sucursal,$estado){
       $builder = $this->db1->table('cotizaciones c');
       $builder->select('c.*,c.id as id_cotizacion');
     
       //$builder->join('usuarios2 u','c.idcliente = u.id');
        $builder->where($where_permiso_sucursal);
        //$builder->groupBy('t.idcliente');                  
       $builder->orderBy('c.id ASC');
        
        $query=$builder->get();
        if($query != false) return $query->getResult();
        else return false;
    }

     function getAll_cliente_cot($id_cliente){
       $builder = $this->db1->table('usuarios2'); 
       $builder->select('*');
       $builder->where("id",$id_cliente);
        //$builder->groupBy('t.idcliente');                  
       
         $query=$builder->get();
        if($query != false) return $query->getRow();
        else return false;
    }

         function check_permiso_cot($where,$id){
       $builder = $this->db1->table('cotizaciones');    
       $builder->select('*');
       $builder->where('id',$id);
       $builder->where($where);                  
       
       if($builder->countAllResults()>0) return true;
        else return false;

    }

    function get_all_productos(){
       $builder = $this->db1->table('productos_tools'); 
       $builder->select('*');
       //$builder->where('tipo','otro');                  
       $builder->orderBy('id ASC');
   

         $query=$builder->get();
        if($query != false) return $query->getResult();
        else return false;
    }


    function get_all_productos_by_id($id_producto){
       $builder = $this->db1->table('productos_tools');
       $builder->select('*');
       //$builder->where('tipo','otro'); 
       $builder->where('id',$id_producto);                 
       $query=$builder->get();
        if($query != false) return $query->getResult();
        else return false;
    }


    function get_cot_items($idcotizacion){
       $builder = $this->db1->table('cotizaciones_items');
       $builder->select('*');
       $builder->where('idcotizacion',$idcotizacion);                  
       $builder->orderBy('id ASC');
        $query = $builder-> get();

        if($query != false) return $query->getResult();
        else return false;
    }


      function save_new_producto($data){
       $builder = $this->db1->table('productos_tools');
       $builder->insert($data);
       if($this->db1->affectedRows()>0)return true;
       else return false;

    }

        function save_new_cotizacion($data){

       $builder = $this->db1->table('cotizaciones');
       $builder->insert($data);
       if($this->db1->affectedRows()>0)return true;
       else return false;

    }

        function update_cotizacion($arrayName,$id_cot){
       $builder = $this->db1->table('cotizaciones');
       $builder->where('id', $id_cot);
       $query=$builder->update($arrayName); 

       if($this->db1->affectedRows()>0)return true;
       else return false;

    }

      function save_items($carrito,$idcotizacion){

          $builder = $this->db1->table('cotizaciones_items');
          for ($i=0; $i <count($carrito) ; $i++) {
            $data_base = array(
               'idcotizacion' => $idcotizacion,
               'idproducto' => $carrito[$i]['idproducto'],
               'producto' => $carrito[$i]['producto'],
               'descripcion' => $carrito[$i]['descripcion'],
               'cantidad' => $carrito[$i]['cantidad'],
               'unidad' => $carrito[$i]['unidad'],
               'subtotal' =>  $carrito[$i]['subtotal']
               );

              $query=$builder->insert($data_base); 
              
           }
           return true;  

       

    }

      function save_items_factura($arrayName){

          $builder = $this->db1->table('facturaitems');
         $query=$builder->insert($arrayName); 
          if($this->db1->affectedRows()>0)return true;
          else return false; 

       

    }

       function update_correo_cliente($id_cliente,$correo){
       $builder = $this->db1->table('usuarios2');
       $builder->where('id', $id_cliente);
       $query=$builder->update(array('correo' => $correo )); 

       if($this->db1->affectedRows()>0)return true;
       else return false;

    }

      function delete_cot($id){
         $builder = $this->db1->table('cotizaciones');
        $query=$builder->delete(array('id' => $id)); 
        if($this->db1->affectedRows()>0)return true;
       else return false;

    }



    public function get_cotizacion_by_id($id_cot){
       $builder = $this->db1->table('cotizaciones');
       $builder->select('*');
       $builder->where('id',$id_cot);               
        $query = $builder->get();

       if($this->db1->affectedRows()>0) return $query->getResult();
       else return false;
        
    }

    function delete_cot_items($id){
        $builder = $this->db1->table('cotizaciones_items');
        $query=$builder->delete(array('idcotizacion' => $id)); 

         if($query) return true;
        else return false;
    }
    function get_cotizaciones_data($id_cotizacion,$where){
       $builder = $this->db1->table('cotizaciones');
       $builder->select('*');
       $builder->where('id',$id_cotizacion);
        $builder->where($where);               
        $query = $builder-> get();

         if($this->db1->affectedRows()>0) return $query->getResult();
       else return false;
         
    }

       function getItemsCot($id_cotizacion){
        $builder = $this->db1->table('cotizaciones_items');
       $builder->select('*');
       $builder->where('idcotizacion',$id_cotizacion);               
        $query = $builder-> get();

         if($this->db1->affectedRows()>0) return $query->getResult();
       else return false;
         
    }

      function get_ultimo_id(){
      $builder = $this->db1->table('cotizaciones');  
      $builder->select("MAX(id) as ultimo");
      $query=$builder->get();
        if($query != false) return $query->getRow();
        else return false;

    }


 




     
     













     function insert_factura($array){
        $builder = $this->db1->table('facturas');
        $query=$builder->insert($array); 
       if($this->db1->affectedRows()>0)return true;
       else return false;

    }

     function update_numero_legal($numero_legal){
      $builder = $this->db1->table('tblconfiguration');
      $builder->where('setting', "nfacturalegal");
       $query=$builder->update(array('value' => $numero_legal)); 

       if($this->db1->affectedRows()>0)return true;
       else return false;

    }


     function update_cotizacion_parametros($id_cot,$nfactura){
      $builder = $this->db1->table('cotizaciones');
      $builder->where('id', $id_cot);
       $query=$builder->update(array('estado' =>1,'nfactura' => $nfactura)); 

        
       if($this->db1->affectedRows()>0)return true;
       else return false;


    }

     function get_ultima_factura(){
       $builder = $this->db1->table('facturas');
      $builder->select("MAX(id) as ultimo");         
        $query = $builder-> get();

        if($this->db1->affectedRows()>0)return $query->getRow();
        else return false;

    }















    

}