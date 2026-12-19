<?php
/**
 * Pestaña Contactos de la ficha del cliente (F2-1). Varias personas por cliente, con rol y uno principal.
 *
 * @var int $id         cliente
 * @var int $tipoacceso 1 lectura, 2 o más escritura
 */
?>
<div class="row">
  <?php if ($tipoacceso > 1) : ?>
    <div class="col-md-4">
      <legend class="m-b-15"><i class="fas fa-angle-double-right"></i> <span class="titulo-contacto">Nuevo contacto</span></legend>
      <form id="form-contacto" autocomplete="off">
        <input type="hidden" name="id_cliente" value="<?= (int) $id ?>">
        <input type="hidden" name="id_contacto" value="0">
        <div class="form-group">
          <label>Nombre <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="nombre" maxlength="150" required>
        </div>
        <div class="form-group">
          <label>Rol</label>
          <input type="text" class="form-control" name="rol" maxlength="60" placeholder="Administrador, compras, encargado...">
        </div>
        <div class="form-group">
          <label>Teléfono</label>
          <input type="text" class="form-control" name="telefono" maxlength="50">
        </div>
        <div class="form-group">
          <label>Correo</label>
          <input type="text" class="form-control" name="correo" maxlength="150">
        </div>
        <div class="form-group">
          <label><input type="checkbox" name="principal" value="1"> Contacto principal</label>
        </div>
        <button type="submit" class="btn-azul btn-sm"><i class="far fa-save"></i> Guardar contacto</button>
        <button type="button" class="btn btn-white btn-sm" onclick="nuevo_contacto()">Limpiar</button>
      </form>
    </div>
  <?php endif ?>
  <div class="<?= $tipoacceso > 1 ? 'col-md-8' : 'col-md-12' ?>">
    <table id="data-contactos" class="display nowrap table table-striped table-bordered" cellspacing="0" width="100%">
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Rol</th>
          <th>Teléfono</th>
          <th>Correo</th>
          <th class="all" data-orderable="false"></th>
        </tr>
      </thead>
    </table>
  </div>
</div>

<script>
  var contactos;
  var puedeEditarContactos = <?= $tipoacceso > 1 ? 'true' : 'false' ?>;

  function nuevo_contacto() {
    var f = $('#form-contacto');
    f[0].reset();
    f.find('[name="id_contacto"]').val(0);
    $('.titulo-contacto').text('Nuevo contacto');
  }

  function editar_contacto(fila) {
    var c = contactos.row(fila).data(), f = $('#form-contacto');
    var texto = function(v) { return $('<textarea>').html(v).text(); }; // los valores vienen escapados
    f.find('[name="id_contacto"]').val(c.id);
    f.find('[name="nombre"]').val(texto(c.nombre));
    f.find('[name="rol"]').val(texto(c.rol));
    f.find('[name="telefono"]').val(texto(c.telefono));
    f.find('[name="correo"]').val(texto(c.correo));
    f.find('[name="principal"]').prop('checked', c.principal == 1);
    $('.titulo-contacto').text('Editar contacto');
  }

  function accion_contacto(url, id, mensaje) {
    $.post(url, { id_cliente: <?= (int) $id ?>, id_contacto: id }).done(function(r) {
      if (r.estado == 1) {
        alerta('exito', mensaje);
        contactos.ajax.reload(null, false);
      } else {
        alerta('error', 'No se pudo completar la acción.');
      }
    });
  }

  $(function() {
    configtable('#data-contactos', 'Contactos');
    contactos = $('#data-contactos').DataTable({
      "ajax": "clientes/get_contactos_json?id=<?= (int) $id ?>",
      "deferRender": true,
      "aoColumns": [{
          mData: 'nombre',
          render: function(data, type, full) {
            return data + (full.principal == 1 ? ' <span class="badge badge-success">Principal</span>' : '');
          }
        },
        { mData: 'rol' },
        { mData: 'telefono' },
        { mData: 'correo' },
        {
          mData: 'id',
          sClass: 'text-center',
          render: function(data, type, full, meta) {
            if (!puedeEditarContactos) return '';
            var b = '<a class="btn btn-default btn-icon btn-sm" title="Editar" onclick="editar_contacto(' + meta.row + ')"><i class="far fa-edit"></i></a> ';
            if (full.principal != 1) {
              b += '<a class="btn btn-default btn-icon btn-sm" title="Marcar como principal" onclick="accion_contacto(\'clientes/principal_contacto\', ' + data + ', \'Contacto principal actualizado\')"><i class="fas fa-star"></i></a> ';
            }
            return b + '<a class="btn btn-default btn-icon btn-sm" title="Eliminar" onclick="accion_contacto(\'clientes/delete_contacto\', ' + data + ', \'Contacto eliminado\')"><i class="far fa-trash-alt"></i></a>';
          }
        }
      ]
    });

    $('#form-contacto').on('submit', function(e) {
      e.preventDefault();
      $.post('clientes/guardar_contacto', $(this).serialize()).done(function(r) {
        if (r.estado == 1) {
          alerta('exito', 'Contacto guardado');
          nuevo_contacto();
          contactos.ajax.reload(null, false);
        } else {
          alerta('error', (r.errores || ['No se pudo guardar el contacto.']).join('<br>'));
        }
      });
    });
  });
</script>
