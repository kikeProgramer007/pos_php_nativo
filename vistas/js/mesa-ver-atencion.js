/*=============================================
VER ATENCIÓN EN MESA (modal compartido)
=============================================*/
(function ($) {
	"use strict";

	if (!$("#modalVerAtencionMesaVenta").length) {
		return;
	}

	var ticketBlobUrlActual = null;
	var ventasAtencionCache = [];
	var detalleAtencionCache = null;
	var idMesaVerActual = null;
	var nombreMesaVerActual = "";
	var capacidadMesaVerActual = null;
	var ventaSeleccionadaVer = null;

	function escapeHtml(str) {
		return String(str == null ? "" : str)
			.replace(/&/g, "&amp;")
			.replace(/</g, "&lt;")
			.replace(/>/g, "&gt;")
			.replace(/"/g, "&quot;");
	}

	function formatoBs(valor) {
		return "Bs " + Number(valor || 0).toFixed(2);
	}

	function formatearFechaAtencion(fecha) {
		if (!fecha) {
			return "—";
		}
		var d = new Date(String(fecha).replace(" ", "T"));
		if (isNaN(d.getTime())) {
			return String(fecha);
		}
		var dd = ("0" + d.getDate()).slice(-2);
		var mm = ("0" + (d.getMonth() + 1)).slice(-2);
		var yyyy = d.getFullYear();
		var hh = ("0" + d.getHours()).slice(-2);
		var mi = ("0" + d.getMinutes()).slice(-2);
		return dd + "/" + mm + "/" + yyyy + " - " + hh + ":" + mi;
	}

	function urlVerVentaPendiente(venta, idMesa) {
		var params = ["ruta=ventas", "estadoPago=PENDIENTE"];
		var mesaId = idMesa || (venta && venta.id_mesa) || "";
		if (mesaId) {
			params.push("idMesa=" + encodeURIComponent(mesaId));
		}
		if (venta && venta.codigo != null && venta.codigo !== "") {
			var ticket = String(venta.codigo).replace(/^0+/, "") || String(venta.codigo);
			params.push("codigoTicket=" + encodeURIComponent(ticket));
		}
		return "index.php?" + params.join("&");
	}

	function primeraVentaPendiente(ventas) {
		var encontrada = null;
		(ventas || []).forEach(function (v) {
			if (!encontrada && String(v.estado_pago || "").toUpperCase() === "PENDIENTE") {
				encontrada = v;
			}
		});
		return encontrada;
	}

	function liberarTicketBlobUrl() {
		if (ticketBlobUrlActual) {
			URL.revokeObjectURL(ticketBlobUrlActual);
			ticketBlobUrlActual = null;
		}
		$("#iframeTicketVerMesa").attr("src", "about:blank");
	}

	function etiquetaLiberarMesa(nombre) {
		var n = nombre || nombreMesaVerActual || "mesa";
		return "LIBERAR " + n;
	}

	/** Cobrar pendiente en la misma pantalla (modal), con Liberar bloqueado. */
	function abrirCobrarPendienteEnPantalla(venta, idMesa, nombreMesa) {
		if (!venta || !venta.id) {
			return false;
		}
		if (typeof window.abrirModalCobrarCuenta !== "function" || !$("#modalCobrarCuenta").length) {
			swal({
				type: "warning",
				title: "Cobrar",
				text: "No está disponible el cobro en esta pantalla."
			});
			return false;
		}
		var mesaId = Number(idMesa || idMesaVerActual || venta.id_mesa || 0);
		var nombre = nombreMesa || nombreMesaVerActual || "Mesa";
		return window.abrirModalCobrarCuenta({
			idVenta: venta.id,
			total: venta.total,
			codigo: venta.codigo,
			idMesa: mesaId,
			etiquetaLiberar: etiquetaLiberarMesa(nombre),
			forzarLiberar: true,
			onSuccess: function () {
				if (typeof window.MesaVerAtencion.onLiberada === "function") {
					window.MesaVerAtencion.onLiberada();
				} else if (
					/[?&]ruta=mesas(?:&|$)/.test(window.location.search) ||
					/\/mesas\/?$/.test(window.location.pathname)
				) {
					window.location.reload();
				}
			}
		});
	}

	function renderPedidoDetalle(venta) {
		ventaSeleccionadaVer = venta || null;
		var $card = $("#pedidoDetalleVerMesa");
		if (!venta) {
			$card.html('<div style="padding:16px;" class="text-muted">Sin pedidos en esta atención.</div>');
			$("#btnCobrarVerMesa").hide();
			return;
		}

		var ticket = String(venta.codigo || "").replace(/^0+/, "") || venta.codigo;
		var estado = String(venta.estado_pago || "").toUpperCase();
		var badge =
			estado === "PENDIENTE"
				? '<span class="label label-warning">Pendiente</span>'
				: '<span class="label label-success">Pagada</span>';

		var filas = "";
		var items = venta.items || [];
		if (!items.length) {
			filas = '<tr><td colspan="4" class="text-center text-muted">Sin productos</td></tr>';
		} else {
			items.forEach(function (it) {
				filas +=
					"<tr>" +
					"<td>" +
					escapeHtml(it.producto || "") +
					"</td>" +
					'<td class="text-center">' +
					escapeHtml(String(it.cantidad || 0)) +
					"</td>" +
					'<td class="text-right">' +
					formatoBs(it.precio_venta) +
					"</td>" +
					'<td class="text-right">' +
					formatoBs(it.subtotal) +
					"</td>" +
					"</tr>";
			});
		}

		$card.html(
			'<div class="mesa-ver-pedido-head">' +
				"<div>" +
				"<strong>Ticket #" +
				escapeHtml(ticket) +
				"</strong>" +
				"<small>" +
				escapeHtml(formatearFechaAtencion(venta.fecha)) +
				" · Cajero: " +
				escapeHtml(venta.cajero || "—") +
				"</small>" +
				"</div>" +
				badge +
				"</div>" +
				'<div class="mesa-ver-pedido-body">' +
				'<table class="table table-condensed" style="margin:0;">' +
				"<thead><tr>" +
				"<th>Producto</th><th class='text-center'>Cant.</th>" +
				"<th class='text-right'>Precio</th><th class='text-right'>Subtotal</th>" +
				"</tr></thead>" +
				"<tbody>" +
				filas +
				"</tbody></table>" +
				"</div>" +
				'<div class="mesa-ver-pedido-foot">' +
				"<span>Total del ticket</span>" +
				"<span>" +
				formatoBs(venta.total) +
				"</span>" +
				"</div>"
		);

		if (estado === "PENDIENTE") {
			$("#btnCobrarVerMesa")
				.attr("title", "Cobrar esta cuenta y liberar la mesa sin salir de la pantalla")
				.show();
		} else {
			$("#btnCobrarVerMesa").hide();
		}
	}

	function cargarTicketEnIframe(idVenta) {
		liberarTicketBlobUrl();
		$("#cargandoTicketVerMesa").addClass("visible");

		fetch("extensiones/tcpdf/pdf/factura.php?codigo=" + encodeURIComponent(idVenta), {
			method: "GET",
			headers: { "Content-Type": "application/json" }
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error("HTTP " + response.status);
				}
				return response.json();
			})
			.then(function (data) {
				$("#cargandoTicketVerMesa").removeClass("visible");
				if (!data || !data.success || !data.facturaBase64) {
					swal({
						type: "warning",
						title: "Ticket",
						text: "No se pudo generar la vista del ticket."
					});
					return;
				}
				var binary = atob(data.facturaBase64);
				var bytes = new Uint8Array(binary.length);
				for (var i = 0; i < binary.length; i++) {
					bytes[i] = binary.charCodeAt(i);
				}
				var blob = new Blob([bytes], { type: "application/pdf" });
				ticketBlobUrlActual = URL.createObjectURL(blob);
				$("#iframeTicketVerMesa").attr("src", ticketBlobUrlActual);
			})
			.catch(function () {
				$("#cargandoTicketVerMesa").removeClass("visible");
				swal({
					type: "error",
					title: "Error",
					text: "No se pudo cargar el ticket."
				});
			});
	}

	function seleccionarVentaVerMesa(idVenta) {
		var venta = null;
		ventasAtencionCache.forEach(function (v) {
			if (String(v.id) === String(idVenta)) {
				venta = v;
			}
		});
		$("#listaTicketsVerMesa .btn").removeClass("btn-primary active").addClass("btn-default");
		$('#listaTicketsVerMesa .btn[data-id-venta="' + idVenta + '"]')
			.removeClass("btn-default")
			.addClass("btn-primary active");
		renderPedidoDetalle(venta);
		if (venta) {
			cargarTicketEnIframe(venta.id);
		}
	}

	function confirmarYEjecutarLiberacion(idMesa, nombre) {
		swal({
			title: "¿Liberar " + nombre + "?",
			text: "La mesa quedará libre para otra venta.",
			type: "warning",
			showCancelButton: true,
			confirmButtonColor: "#00a65a",
			confirmButtonText: "Sí, liberar",
			cancelButtonText: "Cancelar"
		}).then(function (result) {
			if (!result || !result.value) {
				return;
			}

			var datos = new FormData();
			datos.append("liberarMesaDesdeSelector", idMesa);
			$("#btnLiberarDesdeVerMesa").prop("disabled", true);

			$.ajax({
				url: "ajax/mesas.ajax.php",
				method: "POST",
				data: datos,
				cache: false,
				contentType: false,
				processData: false,
				dataType: "json",
				success: function (resp) {
					$("#btnLiberarDesdeVerMesa").prop("disabled", false);
					if (!resp || !resp.ok) {
						swal({
							type: "error",
							title: "No se liberó",
							text: (resp && resp.mensaje) || "No se pudo liberar la mesa."
						});
						return;
					}
					swal({
						type: "success",
						title: "Mesa liberada",
						text: resp.mensaje || (nombre + " quedó disponible."),
						timer: 1600,
						showConfirmButton: false
					}).then(function () {
						if (typeof window.MesaVerAtencion.onLiberada === "function") {
							window.MesaVerAtencion.onLiberada();
						} else if (/[?&]ruta=mesas(?:&|$)/.test(window.location.search) || /\/mesas\/?$/.test(window.location.pathname)) {
							window.location.reload();
						}
					});
				},
				error: function () {
					$("#btnLiberarDesdeVerMesa").prop("disabled", false);
					swal({
						type: "error",
						title: "Error",
						text: "No se pudo comunicar con el servidor."
					});
				}
			});
		});
	}

	/** Como en pollos360: no depender de idMesaVerActual tras cerrar el modal (hidden lo limpia). */
	function liberarMesaDesdeModal(idMesa, nombre) {
		idMesa = Number(idMesa) || 0;
		if (!idMesa) {
			return;
		}
		nombre = nombre || "mesa";

		var datosDetalle = new FormData();
		datosDetalle.append("detalleAtencionMesa", idMesa);
		$("#btnLiberarDesdeVerMesa").prop("disabled", true);

		$.ajax({
			url: "ajax/mesas.ajax.php",
			method: "POST",
			data: datosDetalle,
			cache: false,
			contentType: false,
			processData: false,
			dataType: "json",
			success: function (detalle) {
				$("#btnLiberarDesdeVerMesa").prop("disabled", false);
				if (detalle && detalle.ok === false) {
					swal({
						type: "error",
						title: "No se liberó",
						text: detalle.mensaje || "No autorizado o sin atención."
					});
					return;
				}
				if (detalle && detalle.ok && detalle.tiene_deuda) {
					swal({
						type: "warning",
						title: "Hay venta por cobrar",
						text:
							"No se puede liberar " +
							nombre +
							" mientras existan cuentas pendientes (Bs " +
							Number(detalle.total_pendiente || 0).toFixed(2) +
							"). Cobre la cuenta primero.",
						showCancelButton: true,
						confirmButtonColor: "#00a65a",
						cancelButtonColor: "#3c8dbc",
						confirmButtonText: "Cobrar",
						cancelButtonText: "Cerrar"
					}).then(function (result) {
						if (!result || !result.value) {
							return;
						}
						var ventaPend = primeraVentaPendiente(detalle.ventas);
						if (!ventaPend) {
							return;
						}
						abrirCobrarPendienteEnPantalla(ventaPend, idMesa, nombre);
					});
					return;
				}
				confirmarYEjecutarLiberacion(idMesa, nombre);
			},
			error: function () {
				$("#btnLiberarDesdeVerMesa").prop("disabled", false);
				confirmarYEjecutarLiberacion(idMesa, nombre);
			}
		});
	}

	function abrirVerAtencionMesa(idMesa, nombre, capacidad) {
		idMesa = Number(idMesa) || 0;
		if (idMesa <= 0) {
			return;
		}
		nombre = nombre || "Mesa";
		capacidadMesaVerActual = capacidad != null ? Number(capacidad) : null;
		idMesaVerActual = idMesa;
		nombreMesaVerActual = nombre;

		var datos = new FormData();
		datos.append("detalleAtencionMesa", idMesa);

		$.ajax({
			url: "ajax/mesas.ajax.php",
			method: "POST",
			data: datos,
			cache: false,
			contentType: false,
			processData: false,
			dataType: "json",
			success: function (resp) {
				if (!resp || !resp.ok) {
					swal({
						type: "error",
						title: "Error",
						text: (resp && resp.mensaje) || "No se pudo cargar la atención."
					});
					return;
				}

				detalleAtencionCache = resp;
				ventasAtencionCache = resp.ventas || [];

				var capacidadShow =
					(resp.mesa && resp.mesa.capacidad) || capacidadMesaVerActual || "—";
				var personasTxt =
					capacidadShow + (Number(capacidadShow) === 1 ? " persona" : " personas");
				var inicio =
					resp.atencion && resp.atencion.fecha_apertura
						? formatearFechaAtencion(resp.atencion.fecha_apertura)
						: "—";

				$("#tituloVerAtencionMesaVenta").text(resp.nombre_mesa || nombre);
				$("#metaVerAtencionMesaVenta").text(
					personasTxt +
						"  ·  Mesero: " +
						(resp.mesero || "s/n") +
						"  ·  Inicio: " +
						inicio
				);
				$("#verMesaTotalConsumido").text(formatoBs(resp.total_consumido));
				$("#verMesaTotalPagado").text(formatoBs(resp.total_pagado));
				$("#verMesaTotalPendiente").text(formatoBs(resp.total_pendiente));
				$("#tituloPedidosVerMesa").text(
					"Pedidos de la atención (" +
						(resp.cantidad_pedidos || ventasAtencionCache.length) +
						")"
				);

				var $btnLibVer = $("#btnLiberarDesdeVerMesa");
				$btnLibVer.removeClass("mesa-accion-resaltar");
				if (resp.tiene_deuda) {
					$btnLibVer.hide();
				} else {
					$btnLibVer.show();
					void $btnLibVer[0].offsetWidth;
					$btnLibVer.addClass("mesa-accion-resaltar");
				}

				var $tabs = $("#listaTicketsVerMesa");
				$tabs.empty();
				liberarTicketBlobUrl();

				if (!ventasAtencionCache.length) {
					renderPedidoDetalle(null);
					$tabs.html('<span class="text-muted">No hay tickets para mostrar.</span>');
					$("#modalVerAtencionMesaVenta").modal("show");
					return;
				}

				if (ventasAtencionCache.length > 1) {
					ventasAtencionCache.forEach(function (v) {
						var ticket = String(v.codigo || "").replace(/^0+/, "") || v.codigo;
						var estado = String(v.estado_pago || "").toUpperCase();
						var $btn = $('<button type="button" class="btn btn-default btn-sm"></button>');
						$btn.attr("data-id-venta", v.id);
						$btn.text(
							"Ticket #" + ticket + " · " + (estado === "PENDIENTE" ? "Pendiente" : "Pagada")
						);
						$btn.on("click", function () {
							seleccionarVentaVerMesa(v.id);
						});
						$tabs.append($btn);
					});
				}

				var priorizar =
					ventasAtencionCache.find(function (v) {
						return String(v.estado_pago || "").toUpperCase() === "PENDIENTE";
					}) || ventasAtencionCache[ventasAtencionCache.length - 1];

				$("#modalVerAtencionMesaVenta").modal("show");
				seleccionarVentaVerMesa(priorizar.id);
			},
			error: function () {
				swal({
					type: "error",
					title: "Error",
					text: "No se pudo comunicar con el servidor."
				});
			}
		});
	}

	window.MesaVerAtencion = {
		abrir: abrirVerAtencionMesa,
		onLiberada: null
	};
	window.abrirVerAtencionMesa = abrirVerAtencionMesa;

	$("#modalVerAtencionMesaVenta").on("hidden.bs.modal", function () {
		liberarTicketBlobUrl();
		ventasAtencionCache = [];
		detalleAtencionCache = null;
		idMesaVerActual = null;
		nombreMesaVerActual = "";
		capacidadMesaVerActual = null;
		ventaSeleccionadaVer = null;
		$("#btnLiberarDesdeVerMesa").removeClass("mesa-accion-resaltar");
	});

	$("#btnLiberarDesdeVerMesa").on("click", function () {
		// Capturar antes del hide: el handler hidden limpia idMesaVerActual.
		var idMesa = idMesaVerActual;
		var nombre = nombreMesaVerActual || "mesa";
		if (!idMesa) {
			return;
		}
		$("#modalVerAtencionMesaVenta").one("hidden.bs.modal", function () {
			liberarMesaDesdeModal(idMesa, nombre);
		});
		$("#modalVerAtencionMesaVenta").modal("hide");
	});

	$("#btnCobrarVerMesa").on("click", function () {
		var venta = ventaSeleccionadaVer;
		var idMesa = idMesaVerActual;
		var nombre = nombreMesaVerActual || "mesa";
		if (!venta || !venta.id) {
			return;
		}
		$("#modalVerAtencionMesaVenta").one("hidden.bs.modal", function () {
			abrirCobrarPendienteEnPantalla(venta, idMesa, nombre);
		});
		$("#modalVerAtencionMesaVenta").modal("hide");
	});
})(jQuery);
