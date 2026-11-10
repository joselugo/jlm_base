<?php namespace App\Models;
use CodeIgniter\Model;
#[\AllowDynamicProperties]
class Model_calendario extends Model{

 var $db1;
    function __construct()
    {
        $db1 = \Config\Database::connect('default');
        $this->db1=$db1;
    }

    function get_eventos($sucursal,$where_permiso){

        $builder = $this->db1->table('calendar c');
        $builder->select('c.*,u.nombre');
        $builder->join('usuarios2 u', 'u.id=c.id_cliente');
        // La sucursal elegida en pantalla solo acota; siempre se limita a las del usuario
        // (antes "sucursal=2" mostraba esa sucursal aunque el usuario no la tuviera, y
        // "TODOS" daba error 500 por la columna sucursal ambigua). $where_permiso ya no se usa.
        if($sucursal!="TODOS"){$builder->where("c.sucursal",(int)$sucursal);}
        \App\Libraries\FiltroSucursal::aplicar($builder, "c.sucursal");
        $query=$builder->get();
        if($query != false) return $query->getResult();
        else return false;

    }




        function get_tipos(){
        $builder = $this->db1->table('calendar_tipos');
        $builder->select('*');
     
                   
        $query=$builder->get();
        if($query != false) return $query->getResult();
        else return false;
    }


    function get_evento_by_id($id){
        $builder = $this->db1->table('calendar c');
        $builder->select('c.title, u.nombre,u.id as id_cliente');
        $builder->join('usuarios2 u',"c.id_cliente = u.id");  
        $builder->where('c.id',$id); 
                   
       $query=$builder->get();
        if($query != false) return $query->getRow();
        else return false;
    }





       function get_pagos(){
        $builder = $this->db1->newQuery();
        $builder->select('*');
        $builder->from('fecha_egresos_pagos');        
        $builder->where('estatus',0); 
                   
        $query = $builder->get();

        if($query->getNumRows()>0){
            return $query->getResult();
        }else{
            return false;
        }
    }


    function new_evento($title,$startdate,$enddate,$allDay,$color,$id_cliente,$sucursal){
         $data = array(
        'id_cliente' => $id_cliente,
        'title' => $title,
         'descripcion' => "Ingrese una descripcion",
        'startdate' =>  $startdate,
        'enddate' => $startdate,
        'allDay' => "false",
        'color' => $color,
        'sucursal' => $sucursal
     );


        $builder = $this->db1->table('calendar');
        $builder->insert($data);
        if($this->db1->affectedRows()>0)return true;
        else return false;
    }

    function update_evento($startdate,$enddate,$id,$sucursal){
         $data = array(
        'startdate' =>  $startdate,
        'enddate' => $enddate,
        'sucursal' => $sucursal
     );


        $builder = $this->db1->table('calendar');
        $builder->where('id', $id);
        if($builder->update($data))return true;
        else return false;
    }



      function update_pagos_egresos($startdate,$enddate,$id){
        $builder = $this->db1->newQuery();
         $data = array(
        'start' =>  $startdate,
        'end' => $enddate
        );
       $builder->where('id', $id);
        $query=$builder->update('fecha_egresos_pagos', $data); 
        if($query){
            return true;
        }else{
            return false;
        }
    }

    function update_pago($id,$fecha){
        $builder = $this->db1->newQuery();
         $data = array(
        'start' =>  $fecha,
     );
        $builder->where('id', $id);
        $query=$builder->update('fecha_egresos_pagos', $data); 
        if($query){
            return true;
        }else{
            return false;
        }
    }

    function update_title($title,$descripcion,$id,$id_cliente,$sucursal){
        
        $builder = $this->db1->table('calendar');
        $builder->where('id', $id);
        if($builder->update(['title'=>$title, 'id_cliente' => $id_cliente ,    
        'descripcion' => $descripcion,'sucursal' => $sucursal]))return true;
        else return false;
    }




     function update_descripcion_pagos($descripcion,$id){
        $builder = $this->db1->newQuery();
         $data = array(
        'descripcion' => $descripcion
     );
        
        $builder->where('id', $id);
        $query=$builder->update('fecha_egresos_pagos', $data); 

        if($query){
            return true;
        }else{
            return false;
        }
    }

    
        public function delete_evento($id)
    {   
        $builder = $this->db1->table('calendar');
        $builder->where('id', $id); 
        if($builder->delete()) return true;
        else return false;
    }
    

    
       function get_ultimo_id(){
        $builder = $this->db1->table('calendar');
        $builder->select('MAX(id) as ultimo');
        $query=$builder->get();
        if($query->getRow()->ultimo>0)return $query->getRow();
        else return false;

    }

    /**
     * Clientes cuyo nombre contiene $termino, de las sucursales del usuario.
     * F2-0a2: antes recibía un WHERE armado con el texto del usuario (inyección SQL) y exigía
     * servicio ISP (INNER JOIN a tblservicios/server/tblavisouser): un cliente sin servicio no aparecía.
     */
     function getAll_search(string $termino){
        $termino = trim($termino);
        if ($termino === '') {
            return false;
        }
        $builder = $this->db1->table('usuarios2 u');
        $builder->select('u.*');
        $builder->like('u.nombre', $termino);
        \App\Libraries\FiltroSucursal::aplicar($builder, 'u.sucursal');

        $query = $builder->get();

        if($query->getNumRows()>0){
            return $query->getResult();
        }else{
            return false;
        }
    }

          function get_log_calendario($tipo){
        $builder = $this->db1->table('logsistema lo');    
        $builder->select('lo.*,l.nombre as operador');
        $builder->join('login l','l.id = lo.operador');
        $builder->where('lo.tipo',$tipo);                  
        $builder->orderBy('id ASC');
     
        $query=$builder->get();
        if($query != false) return $query->getResult();
        else return false;
    }




}