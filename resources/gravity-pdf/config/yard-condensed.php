<?php

declare(strict_types=1);

namespace GFPDF\Templates\Config;

use GFPDF\Helper\Helper_Abstract_Config_Settings;
use GFPDF\Helper\Helper_Interface_Config;

/**
 * Yard | Condensed configuration file
 *
 * The configuration class name must match the template file name (yard-condensed.php)
 * with hyphens replaced by underscores and each word in sentence case → Yard_Condensed.
 *
 * This template uses hardcoded condensed defaults. Only the header and footer
 * core fields are exposed.
 */

/* Exit if accessed directly */
if (! defined('ABSPATH')) {
	exit;
}

class Yard_Condensed extends Helper_Abstract_Config_Settings implements Helper_Interface_Config
{
	/**
	 * Return the template configuration structure.
	 *
	 * @return array
	 */
	public function configuration()
	{
		return [
			'core' => [
				'header' => true,
				'first_header' => true,
				'footer' => true,
				'first_footer' => true,
			],
			'fields' => [
				'yard_condensed_extra_rows' => [
					'id' => 'yard_condensed_extra_rows',
					'name' => 'Extra rijen',
					'type' => 'textarea',
					'desc' => 'Extra rijen in de PDF. Eén rij per regel, als <code>Label | Waarde</code>. Merge tags zijn toegestaan, bijvoorbeeld <code>Verstuurd op | {date_created:time}</code>. Rijen met een lege waarde worden overgeslagen.',
					'inputClass' => 'merge-tag-support mt-hide_all_fields',
				],
				'yard_condensed_extra_rows_section' => [
					'id' => 'yard_condensed_extra_rows_section',
					'name' => 'Extra rijen: sectie',
					'type' => 'select',
					'desc' => 'De sectie waar de extra rijen bij komen. Komt de sectie niet in de PDF voor (geen ingevulde velden of verborgen), dan komen de rijen direct onder de formuliertitel.',
					'options' => $this->section_options(),
					'std' => '',
				],
				'yard_condensed_extra_rows_position' => [
					'id' => 'yard_condensed_extra_rows_position',
					'name' => 'Extra rijen: positie',
					'type' => 'radio',
					'desc' => 'Plaats de extra rijen boven de gekozen sectie, of onderaan de sectie (na het laatste veld). Geldt niet bij "Bovenaan".',
					'options' => [
						'before' => 'Vóór de sectie',
						'after' => 'Na de sectie',
					],
					'std' => 'before',
				],
			],
		];
	}

	/**
	 * @return array<string, string>
	 */
	private function section_options(): array
	{
		$options = [ '' => 'Bovenaan (direct onder de formuliertitel)' ];

		/* phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only lookup to build dropdown choices */
		$form_id = absint($_REQUEST['id'] ?? 0);

		if (! is_admin() || 0 === $form_id || ! class_exists('GFAPI')) {
			return $options;
		}

		$form = \GFAPI::get_form($form_id);

		if (! is_array($form)) {
			return $options;
		}

		foreach ($form['fields'] as $field) {
			if ('section' === $field->type) {
				$options[ (string) $field->id ] = \GFCommon::get_label($field);
			}
		}

		return $options;
	}
}
