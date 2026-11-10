<div class="panel panel-blue panel-Usuarios">
  <div class="panel-heading">
    <h4 class="panel-title">Formatos</h4>
    <div class="panel-heading-btn">
      <a href="javascript:;" class="btn btn-xs btn-icon btn-circle btn-default" data-click="panel-expand"><i class="fas fa-expand"></i></a>
    </div>
  </div>
  <div class="panel-body">

    <form class="form-inlin" style="margin-bottom:10px" target="_blank" action="formatos/viewformato">
      <div class="row">
        <div class="form-group col-md-4">
          <label> Formato: </label>
          <!-- F2-0a2: se retiraron los formatos ISP y de cámaras; solo queda la Carta de adeudo. -->
          <select class="form-control" id="formato" name="formato">
            <option value="8">Carta de adeudo</option>
          </select>
        </div>

        <div class="form-group col-md-4">
          <label> Cliente: </label>
          <input type="text" class="form-control" name="cliente" id="cliente" required="">
          <input type="hidden" class="form-control" name="id_cliente" id="id_cliente" required="">
        </div>

        <div class="form-group col-md-4">
          <label> Fecha: </label>
          <input type="text" class="form-control" name="fecha" id="fecha" required="">
        </div>

        <div class="form-group col-md-12">
          <br>
          <button type="submit" class="btn btn-success">Generar formato</button>
        </div>
      </div>
  </div>
  </form>
</div>


<script>
  var base_url = "<?= base_url(); ?>"

  $.datepicker.regional['es'] = {
    closeText: 'Cerrar',
    prevText: '< Ant',
    nextText: 'Sig >',
    currentText: 'Hoy',
    monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
    monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
    dayNames: ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'],
    dayNamesShort: ['Dom', 'Lun', 'Mar', 'Mié', 'Juv', 'Vie', 'Sáb'],
    dayNamesMin: ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá'],
    weekHeader: 'Sm',
    dateFormat: 'dd/mm/yy',
    firstDay: 1,
    isRTL: false,
    showMonthAfterYear: false,
    yearSuffix: ''
  };
  $.datepicker.setDefaults($.datepicker.regional['es']);

  $(function() {
    $('#formato').select2();

    $('#fecha').val("<?= $fecha_hoy ?>");

    //--->Fechas
    $('#fecha').datepicker({
      dateFormat: "yy-mm-dd",
      toggleActive: true,
      todayHighlight: true,
      autoclose: true
    });

    $(document).on('keyup', '#cliente', function(e) {
      $("#cliente").autocomplete({
        source: base_url + 'clientes/searchcliente?action=listauser',
        minLength: 3,
        open: function(event, ui) {
          $('img[data-name]').initial({
            height: 64,
            width: 64,
            charCount: 2,
            fontSize: 26,
            fontWeight: 600
          });
        },
        select: function(event, ui) {
          $("#id_cliente").val(ui.item.id);
        }
      }).data("ui-autocomplete")._renderItem = function(ul, item) {
        return $("<li></li>")

          .data("item.autocomplete", item)
          .append(item.socio)
          .appendTo(ul);
      };
    });
  }) //////////end funtion ready
</script>
