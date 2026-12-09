/*=============================================
VER ATENCIÓN EN MESA (ocupada)
=============================================*/
$(".tablas").on("click", ".btnVerAtencionMesa", function () {
	var idMesa = $(this).attr("idMesa");
	var nombre = $(this).attr("nombreMesa") || "Mesa";
	var capacidad = $(this).attr("capacidadMesa") || "";
	if (typeof window.abrirVerAtencionMesa === "function") {
		window.abrirVerAtencionMesa(idMesa, nombre, capacidad);
	} else {
		swal({
			type: "error",
			title: "Error",
			text: "No se pudo abrir la atención de la mesa."
		});
	}
});

$(function () {
	// Solo en módulo Mesas: recargar listado. En crear-venta NO (pierde el ticket).
	if (!window.MesaVerAtencion) {
		return;
	}
	var enModuloMesas =
		/[?&]ruta=mesas(?:&|$)/.test(window.location.search) ||
		/\/mesas\/?$/.test(window.location.pathname);
	if (!enModuloMesas) {
		return;
	}
	window.MesaVerAtencion.onLiberada = function () {
		window.location.reload();
	};
});

/*=============================================
EDITAR MESA
=============================================*/
$(".tablas").on("click", ".btnEditarMesa", function () {
	var idMesa = $(this).attr("idMesa");
	var datos = new FormData();
	datos.append("idMesa", idMesa);

	$.ajax({
		url: "ajax/mesas.ajax.php",
		method: "POST",
		data: datos,
		cache: false,
		contentType: false,
		processData: false,
		dataType: "json",
		success: function (respuesta) {
			if (!respuesta) {
				return;
			}
			$("#idMesa").val(respuesta["id"]);
			$("#editarNumeroMesa").val(respuesta["numero"] || "");
			$("#editarDescripcionMesa").val(respuesta["descripcion"] || "");
			$("#editarCapacidadMesa").val(respuesta["capacidad"]);
			$("#editarEstadoMesa").val(respuesta["estado"]);

			var tieneAtencion =
				respuesta["tiene_atencion_abierta"] === true ||
				respuesta["tiene_atencion_abierta"] === 1 ||
				respuesta["tiene_atencion_abierta"] === "1" ||
				(respuesta["id_atencion_abierta"] && Number(respuesta["id_atencion_abierta"]) > 0);

			$("#editarEstadoMesa option[value='disponible']").prop("disabled", false);
			$("#editarEstadoMesa option[value='deshabilitada']").prop("disabled", false);
			$("#editarEstadoMesa option[value='ocupada']").prop("disabled", true);

			if (tieneAtencion || respuesta["estado"] === "ocupada") {
				// Con atención abierta no se puede "liberar" cambiando el select.
				$("#editarEstadoMesa option[value='disponible']").prop("disabled", true);
				$("#editarEstadoMesa option[value='deshabilitada']").prop("disabled", true);
				$("#editarEstadoMesa option[value='ocupada']").prop("disabled", false);
				if (tieneAtencion && respuesta["estado"] !== "ocupada") {
					$("#editarEstadoMesa").val("ocupada");
				}
			}
		}
	});
});

/*=============================================
ELIMINAR MESA
=============================================*/
$(".tablas").on("click", ".btnEliminarMesa", function () {
	var idMesa = $(this).attr("idMesa");
	var nombre = $(this).attr("nombreMesa") || "";

	swal({
		title: "¿Eliminar " + nombre + "?",
		text: "Si tiene historial o está ocupada no se podrá borrar. Puede deshabilitarla.",
		type: "warning",
		showCancelButton: true,
		confirmButtonColor: "#3085d6",
		cancelButtonColor: "#d33",
		cancelButtonText: "Cancelar",
		confirmButtonText: "Sí, eliminar"
	}).then(function (result) {
		if (result.value) {
			window.location = "index.php?ruta=mesas&idMesa=" + idMesa;
		}
	});
});
