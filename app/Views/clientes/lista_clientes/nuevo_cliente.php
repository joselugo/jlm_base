<!-- begin breadcrumb -->
<ol class="breadcrumb pull-right">
  <li class="breadcrumb-item"><a href="<?= base_url() ?>">Inicio</a></li>
  <li class="breadcrumb-item"><a href="#clientes">Clientes</a></li>
  <li class="breadcrumb-item active">Nuevo cliente</li>
</ol>
<!-- end breadcrumb -->
<!-- begin page-header -->
<h1 class="page-header">Nuevo Cliente</h1>
<!-- end page-header -->

<!-- begin wizard-form -->
<form action="clientes/guardar_nuevo_cliente" method="POST" name="form-wizard" class="form-control-with-bg">
  <input type="hidden" name="install" value="">
  <!-- begin wizard -->
  <div id="wizard" style="display: none">
    <!-- begin wizard-step -->
    <ul>
      <li class="col-md-3 col-sm-4 col-6">
        <a href="#step-1">
          <span class="number">1</span>
          <span class="info text-ellipsis">
            Datos personales
            <small class="text-ellipsis">Nombre, dirección, teléfonos</small>
          </span>
        </a>
      </li>
      
    </ul>
    <!-- end wizard-step -->
    <!-- begin wizard-content -->
    <div>
      <!-- begin step-1 -->
      <div id="step-1">
        <!-- begin fieldset -->
        <fieldset>
          <!-- begin row -->
          <div class="row">
            <!-- begin col-8 -->
            <div class="col-lg-9 offset-md-2">

                <div class="form-group row  m-b-10">
                    <label class="col-md-3 col-form-label text-md-right">Sucursal</label>
                    <div class="col-md-4">
                      <select name="usuarios[sucursal]" class="sl2 form-control form-control-sm " data-parsley-group="step-2" style="width: 100%;">
                       <?=$sucursales?>
                      </select>
                    </div>
                  </div>


              <?php /* F2-1 (D3): "codigo" era la contraseña del portal de clientes ISP; ahora es un código o
              referencia opcional del cliente (máx. 15). */ ?>
              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Código de cliente</label>
                <div class="col-md-4">
                  <input type="text" name="usuarios[codigo]" maxlength="15" placeholder="Opcional" class="form-control form-control-sm" data-parsley-group="step-1" autocomplete="off" />
                </div>
              </div>

              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Tipo de persona</label>
                <div class="col-md-4">
                  <select name="usuarios[tipo_persona]" class="sl2 form-control form-control-sm" style="width: 100%;">
                    <option value="FISICA" selected>Persona física</option>
                    <option value="MORAL">Persona moral</option>
                  </select>
                </div>
              </div>


              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Nº Identificación</label>
                <div class="col-md-8">
                  <input value="" type="text" name="usuarios[cedula]" placeholder="223456634" data-parsley-group="step-1" class="form-control form-control-sm" autocomplete="off" style="max-width:160px;float: left;"><button style="float: left;" type="button" class="d-none btnperu m-l-3 btn btn-white" data-toggle="tooltip" data-placement="top" data-original-title="Validar DNI(reniec) o RUC (Sunat)" onClick="validateperu();" data-loading-text='<i class="fas fa-spinner fa-spin"></i>'><i class="fas fa-search"></i></button>
                  <button style="float: left;" type="button" class="d-none btnargentina m-l-3 btn btn-white" data-toggle="tooltip" data-placement="top" data-original-title="Validar DNI o CUIT" onClick="validateargentina();" data-loading-text='<i class="fas fa-spinner fa-spin"></i>'><i class="fas fa-search"></i></button>

                  <button style="float: left;" type="button" class="d-none btnchile m-l-3 btn btn-white" data-toggle="tooltip" data-placement="top" data-original-title="Validar RUT" onClick="validatechile();" data-loading-text='<i class="fas fa-spinner fa-spin"></i>'><i class="fas fa-search"></i></button>

                  <button style="float: left;" type="button" class="d-none btncolombia m-l-3 btn btn-white" data-toggle="tooltip" data-placement="top" data-original-title="Validar NIT" onClick="validatecolombia();" data-loading-text='<i class="fas fa-spinner fa-spin"></i>'><i class="fas fa-search"></i></button>
                  <br>
                  <small class="text-warning m-b-10" style="width: 100%;float: left;">CEDULA,DNI,RUC,CUIT,NIT,SAT,RUT,RTN,ETC.</small>
                </div>
              </div>


              <!-- begin form-group -->
              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Nombre Completo <span class="text-danger">*</span></label>
                <div class="col-md-8">
                  <input value="" type="text" name="usuarios[nombre]" placeholder="Carlos Miguel Santana castro" data-parsley-group="step-1" data-parsley-required="true" class="form-control form-control-sm" autocomplete="off" required />
                </div>
              </div>

              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Dirección principal</label>
                <div class="col-md-8">
                  <input value="" type="text" name="usuarios[direccion_principal]" placeholder="Av. unios 4453" class="drprin form-control form-control-sm" data-parsley-group="step-1" autocomplete="address-line1'" />
                </div>
              </div>


              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Teléfono Movil (separado por comas)</label>
                <div class="col-md-8">
                  <input value="" type="text" name="usuarios[movil]" placeholder="9876526478" class="form-control form-control-sm" data-parsley-group="step-1" autocomplete="off" />
                </div>
              </div>

              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">E-mail</label>
                <div class="col-md-8">
                  <input value="" type="text" name="usuarios[correo]" placeholder="jorge@correo.com" class="form-control form-control-sm" data-parsley-group="step-1" autocomplete="email" />
                </div>
              </div>

              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Teléfono fijo</label>
                <div class="col-md-4">
                  <input value="" type="text" name="usuarios[telefono]" maxlength="50" placeholder="5550000000" class="form-control form-control-sm" data-parsley-group="step-1" autocomplete="off" />
                </div>
              </div>

              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Origen</label>
                <div class="col-md-8">
                  <input value="" type="text" name="usuarios[origen]" maxlength="60" placeholder="Cómo llegó el cliente (recomendación, redes, sitio web...)" class="form-control form-control-sm" data-parsley-group="step-1" autocomplete="off" />
                </div>
              </div>

              <div class="form-group row m-b-10">
                <label class="col-md-3 col-form-label text-md-right">Notas</label>
                <div class="col-md-8">
                  <textarea name="usuarios[notas]" rows="3" class="form-control form-control-sm" data-parsley-group="step-1"></textarea>
                </div>
              </div>

              <!-- end form-group -->
            </div>
            <!-- end col-8 -->
          </div>
          <!-- end row -->
        </fieldset>
        <!-- end fieldset -->
      </div>
      <!-- end step-1 -->
    </div>
    <!-- end wizard-content -->
  </div>
  <!-- end wizard -->
