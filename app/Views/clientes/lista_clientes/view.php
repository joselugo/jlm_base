<ol class="breadcrumb pull-right">
  <li class="breadcrumb-item"><a href="#index/home">Inicio</a></li>
  <li class="breadcrumb-item"><a href="#clientes">Lista clientes (Activos)</a></li>
  <li class="breadcrumb-item active">Editar cliente</li>
</ol>

<!-- begin page-header -->
<h2 class="page-header"><?= $avatar ?> <span class="newname"><?= $nombre ?></span> <small>(#<?= $id ?>)</small></h2>
<!-- end page-header -->

<!-- begin row -->
<div class="row" data-sortable="false">

  <div class="col-sm-12" data-sortable="false">
    <div class="panel panel-inverse panel-with-tabs">
      <!-- begin panel-heading -->
      <div class="panel-heading p-0">

        <!-- begin nav-tabs -->
        <div class="tab-overflow nav-ajax overflow-right" style="width: 100%">
          <ul class="nav nav-tabs nav-tabs-inverse">
            <li class="nav-item prev-button" style=""><a href="javascript:;" data-click="prev-tab" class="nav-link text-success"><i class="fa fa-arrow-left"></i></a></li>

            <li class="nav-item"><a href="#nav-tab-1" data-toggle="tab" data-url="" class="nav-link active"><i class="fa fa-info-circle"></i> Resumen</a></li>
            <li class="nav-item"><a href="#nav-tab-8" data-toggle="tab" data-url="clientes/nav_email_sms?id=<?= $id ?>" class="nav-link"><i class="far fa-envelope"></i> Email & SMS</a></li>
            <li class="nav-item"><a href="#nav-tab-10" data-toggle="tab" data-url="clientes/contactos_cliente?id=<?= $id ?>" class="nav-link"><i class="fa fa-address-book"></i> Contactos</a></li>
            <li class="nav-item"><a href="#nav-tab-9" data-toggle="tab" data-url="clientes/documentos_cliente?id=<?= $id ?>" class="nav-link"><i class="fa fa-file-pdf"></i> Documentos & notas</a></li>
            <li class="nav-item"><a href="#nav-tab-3" data-toggle="tab" data-url="clientes/log_cliente?action=data_log&amp;id=<?= $id ?>" class="nav-link"><i class="fa fa-cogs"></i> Log</a></li>

            <style type="text/css">
              .popover {
                z-index: 1021 !important;
              }
            </style>




            <li class="nav-item next-button" style=""><a href="javascript:;" data-click="next-tab" class="nav-link text-success"><i class="fas fa-arrow-right"></i></a></li>
          </ul>
        </div>
        <!-- end nav-tabs -->

        <div class="panel-heading-btn mr-2 ml-2 d-flex">
          <a href="javascript:void(0)" class="btn btn-sm btn-icon btn-circle btn-success"><i class="fa fa-angle-left"></i></a>
          <a href="javascript:void(0)" class="btn btn-sm btn-icon btn-circle btn-success"><i class="fa fa-angle-right"></i></a>
        </div>

      </div>
      <!-- end panel-heading -->

      <!-- begin tab-content -->
      <div class="panel-body tab-content">
        <!-- begin tab-pane -->
        <div class="tab-pane active show" id="nav-tab-1">
          <script>
           
            $(function() {
              $('img[data-name]').initial({
                height: 64,
                width: 64,
                charCount: 2,
                fontSize: 28,
                fontWeight: 600
              });

              if ($("#searchcliente").autocomplete("instance")) {
                $("#searchcliente").autocomplete("destroy");
                $("#searchcliente").removeData('autocomplete');
              }

              $('#saveresumen').ajaxForm({
                success: function(data) {
                  $('#gritter-notice-wrapper').remove();
                  var respuesta = null;
                  try { respuesta = typeof data === 'string' && data.charAt(0) === '{' ? JSON.parse(data) : null; } catch (e) {}
                  if (respuesta && respuesta.estado == 2) {
                    alerta('error', (respuesta.errores || ['No se pudo guardar.']).join('<br>'));
                    $('.btsavedata').button('reset');
                  } else if (data == 2) {
                    alerta('warning', "Sin cambios para guardar");
                    $('.btsavedata').button('reset');
                  } else if (data == 3) {
                    alerta('error', "Ha ocurrido un error");
                    $('.btsavedata').button('reset');
                  } else {
                    alerta('exito', "Datos guardados correctamente");
                    $('.newname').text(data);
                    $('.btsavedata').button('reset');
                  }
                },
                beforeSubmit: function() {
                  $('.btsavedata').button('loading');
                },
                error: function(response) {
                  $('#gritter-notice-wrapper').remove();
                  alerta('error500', response);
                  $('.btsavedata').button('reset');
                }
              })




            })

            $(".Select2").select2({
              placeholder: "Seleccionar..."
            });

            $(".sl2").select2({
              placeholder: "Seleccionar..."
            });
          </script>


          <form id="saveresumen" method="POST" class="savedata" action="clientes/save_edit_cliente?idcliente=<?= $id ?>">

            <div class="row">
              <div class="col-md-7" style="border-right: 1px solid #e2e7ec !important;">
                <legend class="m-b-15"><i class="fas fa-angle-double-right"></i> Datos del cliente</legend>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Estado</label>
                  <div class="col-md-8">
                    <div class="form-control dv-state-user" style="border: none;">
                      <?= $estatus ?>
                    </div>
                  </div>
                </div>

             

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">ID</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[id]" title="Ingrese un número válido" value="<?= $id ?>" pattern="\d+" required="" style="max-width:160px" maxlength="6" readonly="">
                    <input type="hidden" name="id2" value="<?= $id ?>">
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Código de cliente</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[codigo]" value="<?= esc($contrasenia_portal, 'attr') ?>" maxlength="15" placeholder="Opcional" style="max-width:160px" autocomplete="off">
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Nº Identificación</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[cedula]" value="<?= $cedula ?>" style="max-width:160px;float: left;">


                    <br>
                    <small style="width: 100%;float: left;">CEDULA,DNI,RUC,CUIT,NIT,SAT,RUT,RTN,ETC.</small>
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-sm-4 col-form-label text-right text-right">Cliente</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[nombre]" value="<?= $nombre ?>" required="">
                    <input type="hidden" name="oldcliente" value="<?= $nombre ?>">
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Dirección Principal</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[direccion_principal]" value="<?= $domicilio_completo ?>" autocomplete="address-line1">
                  </div>
                </div>

            

            

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Teléfono Movil</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[movil]" value="<?= $movil ?>" autocomplete="tel" ,="">
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">E-mail</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[correo]" value="<?= $email ?>" autocomplete="email">
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Teléfono fijo</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[telefono]" value="<?= esc($telefono, 'attr') ?>" maxlength="50" style="max-width:220px" autocomplete="tel">
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Tipo de persona</label>
                  <div class="col-md-8">
                    <select class="form-control sl2" name="cliente[tipo_persona]" style="max-width:220px">
                      <option value="FISICA" <?= $tipo_persona === 'MORAL' ? '' : 'selected' ?>>Persona física</option>
                      <option value="MORAL" <?= $tipo_persona === 'MORAL' ? 'selected' : '' ?>>Persona moral</option>
                    </select>
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Origen</label>
                  <div class="col-md-8">
                    <input type="text" class="form-control" name="cliente[origen]" value="<?= esc($origen, 'attr') ?>" maxlength="60" placeholder="Cómo llegó el cliente" autocomplete="off">
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Notas</label>
                  <div class="col-md-8">
                    <textarea class="form-control" name="cliente[notas]" rows="3"><?= esc($notas) ?></textarea>
                  </div>
                </div>

                <div class="form-group row">
                  <label class="col-md-4 col-form-label text-right">Fecha de alta</label>
                  <div class="col-md-8">
                    <div class="form-control" style="border: none;"><?= $creado_en ? esc(date('d/m/Y H:i', strtotime($creado_en))) : '—' ?></div>
                  </div>
                </div>



                
                <?php if ($tipoacceso > 1) {
                  $button = ' <div class="form-group row justify-content-center">
                  <button type="submit" class="btn-azul p-10 btsavedata" data-loading-text="<i class=\'fas fa-spinner fa-spin\'></i> Guardando cambios..."><i class="far fa-save fa-lg"></i> Guardar datos</button>
                </div>';
                } else {
                  $button = '';
                } ?>
                <?= $button ?>


              </div>

              <div class="col-md-5">

               


                <legend class="m-t-15 m-b-15 p-l-5"><i class="fas fa-angle-double-right"></i> Resumen</legend>

                <div class="col-lg-6" style="padding-left: 5px;padding-right: 5px;float: left;">
                  <div class="btn infouserdara" style="background-color: #1a6eb9;"><i class="far fa-credit-card"></i>
                    <h4>MX$0.00</h4><small>Deuda Actual</small>
                  </div>
                </div>

                <div class="col-lg-6" style="padding-left: 5px;padding-right: 5px;float: left;">
                  <div class="btn infouserdara" style="background-color: #ce55a8;"><i class="far fa-credit-card"></i>
                    <h4>MX$0.00</h4><small>Saldos</small>
                  </div>
                </div>





              </div>
            </div>
          </form>



        </div>

        <div class="tab-pane" id="nav-tab-3">
        </div>

        <div class="tab-pane" id="nav-tab-8">
        </div>

        <div class="tab-pane" id="nav-tab-9">
        </div>

        <div class="tab-pane" id="nav-tab-10">
        </div>

      </div>
      <!-- end tab-content -->
    </div>

  </div>


</div>
<!-- end row -->

<!-- ================== BEGIN PAGE LEVEL JS ================== -->
<script>
  $(function() {


    App.restartGlobalFunction();
    App.setPageTitle('Editar Cliente');

  })
</script>
<!-- ================== END PAGE LEVEL JS ================== -->