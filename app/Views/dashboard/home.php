<h1 class="page-header col-md-12">Bienvenido <small><?= $nombre; ?></small></h1>
<div class="row">


<?php if ($permisos['WIDGET TRANSACCIONES']) : ?>
  <div class="col-xl-3 col-md-6 ">
    <div class="widget widget-stats bg-blue">
      <div class="stats-icon stats-icon-lg"><i class="fas fa-tags fa-fw"></i></div>
      <div class="stats-content">
        <div class="stats-title">TRANSACCIONES HOY</div>
        <div class="stats-number m-b-2" id="home_pagos_hoy">0</div>
        <div>Cobrado este mes <b id="home_pagos_mes">0</b></div>
        <div class="stats-progress progress">
          <div class="progress-bar bar-w-2" style="width: 0%;"></div>
        </div>
        <div class="stats-desc"><a href="#finanzas/get_transacciones">Ver transacciones <i class="fas fa-arrow-right"></i></a></div>
      </div>
    </div>
  </div>
  <?php endif; ?>
<?php if ($permisos['WIDGET FACTURAS NO PAGADAS']) : ?>
  <div class="col-xl-3 col-md-6 ">
    <div class="widget widget-stats bg-indigo">
      <div class="stats-icon stats-icon-lg"><i class="far fa-file-alt fa-fw"></i></div>
      <div class="stats-content">
        <div class="stats-title">FACTURAS VENCIDAS</div>
        <div class="stats-number  m-b-2" id="home_facturas_nopagadas">0</div>
        <div>Total De Facturas No Pagadas <b id="home_facturas_vencidas">0</b></div>
        <div class="stats-progress progress">
          <div class="progress-bar bar-w-3" style="width: 0%;"></div>
        </div>
        <div class="stats-desc"><a href="#finanzas/facturas">Ver Facturas <i class="fas fa-arrow-right"></i></a></div>
      </div>
    </div>
  </div>
 <?php endif; ?>


</div>



<div class="row errordisco" style="display: none">
  <div class="col-xl-12">
    <div class="alert alert-danger fade show" style="font-size: 13px; min-height: 50px;line-height: 25px;">
      <span class="close" data-dismiss="alert">×</span>
      <i class="fas fa-exclamation-triangle"></i> Atención Queda poco espacio en el disco duro <b>(<span class="error_disco"></span>)</b>, Puede liberar espacio desde <a href="#ajax/ajustes?action=sistema" class="alert-link">el área de mantenimiento</a> para liberar espacio.
    </div>
  </div>
</div>

<div class="row">


<?php if ($permisos['WIDGET ULTIMOS PAGOS']) : ?>
  <div class="col-xl-6 ">
    <!-- begin panel -->
    <div class="panel panel-inverse" data-sortable-id="home_ultimospagos">
      <div class="panel-heading">
        <h4 class="panel-title">Últimos pagos registrados</h4>
      </div>

      <div class="panel-body p-0">
        <div class="table-responsive m-b-0">
          <table class="table m-b-0 table-bordered table-striped" style="font-size: 11px;">
            <thead>
              <tr>
                <th>Cliente</th>
                <th style="width: 80px">Cobrado</th>
                <th>Operador</th>
                <th>Tiempo</th>
              </tr>
            </thead>
            <tbody id="home_ultimos_pagos">

            </tbody>
          </table>
        </div>
      </div>

      <div class="panel-footer text-center">
        <a href="#finanzas/get_transacciones" class="text-inverse">Ver todos <i class="fas fa-arrow-right"></i></a>
      </div>
    </div>
    <!-- end panel -->
  </div>
<?php endif; ?>

</div>
<!-- begin row -->
<div class="row">
  <!-- begin col-4 -->
  <!-- end col-4 -->
  <!-- ULTIMOS CONECTADOS -->

  <!-- end col-4 -->
</div>

<div class="row">

