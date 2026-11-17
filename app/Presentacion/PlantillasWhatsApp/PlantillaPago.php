<?php

declare(strict_types=1);

namespace App\Presentacion\PlantillasWhatsApp;

/**
 * Plantillas interactivas de WhatsApp para el módulo de Pago de Facturas (Mock Alpha).
 * Cumple estrictamente con la especificación de Meta WhatsApp Cloud API (Graph API).
 */
class PlantillaPago
{
    /**
     * Construye un mensaje interactivo de tipo lista para seleccionar las facturas a cancelar.
     * Implementa la regla estricta: NO se puede pagar saltado (las opciones son acumulativas
     * desde la factura más antigua hasta la elegida).
     *
     * @param string $codSocio Código fijo del socio
     * @param array $facturasPendientes Lista de facturas pendientes/vencidas
     * @param float $totalRedondeado Monto total adeudado
     * @return array Payload interactivo para Meta
     */
    public static function selectorFacturas(string $codSocio, array $facturasPendientes, float $totalRedondeado): array
    {
        $cantidad = count($facturasPendientes);
        $totalFormateado = number_format($totalRedondeado, 2, ',', '.');

        $detallePeriodos = "📋 *Detalle de periodos:*\n";
        $contador = 1;
        foreach ($facturasPendientes as $f) {
            $montoF = number_format((float)($f['monto'] ?? 0.0), 2, ',', '.');
            $periodo = (string)($f['periodo'] ?? '');
            $detallePeriodos .= "{$contador}. Periodo: {$periodo} — *{$montoF} Bs.* (Pendiente)\n";
            $contador++;
        }
        $detallePeriodos = trim($detallePeriodos);

        $bodyText = "🧾 *Estado de Cuenta - Facturas Pendientes*\n" .
                    "📌 Código Fijo: *{$codSocio}*\n" .
                    "⚠️ Facturas por regularizar: *{$cantidad}*\n" .
                    "💰 Total a pagar: *{$totalFormateado} Bs.*\n\n" .
                    "{$detallePeriodos}\n\n" .
                    "📲 *Canales de pago disponibles:*\n" .
                    "1. *Simulación QR en WhatsApp (Prueba Piloto):* Elige cuántos periodos pagar para simular el proceso de cobro digital.\n" .
                    "2. *Enlace Oficial Web (Multipago):*\n" .
                    "👉 https://multipago.com/service/cosmol_payment/first\n\n" .
                    "Toca el botón abajo para elegir tus periodos a cancelar 👇";

        $rows = [];
        $montoAcumulado = 0.0;
        $periodosAcumulados = [];

        for ($i = 0; $i < $cantidad; $i++) {
            $f = $facturasPendientes[$i];
            $montoAcumulado += (float)($f['monto'] ?? 0.0);
            $periodosAcumulados[] = $f['periodo'] ?? '';
            $numFacturas = $i + 1;

            $montoF = number_format($montoAcumulado, 2, ',', '.');
            $periodosStr = implode(', ', $periodosAcumulados);

            $tituloFila = ($numFacturas === 1) 
                ? "Pagar 1 Factura" 
                : (($numFacturas === $cantidad) ? "Pagar Todo ({$numFacturas} fac)" : "Pagar {$numFacturas} Facturas");

            $descFila = "Total: {$montoF} Bs. ({$periodosStr})";
            if (mb_strlen($descFila) > 70) {
                $descFila = "Total: {$montoF} Bs. (Hasta {$f['periodo']})";
            }

            $rows[] = [
                'id' => "PAGO_SELEC_{$numFacturas}_{$codSocio}",
                'title' => mb_substr($tituloFila, 0, 24),
                'description' => mb_substr($descFila, 0, 72)
            ];
        }

        // Fila de retorno / cancelación
        $rowsNavegacion = [
            [
                'id' => 'MENU_PRINCIPAL_VOLVER',
                'title' => '❌ Cancelar y Volver',
                'description' => 'Terminar la acción y regresar al menú'
            ]
        ];

        return [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'list',
                'header' => [
                    'type' => 'text',
                    'text' => 'Opciones de Pago'
                ],
                'body' => [
                    'text' => $bodyText
                ],
                'footer' => [
                    'text' => 'COSMOL R.L. — Pagos Digitales'
                ],
                'action' => [
                    'button' => 'Elegir Facturas 👇',
                    'sections' => [
                        [
                            'title' => 'Periodos Acumulados',
                            'rows' => $rows
                        ],
                        [
                            'title' => 'Navegación',
                            'rows' => $rowsNavegacion
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Muestra el Código QR generado dinámicamente con cabecera de imagen en un mensaje interactivo
     * con botones de confirmación y cancelación.
     *
     * @param string $codSocio
     * @param int $cantidad
     * @param float $montoTotal
     * @param string $periodosTexto
     * @return array
     */
    public static function mostrarQrPago(string $codSocio, int $cantidad, float $montoTotal, string $periodosTexto): array
    {
        $montoFormateado = number_format($montoTotal, 2, ',', '.');
        $plural = $cantidad > 1 ? 's' : '';

        // Generación dinámica de QR con los datos de cobro simulados
        $qrData = urlencode("COSMOL_PAGO_QR|SOCIO:{$codSocio}|MONTO:{$montoTotal}|PERIODOS:{$periodosTexto}");
        $qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=400x400&data={$qrData}&margin=10";

        $bodyText = "💳 *Pago por QR Simple — COSMOL R.L. (MÓDULO DE PRUEBA)*\n\n" .
                    "⚠️ *ATENCIÓN — SIMULACIÓN PILOTO:*\n" .
                    "_Este código QR es únicamente de prueba y demostración. NO realices transferencias de dinero real a este código QR, ya que NO se registrará en el sistema comercial ni cancelará tus facturas reales de COSMOL R.L._\n\n" .
                    "📌 Código Fijo: *{$codSocio}*\n" .
                    "🧾 Factura{$plural} a cancelar: *{$cantidad}* ({$periodosTexto})\n" .
                    "💰 Monto simulado: *{$montoFormateado} Bs.*\n" .
                    "⏱️ Validez: *15 minutos*\n\n" .
                    "📲 *Para evaluar el flujo en esta prueba:*\n" .
                    "Presiona el botón *\"✅ Simular Pago\"* para generar un comprobante digital demostrativo.\n\n" .
                    "_(Para pagos reales y oficiales, utiliza el enlace de Multipago o acude a nuestras oficinas centrales)._";

        return [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'header' => [
                    'type' => 'image',
                    'image' => [
                        'link' => $qrImageUrl
                    ]
                ],
                'body' => [
                    'text' => $bodyText
                ],
                'footer' => [
                    'text' => 'Simulación de Cobro QR'
                ],
                'action' => [
                    'buttons' => [
                        [
                            'type' => 'reply',
                            'reply' => [
                                'id' => "PAGO_CONFIRMAR_{$cantidad}_{$codSocio}",
                                'title' => '✅ Simular Pago'
                            ]
                        ],
                        [
                            'type' => 'reply',
                            'reply' => [
                                'id' => 'MENU_PRINCIPAL_VOLVER',
                                'title' => '❌ Cancelar y Volver'
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Genera el comprobante digital de pago exitoso (Mock).
     *
     * @param string $codSocio
     * @param string $nombreSocio
     * @param int $cantidad
     * @param float $montoTotal
     * @param string $periodosTexto
     * @return array
     */
    public static function pagoExitoso(string $codSocio, string $nombreSocio, int $cantidad, float $montoTotal, string $periodosTexto): array
    {
        $montoFormateado = number_format($montoTotal, 2, ',', '.');
        $nroRecibo = 'REC-MOCK-' . strtoupper(substr(md5($codSocio . time()), 0, 8));
        $fechaHora = date('d/m/Y H:i');

        $bodyText = "🎉 *¡Pago Simulado con Éxito!* (Entorno de Pruebas)\n\n" .
                    "🏢 *COOPERATIVA DE SERVICIOS PÚBLICOS MONTERO R.L.*\n" .
                    "🧾 *Nº de Comprobante:* #{$nroRecibo} (DEMO)\n" .
                    "📌 Código Fijo: *{$codSocio}*\n" .
                    "👤 Titular: *" . (!empty($nombreSocio) ? $nombreSocio : 'Socio') . "*\n" .
                    "📅 Fecha y hora: *{$fechaHora}*\n" .
                    "💰 Monto simulado: *{$montoFormateado} Bs.*\n" .
                    "📋 Periodos: *{$periodosTexto}* ({$cantidad} fac.)\n" .
                    "💳 Medio: *QR Simple (Simulación)*\n" .
                    "✅ Estado: *CONCILIADO EN PRUEBAS*\n\n" .
                    "⚠️ *Recordatorio importante:* Esta es una simulación de prueba y *NO cancela tus facturas reales en el sistema comercial de COSMOL R.L.* Para pagos oficiales, visita la plataforma de Multipago o acude a nuestras oficinas.";

        return [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => [
                    'text' => $bodyText
                ],
                'footer' => [
                    'text' => 'COSMOL R.L. — Transacción Exitosa'
                ],
                'action' => [
                    'buttons' => [
                        [
                            'type' => 'reply',
                            'reply' => [
                                'id' => 'MENU_PRINCIPAL_VOLVER',
                                'title' => '📋 Mostrar Menú'
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }
}

