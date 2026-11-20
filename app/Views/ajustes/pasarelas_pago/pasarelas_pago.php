<div>
  <ol class="breadcrumb pull-right">
    <li class="breadcrumb-item"><a href="/admin">Inicio</a></li>
    <li class="breadcrumb-item"><a href="/admin/#ajax/ajustes">Ajustes</a></li>
    <li class="breadcrumb-item active">Pasarela</li>
  </ol>

  <h1 class="page-header">Pasarelas de pago</h1>


  <ul class="nav nav-tabs">
    <li class="nav-items"><a href="#default-tab-2" data-toggle="tab" class="nav-link active">Otras formas de pago</a></li>
  </ul>


  <div class="tab-content">

    <div class="tab-pane fade active show row" id="default-tab-2">

      <table id="data-pasarela" class="display nowrap table table-striped table-bordered" cellspacing="0" width="100%" data-order="[[ 0, &quot;asc&quot; ]]">
        <thead>
          <tr>
            <th class="all" style="max-width:20px !important">ID</th>
            <th>Tipo</th>
            <th>Descrip. 1</th>
            <th>Descrip. 2</th>
            <th>Descrip. 3</th>
            <th>Descrip. 4</th>
            <th class="all" style="max-width:40px !important" data-orderable="false"></th>
          </tr>
        </thead>

      </table>

    </div>

  </div>


</div>



<script>
  function delete_pasarela(id) {

    $.confirm({
      theme: 'supervan',
      draggable: false,
      closeIcon: true,
      animationBounce: 2.5,
      escapeKey: false,
      content: 'Se va eliminar la pasarela de pago seleccionada',
      title: '<i class="far fa-question-circle fa-lg icodialog"></i> Eliminar pasarela',
      buttons: {
        Eliminar: {
          text: '<i class="far fa-trash-alt icodialog"></i> Eliminar', // With spaces and symbols
          action: function() {
            $.post("ajustes/delete_pasarela_pago_otros", {
                id
              })
              .done(function(data) {
                if (data == 1) {
                  alerta('exito', 'Registro eliminado correctamente');
                } else if (data == 2) {
                  alerta('exito', 'Error al eliminar.');
                } else {
                  alerta('exito', 'No cuentas con los permisos necesarios.');

                }
                updatepasarela();
              });

          }
        }
      }
    });

  }

  $(function() {

    updatepasarela = function() {
      pasarela.ajax.reload(null, false);
    }

    configtable('#data-pasarela', 'Pasarelas');
    pasarela = $('#data-pasarela').DataTable({
      "ajax": "ajustes/get_pasarelas_pago_otros_json",
      "deferRender": true,
      "aoColumns": [{
          mData: 'id',
          sWidth: "10px"
        },
        {
          mData: 'pasarela'
        },
        {
          mData: 'dsp1'
        },
        {
          mData: 'dsp2'
        },
        {
          mData: 'dsp3'
        },
        {
          mData: 'dsp4'
        },
        {
          mData: 'tool',
          sClass: 'text-center'
        }
      ],
      "idDataTables": "40",
      initComplete: function(oSettings, json) {
        $("#data-pasarela_wrapper div.tooltablas")
          .html('<div class="grupotabla btn-group">\
  		<button type="button" class="btn btn-white" Onclick="getmodal(\'ajustes/modal_new_pasarela\',\'Nueva forma de pago\',\'md\');"><i class="fas fa-plus"></i> Nuevo</button>\
		</div>');
      }
    });


    App.setPageTitle('Configuración');

    $('.sl2').select2();

  })
</script>