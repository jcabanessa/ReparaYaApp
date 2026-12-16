<?php
/**
 * Bloque dinámico: Estadísticas de cobertura por zona (Norte, Sur, Este, Oeste).
 * Consume el endpoint real del Producto 3 mediante WordPress HTTP API.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zonas_validas = array( 'Norte', 'Sur', 'Este', 'Oeste' );

$endpoint_campo = '';
if ( function_exists( 'block_value' ) ) {
	$raw_val = block_value( 'endpoint_url' );
	if ( empty( $raw_val ) ) {
		$raw_val = block_value( 'endpoint-url' );
	}
	if ( is_string( $raw_val ) ) {
		$endpoint_campo = trim( $raw_val );
	}
}

$endpoint_url = ! empty( $endpoint_campo )
	? esc_url_raw( $endpoint_campo )
	: ( defined( 'REPARAYA_STATS_ENDPOINT' ) ? esc_url_raw( trim( (string) REPARAYA_STATS_ENDPOINT ) ) : '' );

$error_mensaje = '';
$filas_zonas   = array();
$total_general = 0;

$partes_url = ! empty( $endpoint_url ) ? wp_parse_url( $endpoint_url ) : false;
$es_url_valida = is_array( $partes_url )
	&& ! empty( $partes_url['scheme'] )
	&& in_array( strtolower( $partes_url['scheme'] ), array( 'http', 'https' ), true )
	&& ! empty( $partes_url['host'] )
	&& false !== filter_var( $endpoint_url, FILTER_VALIDATE_URL );

if ( ! $es_url_valida ) {
	$error_mensaje = 'La URL del endpoint de estadísticas no está configurada o no es válida.';

} else {
	$response = wp_remote_get(
		$endpoint_url,
		array(
			'timeout' => 8,
			'headers' => array(
				'Accept' => 'application/json',
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		$error_mensaje = 'No se ha podido conectar con el servicio de estadísticas en este momento.'. $response->get_error_message();
	} else {
		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$error_mensaje = sprintf(
				'El servicio de estadísticas devolvió un código HTTP no esperado (%d).',
				$status_code
			);
		} elseif ( empty( $body ) ) {
			$error_mensaje = 'El servicio de estadísticas no ha devuelto datos.';
		} else {
			$decoded = json_decode( $body, true );

			if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $decoded ) ) {
				$error_mensaje = 'La respuesta recibida del servicio de estadísticas no tiene un formato JSON válido.';
			} else {
				// Soporta tanto array directo de elementos como objeto envoltorio tipo {"data": [...]} o {"zonas": [...]}.
				$items = null;
				if ( isset( $decoded['data'] ) && is_array( $decoded['data'] ) ) {
					$items = $decoded['data'];
				} elseif ( isset( $decoded['zonas'] ) && is_array( $decoded['zonas'] ) ) {
					$items = $decoded['zonas'];
				} elseif ( array_is_list( $decoded ) ) {
					$items = $decoded;
				}

				if ( ! is_array( $items ) || empty( $items ) ) {
					$error_mensaje = 'No hay registros de zonas disponibles en la respuesta del servicio.';
				} else {
					$acumulado_por_zona = array_fill_keys( $zonas_validas, 0 );
					$elementos_validos  = 0;

					foreach ( $items as $item ) {
						if ( ! is_array( $item ) ) {
							continue;
						}

						// Acepta claves habituales: zona / zone / nombre y servicios / total_servicios / servicios_realizados / count.
						$zona_raw = $item['zona'] ?? $item['zone'] ?? $item['nombre'] ?? null;
						$cant_raw = $item['servicios']
							?? $item['servicios_realizados']
							?? $item['total_servicios']
							?? $item['cantidad']
							?? $item['count']
							?? null;

						if ( ! is_string( $zona_raw ) || ! is_numeric( $cant_raw ) ) {
							continue;
						}

						$zona_limpia = ucfirst( strtolower( trim( $zona_raw ) ) );
						if ( ! in_array( $zona_limpia, $zonas_validas, true ) ) {
							continue;
						}

						$cantidad = (int) $cant_raw;
						if ( $cantidad < 0 ) {
							continue;
						}

						$acumulado_por_zona[ $zona_limpia ] += $cantidad;
						$total_general                       += $cantidad;
						$elementos_validos++;
					}

					if ( 0 === $elementos_validos ) {
						$error_mensaje = 'Los datos recibidos no contienen los campos esperados para las zonas (Norte, Sur, Este, Oeste).';
					} else {
						foreach ( $zonas_validas as $zona_nombre ) {
							$cantidad   = $acumulado_por_zona[ $zona_nombre ];
							$porcentaje = $total_general > 0
								? round( ( $cantidad / $total_general ) * 100, 1 )
								: 0.0;

							$filas_zonas[] = array(
								'zona'       => $zona_nombre,
								'servicios'  => $cantidad,
								'porcentaje' => $porcentaje,
							);
						}
					}
				}
			}
		}
	}
}
?>

<section class="ry-cobertura-stats" aria-label="Estadísticas de servicios por zona">
	<div class="ry-cobertura-stats__header">
		<h3 class="ry-cobertura-stats__title">Actividad registrada por zona</h3>
		<?php if ( empty( $error_mensaje ) ) : ?>
			<p class="ry-cobertura-stats__summary">
				Total de servicios contabilizados: <strong><?php echo esc_html( number_format_i18n( $total_general ) ); ?></strong>
			</p>
		<?php endif; ?>
	</div>

	<?php if ( ! empty( $error_mensaje ) ) : ?>
		<div class="ry-cobertura-stats__alert" role="status">
			<p><?php echo esc_html( $error_mensaje ); ?></p>
		</div>
	<?php else : ?>
		<div class="ry-cobertura-stats__table-wrap">
			<table class="ry-cobertura-stats__table">
				<thead>
					<tr>
						<th scope="col">Zona</th>
						<th scope="col">Servicios realizados</th>
						<th scope="col">Porcentaje sobre el total</th>
						<th scope="col" class="ry-cobertura-stats__col-bar">Distribución</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $filas_zonas as $fila ) : ?>
						<?php
						$ancho_barra = max( 0, min( 100, (float) $fila['porcentaje'] ) );
						?>
						<tr>
							<td data-label="Zona" class="ry-cobertura-stats__zona">
								<?php echo esc_html( $fila['zona'] ); ?>
							</td>
							<td data-label="Servicios realizados" class="ry-cobertura-stats__numero">
								<?php echo esc_html( number_format_i18n( $fila['servicios'] ) ); ?>
							</td>
							<td data-label="Porcentaje sobre el total" class="ry-cobertura-stats__porcentaje">
								<?php echo esc_html( number_format_i18n( $fila['porcentaje'], 1 ) . '%' ); ?>
							</td>
							<td data-label="Distribución" class="ry-cobertura-stats__barra-cell">
								<div class="ry-cobertura-stats__track" aria-hidden="true">
									<div class="ry-cobertura-stats__fill" style="width: <?php echo esc_attr( $ancho_barra ); ?>%;"></div>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>