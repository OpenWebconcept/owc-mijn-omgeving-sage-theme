<?php

declare(strict_types=1);

namespace OWC\MijnOmgeving\Blocks\BackButton;

use Illuminate\Support\Facades\Blade;
use Yard\Brave\Components\BackButton as BackButtonComponent;

class BackButton
{
	public function render(array $attributes): string
	{
		if ($this->postDoesNotHaveParent()) {
			return '';
		}

		$backButton = new BackButtonComponent();

		if (isset($attributes['align']) && is_string($attributes['align'])) {
			$backButton->align = $this->sanitizeClasses('align' . $attributes['align']);
		}

		if (isset($attributes['className']) && is_string($attributes['className'])) {
			$backButton->className = $this->sanitizeClasses($attributes['className']);
		}

		return Blade::renderComponent($backButton);
	}

	/**
	 * Block attributes are stored in post content and printed inside a class attribute.
	 */
	private function sanitizeClasses(string $classes): string
	{
		$classes = array_map('sanitize_html_class', preg_split('/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY) ?: []);

		return implode(' ', array_filter($classes));
	}

	private function postDoesNotHaveParent(): bool
	{
		global $post;

		if (! is_a($post, 'WP_Post')) {
			return true;
		}

		return 0 === wp_get_post_parent_id($post->ID);
	}
}