</form>
<!-- end wizard-form -->


<!-- ================== BEGIN PAGE LEVEL JS ================== -->
<script>

  $(function() {


    App.setPageTitle('Nuevo cliente');
    App.restartGlobalFunction();

  $('input[name="usuarios\[telefono\]"]').on('input', function () {
  this.value = this.value.replace(/[^0-9/,]/g, '');
});
  $('input[name="usuarios\[movil\]"]').on('input', function () {
  this.value = this.value.replace(/[^0-9/,]/g, '');
});



    $('.slw,.sl2').select2();

    $('.btn-ayuda').popover({
      container: 'body',
      placement: 'top',
      html: true
    });


    $('#wizard').smartWizard({
      selected: 0,
      theme: 'default',
      transitionEffect: '',
      transitionSpeed: 0,
      useURLhash: false,
      lang: {
        next: 'Siguiente',
        previous: 'Anterior'
      },
      showStepURLhash: false,
      toolbarSettings: {
        toolbarPosition: 'bottom',
        toolbarExtraButtons: [
          $('<button></button>').html('<i class="far fa-save fa-lg"></i> Registrar Cliente').attr('type', 'submit').addClass('btn-loader btn btn-success btn-finish'),
        ]
      },


    });

    // F2-0a4: el paso 2 (facturación y avisos ISP, tblavisouser) se quitó; el asistente tiene un solo
    // paso y el botón de registro se muestra desde el inicio.
    $('.sw-btn-group').hide();


    $('form[name="form-wizard"]').ajaxForm({
      success: function(data) {
        data = JSON.parse(data);
        btnloader('form[name="form-wizard"]', '<i class="far fa-save fa-lg"></i> Registrar Cliente');
        $('#gritter-notice-wrapper').remove();
        if (data.estado == 2) {
          alerta('error', data.errores ? data.errores.join('<br>') : 'Error usuario no agregado');

        } else {
          if (data.mensaje != null) {
            loadurl('#clientes');
            alerta('warning', data.mensaje)
          } else {
            loadurl('#clientes');
            alerta('exito', 'Usuario agregado con exito');
          }
        }
      },
      beforeSubmit: function() {

      },
      error: function(response) {
        btnloader('form[name="form-wizard"]', '<i class="far fa-save fa-lg"></i> Registrar Cliente');
        $('#gritter-notice-wrapper').remove();
        alerta('error500', response['responseText']);
      }
    })


    $('#wizard').show();

  })

</script>
<!-- ================== END PAGE LEVEL JS ================== -->