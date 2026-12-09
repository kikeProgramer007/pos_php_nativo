<?php

require_once __DIR__ . "/../../../modelos/empresa.modelo.php";
require_once "../../../controladores/ventas.controlador.php";
require_once "../../../modelos/ventas.modelo.php";

require_once "../../../controladores/clientes.controlador.php";
require_once "../../../modelos/clientes.modelo.php";

require_once "../../../controladores/meseros.controlador.php";
require_once "../../../modelos/meseros.modelo.php";

require_once "../../../controladores/usuarios.controlador.php";
require_once "../../../modelos/usuarios.modelo.php";

require_once "../../../controladores/productos.controlador.php";
require_once "../../../modelos/productos.modelo.php";

require_once "../../../modelos/mesas.modelo.php";

class imprimirFactura
{
    public $codigo;

    public function pdfToBase64(TCPDF $pdf): string {
        return base64_encode($pdf->Output('', 'S')); // S = string
    }
    
    public function traerImpresionFactura()
    {

        // Obtener información de la venta
        $itemVenta = "id";
        $valorVenta = $this->codigo;

        $respuestaVenta = ControladorVentas::ctrMostrarVentas($itemVenta, $valorVenta);
        if($respuestaVenta!=null){
        $fecha = date('d-m-Y H:i:s a', strtotime($respuestaVenta["fecha"]));
        $fechaSolo = date('d-m-Y', strtotime($respuestaVenta["fecha"]));
        $horaSolo = date('H:i:s a', strtotime($respuestaVenta["fecha"]));
        $productos = ControladorVentas::ctrMostrarDetalleVentas($respuestaVenta['id']);

        if (isset($_GET['idsDetalle']) && $_GET['idsDetalle'] !== '') {
            $idsFiltrados = array_map('intval', explode(',', $_GET['idsDetalle']));
            $productos = array_values(array_filter($productos, function($item) use ($idsFiltrados) {
                return in_array(intval($item['id']), $idsFiltrados);
            }));
        }

        $total = number_format($respuestaVenta["total"], 2);
        $cambio = number_format($respuestaVenta["cambio"], 2);
        $tipoPago = $respuestaVenta["tipo_pago"];
        $totalPagado = number_format($respuestaVenta["total_pagado"], 2);
        $notaGeneral = trim($respuestaVenta["nota"] ?? '');
        // Obtener información del cliente
        $itemCliente = "id";
        $valorCliente = $respuestaVenta["id_cliente"];
        $respuestaCliente = ControladorClientes::ctrMostrarClientesActivoInactivos($itemCliente, $valorCliente);

        // Obtener información del mesero
        
        $itemMesero = "id";
        $valorMesero = $respuestaVenta["id_mesero"];

        $respuestaMesero = ControladorMeseros::ctrMostrarMeserosActivoInactivo($itemMesero, $valorMesero);

        // Obtener información del vendedor
        $itemVendedor = "id";
        $valorVendedor = $respuestaVenta["id_vendedor"];
        $respuestaVendedor = ControladorUsuarios::ctrMostrarUsuariosActivoInactivo($itemVendedor, $valorVendedor);

        $nombreMesaTicket = "";
        if (!class_exists("ModeloMesas")) {
            require_once __DIR__ . "/../../../modelos/mesas.modelo.php";
        }
        if (!empty($respuestaVenta["id_mesa"])) {
            $nombreMesaTicket = ModeloMesas::mdlTextoMesasVenta($respuestaVenta);
        }
        $htmlMesaCabecera = $nombreMesaTicket !== ""
            ? '<br><span style="font-size: 18px;"><strong>' . htmlspecialchars($nombreMesaTicket, ENT_QUOTES, "UTF-8") . '</strong></span>'
            : "";

        // Configuración del PDF para impresora térmica
        require_once('tcpdf_include.php');

        // Definir altura base (en mm) para encabezado y márgenes.
        $alturaBase = 80;
        // Definir altura por fila (puedes ajustarlo según el contenido).
        $alturaPorFila = 10;

        // Calcular la altura dinámica con margen extra para descuentos y pie de ticket
        $cantidadFilas = count($productos);
        $filasExtra = 10; // encabezado + totales + espacio para pie de ticket
        $alturaTotal = $alturaBase + ($alturaPorFila * ($cantidadFilas + $filasExtra));

        // Crear el documento con la altura calculada
        $pdfFactura = new TCPDF('P', 'mm', array(72, $alturaTotal), true, 'UTF-8', false);

        $pdfFactura->SetMargins(1, 1, 0);
      
        $pdfFactura->setPrintHeader(false);
        $pdfFactura->setPrintFooter(false);
        $pdfFactura->SetAutoPageBreak(false, 0); // Desactivar el salto de página automático

        // Configuración adicional para caracteres especiales
        $pdfFactura->setFontSubsetting(true);

        $pdfFactura->AddPage();
        $pdfFactura->SetFont('helvetica', '', 8);

        $nombreEmpresa = htmlspecialchars(ModeloEmpresa::mdlNombre(), ENT_QUOTES, "UTF-8");

        // PRIMERO: Factura
        $htmlFactura = '<table border="0">
            <tbody>
            <tr>
                <td style="text-align:center;">
                    <span style="font-size: 16px;">' . $nombreEmpresa . '</span><br>
                    <span style="font-size: 25px;"><strong>N° PEDIDO:' . ltrim($respuestaVenta["codigo"], '0') . '</strong></span>' . $htmlMesaCabecera . '<br>
                    <span style="font-size: 8px;">Fecha: ' . $fechaSolo . ' &nbsp;&nbsp; Hora: ' . $horaSolo . '</span>
                </td>
            </tr>
            </tbody>
        </table>
        <table >
            <thead>
            <tr>
             <th width="25%"></th>
             <th width="3%"></th>
             <th width="72%"></th>
            </tr>
            </thead>
          <tbody >
            <tr >
                <td width="25%"><strong>CLIENTE</strong></td>
                <td width="3%"><strong>:</strong></td>
                <td width="72%">' . $respuestaCliente["nombre"] . '</td>
            </tr>
           
                <tr>
                <td width="25%"><strong>MESERO/A</strong></td>
                <td width="3%"><strong>:</strong></td>
                <td width="72%">' . $respuestaMesero["nombre"] . '</td>
            </tr>


            <tr >
                <td width="25%"><strong>CAJERO/A</strong></td>
                <td width="3%"><strong>:</strong></td>
                <td width="72%">' . $respuestaVendedor["nombre"] . '</td>
            </tr>
            <tr >
                <td width="25%"><strong>VÍA PAGO</strong></td>
                <td width="3%"><strong>:</strong></td>
                <td width="72%">' . (($tipoPago !== '' && $tipoPago !== null) ? $tipoPago : 'Pendiente') . '</td>
            </tr>
            <tr >
                <td width="25%"><strong>ATENCIÓN</strong></td>
                <td width="3%"><strong>:</strong></td>
                <td width="72%">' . $respuestaVenta["forma_atencion"] . '</td>
            </tr>
            <tr><td colspan="2"></td></tr>
          </tbody>
        </table>';

        $pdfFactura->writeHTML($htmlFactura, false, false, false, false, '');

        // Productos para la factura
        $htmlFactura = '<table border="0" cellpadding="0" style="width:100%; font-size: 7px; ">
            <tbody>
            <tr>
                <th style="width:41%; border-top: 0.5px solid #000000; border-bottom: 0.5px solid  #000000;  text-align:left;font-weight: bold; ">DETALLE</th>
                <th style="width:9%; border-top: 0.5px solid #000000; border-bottom: 0.5px solid  #000000; text-align:center; font-weight: bold;">F.A</th>
                <th style="width:8%; border-top: 0.5px solid #000000; border-bottom: 0.5px solid  #000000; text-align:center; font-weight: bold;">CNT</th>
                <th style="width:17%; border-top: 0.5px solid #000000; border-bottom: 0.5px solid  #000000;text-align:right; font-weight: bold;">PRECIO</th>
                <th style="width:23%; border-top: 0.5px solid #000000; border-bottom: 0.5px solid  #000000; text-align:right; font-weight: bold;">SUBTOTAL</th>
            </tr>
             ';

        foreach ($productos as $item) {
            $precioOrigTicket = floatval($item['precio_original'] ?? 0);
            if ($precioOrigTicket <= 0) {
                $precioOrigTicket = floatval($item['precio_venta']);
            }
            $cantItem = floatval($item["cantidad"]);
            $subtotalOriginal = round($precioOrigTicket * $cantItem, 2);
            $descTotal = floatval($item['descuento_total'] ?? 0);
            $valorUnitario = number_format($precioOrigTicket, 2);
            $precioTotal = number_format($subtotalOriginal, 2);
            $preferencias = $item['preferencias'] ?? '';
            $nota = $item['nota_adicional'] ?? '';
            
            // Eliminar emojis de las preferencias
            $preferencias = preg_replace('/[\x{1F300}-\x{1F9FF}]/u', '', $preferencias);
            $preferencias = preg_replace('/[❌✅]/u', '', $preferencias);
            $preferencias = trim($preferencias);
            
            $texto = implode(' - ', array_filter([$preferencias, $nota]));
            $preferenciasYNotaAdicional = $texto 
                ? '<br><i><span style="font-size: 9px; color: #000000; font-style: italic;">(' . $texto . ')</span></i>' 
                : '';

            $infoPromo = '';
            if ($descTotal > 0) {
                $infoPromo = '<br><i><span style="font-size: 8px; color: #000000; font-style: italic;">Promo: - Bs ' . number_format($descTotal, 2) .
                    (!empty($item['nombre_promocion']) ? ' (' . htmlspecialchars($item['nombre_promocion']) . ')' : '') .
                    '</span></i>';
            }
          
            $htmlFactura .= '
                <tr>
                    <td style="font-size: 10px; padding: 3px 0;">' . $item["producto"] . $preferenciasYNotaAdicional . $infoPromo . '</td>
                    <td style="text-align:center; font-size: 9px; padding: 3px 0;">' . $item["forma_atencion"] . '</td>
                    <td style="text-align:center; font-size: 9px; padding: 3px 0;">' . $item["cantidad"] . '</td>
                    <td style="text-align:right; font-size: 9px; padding: 3px 0;">' . $valorUnitario . '</td>
                    <td style="text-align:right; font-size: 9px; padding: 3px 0;">' . $precioTotal . '</td>
                </tr>';
        }

        $sumaDescuentos = floatval($respuestaVenta["total_descuento"] ?? 0);
        $sumaBruto = floatval($respuestaVenta["total_bruto"] ?? 0);
        if ($sumaDescuentos <= 0 || $sumaBruto <= 0) {
            $sumaDescuentos = 0;
            $sumaBruto = 0;
            foreach ($productos as $item) {
                $sumaDescuentos += floatval($item['descuento_total'] ?? 0);
                $precioOrig = floatval($item['precio_original'] ?? $item['precio_venta']);
                $sumaBruto += $precioOrig * floatval($item['cantidad']);
            }
        }

        if ($sumaDescuentos > 0) {
            $htmlFactura .= '
            <tr>
                <td colspan="3" style="border-top: 0.5px solid #000000; text-align:left; font-size: 9px;"> <strong>TOTAL ÍTEMS:</strong></td>
                <td colspan="2" style="border-top: 0.5px solid #000000; text-align:right; font-size: 9px;"> Bs ' . number_format($sumaBruto, 2) . '</td>
            </tr>
            <tr>
                <td colspan="3" style="text-align:left; font-size: 9px;"> <strong>TOTAL DESCUENTOS:</strong></td>
                <td colspan="2" style="text-align:right; font-size: 9px;">Bs ' . number_format($sumaDescuentos, 2) . '</td>
            </tr>';
        }

        $htmlFactura .= '
            <tr>
                <td colspan="3" style="border-top: 0.5px solid #000000; text-align:left; font-size: 9px;"> <strong>TOTAL:</strong></td>
                <td colspan="2" style="border-top: 0.5px solid #000000; text-align:right; font-size: 9px;"> Bs ' . $total . '</td>
            </tr>
            <tr>
                <td colspan="3" style="text-align:left; font-size: 9px;"> <strong>PAGADO:</strong></td>
                <td colspan="2" style="text-align:right; font-size: 9px;">Bs ' . $totalPagado . '</td>
            </tr>
            <tr>
                <td colspan="3" style="text-align:left; font-size: 9px;"> <strong>CAMBIO:</strong></td>
                <td colspan="2" style="text-align:right; font-size: 9px;">Bs ' . $cambio . '</td>
            </tr>
            </tbody>
        </table>
         <p style="font-size: 9px; text-align: center;">' . ModeloEmpresa::mdlNotaTicketHtml() . '<br><span style="font-size: 7px; margin-top: 2px;">Sistemas: 73982982</span></p>
        ';

        $pdfFactura->writeHTML($htmlFactura, false, false, false, false, '');
        // Convertir el PDF de la factura a Base64
        $facturaBase64 = $this->pdfToBase64($pdfFactura);
        
        header('Content-Type: application/json');    
        echo json_encode([
            'success' => true,
            'facturaBase64' => $facturaBase64
        ]);
        
        exit;

        }else{
       
            echo'<script>
                    window.location = "../../../crear-venta";
                </script>'; 

        }
    }
}

$factura = new imprimirFactura();
$factura->codigo = $_GET["codigo"];
$factura->traerImpresionFactura();