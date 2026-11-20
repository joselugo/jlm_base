<ol class="breadcrumb pull-right">
  <li class="breadcrumb-item"><a href="#index/home">Inicio</a></li>
  <li class="breadcrumb-item"><a href="#ajustes">Ajustes</a></li>
  <li class="breadcrumb-item active">Cloud</li>
</ol>

<h1 class="page-header">Servidores Cloud</h1>

<!-- begin row -->
<div class="row">
  <form method="post" class="formin form-horizontal frm-cloud" action="ajustes/savecloud">

    <div class="col-md-10">
      <div class="panel panel-default">
        <div class="panel-heading" data-click="panel-collapse" style="cursor: pointer" data-original-title="" title="" data-init="true">
          <h4 class="panel-title text-center">
            <img src="<?=base_url()?>public/images/dropbox_logo.svg" style="max-height: 30px;width: 130px;">

            <div class="pull-right spacedropbox"></div>

          </h4>
        </div>
        <div class="panel-body border" style="display: block;">

          <div class="form-group text-center">
            <a href="https://www.dropbox.com/developers" target="_blank">Mas detalles https://www.dropbox.com/developers</a>
          </div>

          <div class="form-group">
            <label>Token Acceso</label>
            <input type="text" class="form-control" name="token_dropbox" value="<?=$token_dropbox?>">
          </div>

          <div class="form-group row">
            <label class="col-form-label col-sm-4">Backup Base de datos</label>
            <div class="col-sm-8">
              <?=$upbackup_dropbox?>
            </div>
          </div>


          <div class="form-group row">
            <label class="col-form-label col-sm-4">Activar cloud</label>
            <div class="col-sm-8">
                 <?=$estado_dropbox?>
            </div>
          </div>


          <div class="panel-footer text-right">
            <button type="submit" class="btn-azul btn-sm m-l-5"><i class="far fa-save"></i> Guardar cambios</button>
          </div>


        </div>
      </div>
    </div>

  </form>

</div>
<!-- end row -->

<script>

  function spacedropbox() {
    $.ajax({
      url: "ajustes/spacedropbox",
      success: function(data) {
        $(".spacedropbox").html(data);
      },
      timeout: 8000 //in milliseconds
    });
  }


  $(function() {

    var elems = Array.prototype.slice.call(document.querySelectorAll('.chk'));
    elems.forEach(function(html) {
      var switchery = new Switchery(html, {
        size: 'small',
        color: 'rgb(18, 187, 168)'
      });
    });

    $(".sl2").select2({
      placeholder: "Seleccionar..."
    });


    $('.frm-cloud').ajaxForm({
      success: function(data) {
        $('#gritter-notice-wrapper').remove();
        if(data=="success"){
         alerta('exito', 'Datos guardados correctamente');
         spacedropbox();
        }
        else{
        	 alerta('error', "Ha ocurrido un error");
        }
      },
      error: function(response) {
        $('#gritter-notice-wrapper').remove();
        alerta('error500', response['responseText']);
      }
    })

    App.setPageTitle('Configuración');

    spacedropbox();

  })
</script>

</script>