<?php
/**
 * Modal compartido: ver atención de mesa (Crear venta + Administración Mesas).
 */
?>
<style>
  @keyframes mesa-accion-pulso {
    0%, 100% {
      box-shadow: 0 0 0 0 rgba(0, 166, 90, 0.65);
      transform: scale(1);
    }
    50% {
      box-shadow: 0 0 0 8px rgba(0, 166, 90, 0);
      transform: scale(1.06);
    }
  }

  #btnLiberarDesdeVerMesa.mesa-accion-resaltar {
    border-width: 2px;
    animation: mesa-accion-pulso 1s ease-in-out 4;
  }

  #modalVerAtencionMesaVenta .modal-dialog {
    width: 92%;
    max-width: 980px;
  }

  #modalVerAtencionMesaVenta .modal-header {
    background: #2f6fa8;
    color: #fff;
    border-bottom: 0;
  }

  #modalVerAtencionMesaVenta .modal-header .close {
    color: #fff;
    opacity: 0.9;
    text-shadow: none;
  }

  .mesa-ver-cabecera {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding: 10px 12px;
    background: #f5f8fb;
    border: 1px solid #e5eaf0;
    border-radius: 8px;
    margin-bottom: 12px;
  }

  .mesa-ver-cabecera-izq {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
  }

  .mesa-ver-cabecera-ico {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: #e8f2fa;
    color: #2f6fa8;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  .mesa-ver-cabecera-ico .ico-mesa,
  .mesa-ver-cabecera-ico .fa {
    font-size: 20px;
  }

  .mesa-ver-cabecera-ico .ico-mesa {
    width: 22px;
    height: 22px;
    display: inline-block;
    background-color: currentColor;
    -webkit-mask: url("vistas/img/iconos/mesa.svg") center / contain no-repeat;
    mask: url("vistas/img/iconos/mesa.svg") center / contain no-repeat;
  }

  .mesa-ver-cabecera h5 {
    margin: 0 0 2px;
    font-size: 16px;
    font-weight: 700;
    color: #234;
  }

  .mesa-ver-cabecera-meta {
    font-size: 12px;
    color: #6a7684;
  }

  .mesa-ver-badge-ocupada {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #fdecea;
    color: #c0392b;
    border: 1px solid #f5c6cb;
    border-radius: 999px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 700;
  }

  .mesa-ver-badge-ocupada .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #dd4b39;
  }

  .mesa-ver-totales {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 14px;
  }

  .mesa-ver-total-card {
    border-radius: 10px;
    padding: 12px 14px;
    border: 1px solid transparent;
  }

  .mesa-ver-total-card .lbl {
    display: block;
    font-size: 12px;
    color: #5b6b7c;
    margin-bottom: 4px;
  }

  .mesa-ver-total-card .val {
    font-size: 20px;
    font-weight: 700;
    color: #243447;
  }

  .mesa-ver-total-card.total {
    background: #eef6fc;
    border-color: #d6e8f6;
  }

  .mesa-ver-total-card.pagado {
    background: #eefaf1;
    border-color: #d4efdf;
  }

  .mesa-ver-total-card.pendiente {
    background: #fdf1f0;
    border-color: #f5d0cd;
  }

  .mesa-ver-total-card.pendiente .val {
    color: #c0392b;
  }

  .mesa-ver-pedidos-titulo {
    margin: 0 0 10px;
    font-size: 14px;
    font-weight: 700;
    color: #334;
  }

  .mesa-ver-layout {
    display: flex;
    gap: 12px;
    align-items: stretch;
    min-height: 420px;
  }

  .mesa-ver-col-datos,
  .mesa-ver-col-ticket {
    flex: 1 1 50%;
    min-width: 0;
  }

  .mesa-ver-pedido-card {
    border: 1px solid #dbe3ec;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
    height: 100%;
    display: flex;
    flex-direction: column;
  }

  .mesa-ver-pedido-head {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    align-items: flex-start;
    padding: 10px 12px;
    background: #eef5fb;
    border-bottom: 1px solid #dbe7f2;
  }

  .mesa-ver-pedido-head strong {
    display: block;
    font-size: 14px;
    color: #234;
  }

  .mesa-ver-pedido-head small {
    color: #6a7684;
  }

  .mesa-ver-pedido-body {
    padding: 0;
    flex: 1;
    overflow: auto;
  }

  .mesa-ver-pedido-body table {
    margin: 0;
  }

  .mesa-ver-pedido-foot {
    padding: 10px 12px;
    border-top: 1px solid #e5eaf0;
    display: flex;
    justify-content: space-between;
    font-weight: 700;
    background: #fafbfc;
  }

  .mesa-ver-tickets-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 8px;
  }

  .mesa-ver-tickets-tabs .btn {
    font-size: 12px;
  }

  .mesa-ver-ticket-frame-wrap {
    position: relative;
    height: 100%;
    min-height: 420px;
    border: 1px solid #dbe3ec;
    border-radius: 10px;
    overflow: hidden;
    background: #f0f3f6;
    display: flex;
    justify-content: center;
  }

  #iframeTicketVerMesa {
    width: 100%;
    max-width: 320px;
    height: 100%;
    min-height: 420px;
    border: 0;
    background: #fff;
  }

  .mesa-ver-ticket-loading {
    position: absolute;
    inset: 0;
    display: none;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.88);
    font-weight: 600;
    color: #555;
    z-index: 2;
  }

  .mesa-ver-ticket-loading.visible {
    display: flex;
  }

  #modalVerAtencionMesaVenta .modal-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  #modalVerAtencionMesaVenta .modal-footer-right {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-left: auto;
  }

  @media (max-width: 991px) {
    .mesa-ver-layout,
    .mesa-ver-totales {
      flex-direction: column;
      grid-template-columns: 1fr;
    }

    .mesa-ver-layout {
      display: flex;
    }
  }
