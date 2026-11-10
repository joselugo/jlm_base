<section class="content">
<div class="box">
            <div class="box-header with-border" style="border-bottom: 4px #bbbbbb; background-color: #ebe7e7">
              <h5 class="box-title" style="text-transform: uppercase; font-size: 13px;"><b><i class="fa fa-user"></i> <?php echo $nombres?> <small><b>(#<?php echo $id;?>)</b></small></b></h5>

              <div class="box-tools pull-right">
                <a class="btn btn-xs btn-danger" id="close-box" data-toggle="tooltip" data-placement="bottom" data-original-title="Volver a lista de clientes"><i class="fa fa-times"></i></a>
              </div>
              <!-- /.box-tools -->
            </div>
            <!-- /.box-header -->
            <div class="box-body">
              <!-- Custom Tabs -->
<div class="row">
  <div class="nav-tabs-custom" style="margin: 5px; margin-top: -10px; margin-bottom: -30px; font-size: 13px;">
     <ul class="nav nav-tabs">
      <li class="active"><a href="#tab_1" data-toggle="tab"><span class="fa fa-info"></span> Datos</a></li>
      <li><a href="#tab_2" data-toggle="tab"> <span class="fa fa-list-ul"></span> Servicios</a></li>
      <li><a href="#tab_3" data-toggle="tab"> <span class="fa fa-usd"></span> Facturas</a></li>
      <li><a href="#tab_4" data-toggle="tab"> <span class="fa fa-file-o"></span> Documentos & Notas</a></li>
      <li><a href="#tab_5" data-toggle="tab"> <span class="fa fa-cog"></span> Log</a></li>
      
     </ul>
   <div class="tab-content">
     <div class="tab-pane active" id="tab_1">
      <?= view("clientes/tabs/datos_cliente") ?>
     </div><!-- /.tab-pane -->
     <div class="tab-pane" id="tab_2">
      <?= view("clientes/tabs/servicios") ?>
     </div><!-- /.tab-pane -->
     
        <div class="tab-pane" id="tab_3">
        <?php //$this->load->view("clientes/tabs/facturas") ?>
      </div><!-- /.tab-pane -->


        <div class="tab-pane" id="tab_4">
        <?php //$this->load->view("clientes/tabs/notas") ?>
      </div><!-- /.tab-pane -->

       <div class="tab-pane" id="tab_5">
        <?php //$this->load->view("clientes/tabs/log") ?>
      </div><!-- /.tab-pane -->
                                    
                                    
                                   
   </div><!-- /.tab-content -->
  </div><!-- nav-tabs-custom -->
  </div>
</div>
            <!-- /.box-body -->
 </div>   
</section> 


  
