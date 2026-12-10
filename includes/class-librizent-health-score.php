<?php
/**
 * Health score calculator.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calculates a transparent Media Health Score.
 */
class Librizent_Health_Score {

	/**
	 * Maximum penalty weights by issue type.
	 *
	 * @var array<string,int>
	 */
	private $weights = array(
		'missing_alt'        => 20,
		'oversized'          => 10,
		'large_file_size'    => 10,
		'missing_dimensions' => 15,
		'poor_filename'      => 10,
		'duplicates'         => 10,
		'possibly_unused'    => 10,
		'inaccessible_files' => 15,
	);

	/**
	 * Calculates the score and penalty breakdown.
	 *
	 * Each issue rate is capped at 100% of its eligible population. This keeps
	 * the score explainable and prevents raw library size from distorting it.
	 *
	 * @param array<string,int> $stats Scan statistics.
	 * @return array<string,mixed>
	 */
	public function calculate( $stats ) {
		$images = max( 1, absint( isset( $stats['images'] ) ? $stats['images'] : 0 ) );
		$total  = max( 1, absint( isset( $stats['total'] ) ? $stats['total'] : 0 ) );

		$denominators = array(
			'missing_alt'        => $images,
			'oversized'          => $images,
			'large_file_size'    => $images,
			'missing_dimensions' => $images,
			'poor_filename'      => $images,
			'duplicates'         => $total,
			'possibly_unused'    => $total,
			'inaccessible_files' => $total,
		);

		$penalties    = array();
		$total_penalty = 0.0;

		foreach ( $this->weights as $key => $weight ) {
			$count       = absint( isset( $stats[ $key ] ) ? $stats[ $key ] : 0 );
			$denominator = max( 1, $denominators[ $key ] );
			$rate        = min( 1, $count / $denominator );
			$penalty     = round( $weight * $rate, 1 );

			$penalties[ $key ] = array(
				'count'       => $count,
				'weight'      => $weight,
				'denominator' => $denominator,
				'penalty'     => $penalty,
			);
			$total_penalty += $penalty;
		}

		return array(
			'score'       => max( 0, min( 100, (int) round( 100 - $total_penalty ) ) ),
			'penalties'   => $penalties,
			'methodology' => __( 'The score starts at 100. Each issue category has a maximum weight, and its deduction is proportional to the share of eligible media affected.', 'librizent-media-library-health' ),
		);
	}
}
