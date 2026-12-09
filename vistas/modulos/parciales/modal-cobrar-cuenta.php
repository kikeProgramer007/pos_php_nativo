<?php
/**
 * Modal cobrar cuenta pendiente (Administrar ventas / crear-venta / mesas).
 * Requiere sesión con id de usuario para idVendedorCobro.
 */
if (!isset($_SESSION["id"])) {
	return;
}
?>
<!-- Modal cobrar cuenta pendiente -->
<div id="modalCobrarCuenta" class="modal fade" role="dialog">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title text-uppercase" id="tituloModalCobrarCuenta">Cobrar cuenta</h4>
      </div>
      <div class="modal-body">
        <input type="hidden" id="idVentaCobrar" value="">
        <input type="hidden" id="idVendedorCobro" value="<?php echo intval($_SESSION['id']); ?>">
        <input type="hidden" id="idMesaCobrar" value="">
        <input type="hidden" id="forzarLiberarMesaCobro" value="0">
        <div class="form-group">
          <label>N° Ticket</label>
          <input type="text" class="form-control" id="ticketCobrar" readonly>
        </div>
        <div class="form-group">
          <label>Total a cobrar (Bs)</label>
          <input type="text" class="form-control" id="totalVentaCobro" readonly>
        </div>
        <div class="form-group">
          <label>Tipo de pago</label>
          <select class="form-control" id="tipoPagoCobro">
            <option value="1">Efectivo</option>
            <option value="2">QR</option>
            <option value="4">Qr y Efectivo (Mixto)</option>
          </select>
        </div>
        <div class="form-group" id="grupoEfectivoCobro">
          <label>Pago en efectivo</label>
          <input type="number" class="form-control" id="nuevoValorEfectivoCobro" min="0" step="0.01" value="0">
        </div>
        <div class="form-group" id="grupoQRCobro" style="display:none;">
          <label>Pago en QR</label>
          <input type="number" class="form-control" id="nuevoValorQRCobro" min="0" step="0.01" value="0">
        </div>
        <div class="form-group" id="grupoCambioCobro">
          <label>Cambio</label>
          <input type="text" class="form-control" id="nuevoCambioEfectivoCobro" readonly value="0.00">
        </div>
        <div class="checkbox" id="grupoLiberarMesaCobro" style="display:none;margin-top:12px;">
          <label
            id="lblWrapLiberarMesaCobro"
            style="color:#222;font-weight:700;cursor:pointer;"
            data-toggle="tooltip"
            data-placement="top"
            title="Al cobrar, deja la mesa libre si ya no quedan cuentas pendientes. Desmarque si el cliente sigue en la mesa.">
            <input type="checkbox" id="chkLiberarMesaCobro" value="1" checked>
            <span id="lblLiberarMesaCobro">LIBERAR MESA</span>
          </label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-success" id="btnConfirmarCobro">Cobrar cuenta</button>
      </div>
    </div>
  </div>
</div>
