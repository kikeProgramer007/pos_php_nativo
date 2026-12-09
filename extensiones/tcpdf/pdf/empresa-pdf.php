<?php

require_once __DIR__ . "/../../../modelos/empresa.modelo.php";

/**
 * Logo de reportes desde tabla empresa (columna logo).
 * Devuelve ruta absoluta usable por TCPDF/FPDF, o "" si no hay logo válido.
 * No usa un logo de marca quemado: si no hay archivo en BD, no se imprime logo.
 */
function empresaPdfLogo()
{
	$fila = ModeloEmpresa::mdlActual();
	$logo = $fila ? trim((string) ($fila["logo"] ?? "")) : "";
	if ($logo === "") {
		return "";
	}

	$pdfDir = str_replace("\\", "/", __DIR__);
	$root = str_replace("\\", "/", dirname(__DIR__, 3));
	$logoNorm = ltrim(str_replace("\\", "/", $logo), "/");

	$candidatos = array(
		$pdfDir . "/" . $logoNorm,
		$root . "/" . $logoNorm,
		$root . "/extensiones/tcpdf/pdf/" . $logoNorm,
		$pdfDir . "/images/" . basename($logoNorm),
	);

	foreach ($candidatos as $abs) {
		if (is_file($abs)) {
			return $abs;
		}
	}
	return "";
}

/** Dibuja el logo si existe; si no, no hace nada. */
function empresaPdfDibujarLogo($pdf, $x, $y, $w, $h = 0)
{
	$logo = empresaPdfLogo();
	if ($logo === "") {
		return false;
	}
	if ($h > 0) {
		$pdf->Image($logo, $x, $y, $w, $h);
	} else {
		$pdf->Image($logo, $x, $y, $w);
	}
	return true;
}

/**
 * Nombre y dirección desde tabla empresa (módulo Empresa).
 * Los argumentos solo son respaldo si la BD no tiene fila / campos vacíos.
 */
function empresaPdfTextos($nombre = "", $direccion = "")
{
	$fila = ModeloEmpresa::mdlActual();
	if (!$fila) {
		return array((string) $nombre, (string) $direccion);
	}
	$nombreFila = trim((string) ($fila["nombre"] ?? ""));
	$direccionFila = trim((string) ($fila["direccion"] ?? ""));
	if ($nombreFila !== "") {
		$nombre = $nombreFila;
	}
	if ($direccionFila !== "") {
		$direccion = $direccionFila;
	}
	return array((string) $nombre, (string) $direccion);
}
