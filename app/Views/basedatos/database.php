<h1 class="page-header">Base de datos</h1>

<?php /* F2-1: se quitaron "Crear & Eliminar Campos" (campos personalizados sobre la tabla usuarios, que no es la
de clientes; listaba columnas de una base inexistente) y "Eliminar datos" (vaciaba cualquier tabla con TRUNCATE
con solo el permiso de respaldos). Quedan la lista de tablas de la base configurada y el respaldo. */ ?>
<div class="row">
	<div class="col-md-12">
		<div class="panel panel-inverse">
			<div class="panel-heading">
				<h4 class="panel-title">Tablas Base de datos
					<div class="pull-right">Tamaño <b>
							<?= esc($MB->Tamaño ?? '0') ?> (MB)
						</b></div>
				</h4>

			</div>
			<div class="panel-body">

				<table id="list-base" class="table table-striped table-bordered dt-responsive nowrap table-hover" data-order="[[ 2, &quot;desc&quot; ]]" width="100%">
					<thead>
						<tr>
							<th>Nombre de la Tabla</th>
							<th>Filas</th>
							<th>Tamaño</th>
						</tr>
					</thead>
				</table>

			</div>
		</div>
	</div>
</div>

<script>
	var base_url = "<?= base_url(); ?>"

	$(function() {
		App.setPageTitle('Base Datos');

		configtable('#list-base', 'Base de datos');
		var zona = $('#list-base').DataTable({
			"ajax": base_url + "bdatabase/view_tables",
			"idDataTables": "4",
			"aoColumns": [{
					mData: 'table_name'
				},
				{
					mData: 'table_rows'
				},
				{
					mData: 'data_length'
				}
			],
			initComplete: function(oSettings, json) {
				$("#list-base_wrapper div.tooltablas")
					.html('<div class="grupotabla btn-group">\
					<button type="button" class="btn btn-info btn-loader" Onclick="downbd();"><i class="far fa-save fa-lg"></i> Descargar base de datos</button>\
					</div>');
			}
		});

	})

	function downbd(elm) {
		btnloader('.grupotabla');
		$.ajax({
			url: 'bdatabase/create_backup',
			method: 'GET',
			success: function(data) {
				data = JSON.parse(data);
				btnloader('.grupotabla', '<i class="far fa-save fa-lg"></i> Descargar base de datos');
				if (data.error == 2) {
					alerta('error', 'Error al generar Backup')
				} else {
					var a = document.createElement('a');
					a.href = base_url + 'bdatabase/descargar_backup?archivo=' + encodeURIComponent(data.salida);
					a.download = data.salida;
					a.click();
					a.remove();

				}
			}
		});
	}
</script>