</style>

<div id="modalVerAtencionMesaVenta" class="modal fade" role="dialog">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title"><i class="fa fa-eye"></i> Ver atención en mesa</h4>
      </div>
      <div class="modal-body">
        <div class="mesa-ver-cabecera">
          <div class="mesa-ver-cabecera-izq">
            <div class="mesa-ver-cabecera-ico">
              <i class="ico-mesa" aria-hidden="true"></i>
            </div>
            <div>
              <h5 id="tituloVerAtencionMesaVenta">Mesa</h5>
              <div class="mesa-ver-cabecera-meta" id="metaVerAtencionMesaVenta"></div>
            </div>
          </div>
          <span class="mesa-ver-badge-ocupada"><i class="dot"></i> Ocupada</span>
        </div>

        <div class="mesa-ver-totales">
          <div class="mesa-ver-total-card total">
            <span class="lbl"><i class="fa fa-file-text-o"></i> Total consumido</span>
            <span class="val" id="verMesaTotalConsumido">Bs 0.00</span>
          </div>
          <div class="mesa-ver-total-card pagado">
            <span class="lbl"><i class="fa fa-money"></i> Pagado</span>
            <span class="val" id="verMesaTotalPagado">Bs 0.00</span>
          </div>
          <div class="mesa-ver-total-card pendiente">
            <span class="lbl"><i class="fa fa-credit-card"></i> Pendiente de pago</span>
            <span class="val" id="verMesaTotalPendiente">Bs 0.00</span>
          </div>
        </div>

        <h5 class="mesa-ver-pedidos-titulo" id="tituloPedidosVerMesa">Pedidos de la atención (0)</h5>
        <div id="listaTicketsVerMesa" class="mesa-ver-tickets-tabs"></div>

        <div class="mesa-ver-layout">
          <div class="mesa-ver-col-datos">
            <div id="pedidoDetalleVerMesa" class="mesa-ver-pedido-card"></div>
          </div>
          <div class="mesa-ver-col-ticket">
            <div class="mesa-ver-ticket-frame-wrap">
              <iframe id="iframeTicketVerMesa" title="Vista del ticket" src="about:blank"></iframe>
              <div id="cargandoTicketVerMesa" class="mesa-ver-ticket-loading">Cargando ticket...</div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">
          <i class="fa fa-times"></i> Cerrar
        </button>
        <div class="modal-footer-right">
          <button type="button" class="btn btn-primary" id="btnCobrarVerMesa" style="display:none;">
            <i class="fa fa-money"></i> Cobrar y liberar mesa
          </button>
          <button type="button" class="btn btn-success" id="btnLiberarDesdeVerMesa">
            <i class="fa fa-check-circle"></i> Liberar mesa
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