<?php /* Datos del equipo donde corre el panel (CPU, memoria, disco): los calcula Dashboard::get_data con este permiso */ ?>
<?php if ($permisos['WIDGET RESUMEN DEL SISTEMA']) : ?>
  <!-- begin col-4 -->
  <div class="col-xl-6 ">
    <!-- begin panel -->
    <div class="panel bg-dark" data-sortable-id="home-server">
      <div class="panel-heading">
        <h4 class="panel-title text-white">DATOS DEL SERVIDOR</h4>
      </div>
      <div class="panel-body bg-dark">
        <div class="widget-list widget-list-rounded inverse-mode">
          <!-- begin widget-list-item -->
          <a href="#" class="widget-list-item rounded-0 p-t-3">
            <div class="widget-list-media icon">
              <i class="fas fa-microchip bg-indigo text-white"></i>
            </div>
            <div class="widget-list-content">
              <div class="widget-list-title">CPU Cores</div>
            </div>
            <div class="widget-list-action text-nowrap text-grey">
              <span class="home_cores_cpu"></span>
            </div>
          </a>
          <!-- end widget-list-item -->
          <!-- begin widget-list-item -->
          <a href="#" class="widget-list-item">
            <div class="widget-list-media icon">
              <i class="fas fa-server bg-blue text-white"></i>
            </div>
            <div class="widget-list-content">
              <div class="widget-list-title">Carga promedio (1,5,15 min)</div>
            </div>
            <div class="widget-list-action text-nowrap text-grey">
              <span class="home_carga_cpu"></span>
            </div>
          </a>
          <!-- end widget-list-item -->
          <!-- begin widget-list-item -->
          <a href="#" class="widget-list-item">
            <div class="widget-list-media icon">
              <i class="far fa-chart-bar bg-aqua text-white"></i>
            </div>
            <div class="widget-list-content">
              <div class="widget-list-title">Uso de CPU</div>
            </div>
            <div class="widget-list-action text-nowrap text-grey">
              <span>
                <div class="progress progress-free" style="margin-bottom: 0;width: 180px">
                  <div class="progress-bar progress-bar-animated bg-orange progress-bar-striped home_uso_cpu" role="progressbar" style="width: 0%;">
                    <span class="progress-value home_uso_cpu2">0.00 %</span>
                  </div>
                </div>
              </span>
            </div>
          </a>
          <!-- end widget-list-item -->
          <!-- begin widget-list-item -->
          <a href="#" class="widget-list-item">
            <div class="widget-list-media icon">
              <i class="fas fa-memory bg-red text-white"></i>
            </div>
            <div class="widget-list-content">
              <div class="widget-list-title home_memoria_server">Mem.: 0 MB (Libre 0 %)</div>
            </div>
            <div class="widget-list-action text-nowrap text-grey">
              <span>
                <div class="progress" style="margin-bottom: 0px;width: 180px">
                  <div class="progress-bar bg-orange progress-bar-striped home_memoria_usado" role="progressbar" style="width: 0%;">
                    Usado
                  </div>
                  <div class="progress-bar bg-blue progress-bar-striped home_memoria_libre" role="progressbar" style="width: 0%;">
                    Libre
                  </div>
                </div>
              </span>
            </div>
          </a>
          <!-- end widget-list-item -->
          <!-- begin widget-list-item -->
          <a href="#" class="widget-list-item p-b-3">
            <div class="widget-list-media icon">
              <i class="fas fa-hdd bg-pink text-white"></i>
            </div>
            <div class="widget-list-content">
              <div class="widget-list-title home_disco_server">Disco: 0 GB
                (Libre 0 %)</div>
            </div>
            <div class="widget-list-action text-nowrap text-grey">
              <span>
                <div class="progress" style="margin-bottom: 0px;width: 180px">
                  <div class="progress-bar bg-orange progress-bar-striped home_disco_usado" role="progressbar" style="width:0%">
                    Usado
                  </div>
                  <div class="progress-bar bg-blue progress-bar-striped home_disco_libre" role="progressbar" style="width:0%">
                    Libre
                  </div>
                </div>
              </span>
            </div>
          </a>

         
          <!-- end widget-list-item -->
        </div>
      </div>
    </div>

    <!-- end panel -->
  </div>
<?php endif; ?>
  <!-- end col-4 -->
