<?php

declare(strict_types=1);

namespace OWC\MijnOmgeving\Hooks;

use Yard\Brave\Hooks\Plugin;
use Yard\Hook\Filter;

/**
 * Serves the PDF templates in resources/gravity-pdf straight from the theme,
 * so they never have to be uploaded through the Template Manager. A template
 * with the same ID in uploads/PDF_EXTENDED_TEMPLATES still takes precedence.
 */
#[Plugin('gravity-pdf/pdf.php')]
class GravityPdf
{
	private const DEFAULT_TEMPLATE = 'yard-condensed';

	#[Filter('gfpdf_unfiltered_template_list')]
	public function addTemplates(array $templates): array
	{
		$templates[] = glob($this->path('*.php')) ?: [];

		return $templates;
	}

	#[Filter('gfpdf_fallback_template_path_by_id')]
	public function templatePath(mixed $path, string $id): mixed
	{
		$file = $this->path(basename($id) . '.php');

		return is_file($file) ? $file : $path;
	}

	#[Filter('gfpdf_template_config_paths')]
	public function configPaths(array $paths): array
	{
		$paths[] = $this->path('config/');

		return $paths;
	}

	/**
	 * Only replaces Gravity PDF's factory default, so a default chosen in
	 * Forms > Settings > PDF keeps winning.
	 */
	#[Filter('gfpdf_get_option_default_template')]
	public function defaultTemplate(mixed $template): mixed
	{
		return 'zadani' === $template ? self::DEFAULT_TEMPLATE : $template;
	}

	private function path(string $file): string
	{
		return get_template_directory() . '/resources/gravity-pdf/' . $file;
	}
}