<?php if ($permisos['WIDGET RESUMEN DE FACTURACION']) : ?>
  <div class="col-xl-6 ">
    <!-- begin panel -->
    <div class="panel panel-inverse" data-sortable-id="home_facturacion">
      <div class="panel-heading">
        <h4 class="panel-title">Resumen Facturación</h4>
      </div>
      <div class="panel-body">
        <div class="list-group m-b-0">
          <a class="list-group-item bg-blue p-4" style="text-align: center;color:#fff">Mes actual</a>
          <a class="list-group-item p-b-3 p-t-3">Pagos<span class="pull-right" id="resumen_pagos_mes">0 (0.00)</span></a>
          <a class="list-group-item p-b-3 p-t-3">Facturas pagadas<span class="pull-right" id="resumen_facturaspagadas_mes">0 (0.00)</span></a>
          <a class="list-group-item p-b-3 p-t-3">Facturas sin Pagar<span class="pull-right" id="resumen_facturasnopagadas_mes">0 (0.00)</span></a>

          <a class="list-group-item bg-info p-4" style="text-align: center;color:#fff">El mes pasado</a>
          <a class="list-group-item p-b-3 p-t-3">Pagos<span class="pull-right" id="resumen_pagos_mespasado">0 (0.00)</span></a>
          <a class="list-group-item p-b-3 p-t-3">Facturas pagadas<span class="pull-right" id="resumen_facturaspagadas_mespasado">0 (0.00)</span></a>
          <a class="list-group-item p-b-3 p-t-3">Facturas sin Pagar<span class="pull-right" id="resumen_facturasnopagadas_mespasado">0 (0.00)</span></a>

        </div>
      </div>
    </div>
    <!-- end panel -->
  </div>
</div>
<?php endif; ?>

<!-- end row -->

<!-- ================== BEGIN PAGE LEVEL JS ================== -->
<script>


  function getsatus() {

    $.ajax({
      type: "POST",
      url: "dashboard/get_data",
      //asyn: true,
      //cache:false,
      data: {
        action: "status"
      },
      timeout: 6000,
      success: function(data) {
        data = JSON.parse(data);

        <?php if ($permisos['WIDGET TRANSACCIONES']) : ?>
        $('#home_pagos_hoy').html(data.pagoshoy);
        $('#home_pagos_mes').html(data.pagosmes);
	$('.bar-w-2').css("width", data.w2);
	<?php endif; ?>

	<?php if ($permisos['WIDGET FACTURAS NO PAGADAS']) : ?>
        $('#home_facturas_vencidas').html(data.facturas);
        $('#home_facturas_nopagadas').html(data.vencidas);
	$('.bar-w-3').css("width", data.w3);
	<?php endif; ?>

	<?php if ($permisos['WIDGET ULTIMOS PAGOS']) : ?>
        $('#home_ultimos_pagos').html(data.ultimospagos);
	<?php endif; ?>

	<?php if ($permisos['WIDGET RESUMEN DE FACTURACION']) : ?>
        $('#resumen_pagos_mes').html(data.pagosmestotal + ' <b>(' + data.pagosmes + ')</b>');
        $('#resumen_pagos_mespasado').html(data.pagosmestotalpasado + ' <b>(' + data.pagosmespasado + ')</b>');
        $('#resumen_facturaspagadas_mes').html(data.facturasmes + ' <b>(' + data.facturastotalmes + ')</b>');
        $('#resumen_facturasnopagadas_mes').html(data.facturasmes2 + ' <b>(' + data.facturastotalmes2 + ')</b>');
        $('#resumen_facturaspagadas_mespasado').html(data.facturasmespasado + ' <b>(' + data.facturastotalmespasado + ')</b>');
        $('#resumen_facturasnopagadas_mespasado').html(data.facturasmespasado2 + ' <b>(' + data.facturastotalmespasado2 + ')</b>');
	<?php endif; ?>

	<?php if ($permisos['WIDGET RESUMEN DEL SISTEMA']) : ?>
        $('.home_cores_cpu').html(data.cores);
        $('.home_carga_cpu').html(data.carga);
        $('.home_uso_cpu2').html(data.cpu);
        $('.home_uso_cpu').css("width", data.cpu);
        $('.home_memoria_server').html('Mem.: ' + data.totalmemoria + ' (Libre ' + data.memorialibre + ')');
        $('.home_memoria_usado').css("width", data.memoriausada);
        $('.home_memoria_libre').css("width", data.memorialibre);
        $('.home_disco_server').html('Disco: ' + data.totaldisco + ' (Libre ' + data.discolibre + ')');
        $('.home_disco_usado').css("width", data.discousado);
        $('.home_disco_libre').css("width", data.discolibre);
 	$('.error_disco').html(data.totaldiscolibre);
        if (data.discobytes < 1073741824) {
          $('.errordisco').show();
        }
        $('.home_last_backup').html(data.backup);
        <?php endif; ?>

        timechar = setTimeout(function() {
          getsatus();
        }, 10000);
      }
    });
  }
  $(document).ready(function() {
    App.restartGlobalFunction();
    App.setPageTitle('Dashboard');
   getsatus();


  })
</script>
<!-- ================== END PAGE LEVEL JS ================== -->