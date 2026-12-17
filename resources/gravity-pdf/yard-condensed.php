<?php

/*
 * Template Name: Yard | Condensed
 * Version: 1.1
 * Description: Condensed two-column layout — field label on the left, value on the right, with full-width section headers. Empty and HTML fields are hidden.
 * Author: Yard
 * Author URI: https://www.yard.nl
 * Group: Yard
 * License: GPLv2
 * Required PDF Version: 6.0
 * Tags: condensed, table, two column
 */

/* Prevent direct access to the template */
if (! class_exists('GFForms')) {
	return;
}

/**
 * All Gravity PDF templates have access to the following variables:
 *
 * @var array  $form      The current Gravity Form array
 * @var array  $entry     The raw entry data
 * @var array  $form_data The processed entry data stored in an array
 * @var array  $settings  The current PDF configuration
 * @var array  $fields    An array of Gravity Form fields which can be accessed with their ID number
 * @var array  $config    The initialised template config class – eg. /config/yard-condensed.php
 * @var object $gfpdf     The main Gravity PDF object containing all our helper classes
 * @var array  $args      Contains an array of all variables passed to the template
 */

/* Condensed defaults (hardcoded — no Template-tab toggles) */
$border_colour = '#999999'; /* light gray borders (grayer than the original black) */
$title_bg = '#333333'; /* dark-gray form-title bar */
$section_bg = '#eeeeee'; /* light-gray section header rows */

/* Field types that never make sense in a condensed value list */
$skip_types = [ 'page', 'captcha', 'html', 'password' ];

/*
 * Local path, not the URL from config('theme.logo.url'): mPDF would have to
 * fetch it over HTTP, which fails behind basic auth / self-signed certs.
 */
$logo_path = '';

/* A PDF with its own header on the first page brings its own logo */
$logo_extensions = '' === trim(($settings['first_header'] ?? '') . ($settings['header'] ?? '')) ? [ 'png', 'svg' ] : [];

foreach ($logo_extensions as $logo_extension) {
	$candidate = get_theme_file_path('/resources/images/logo.' . $logo_extension);

	if (is_readable($candidate)) {
		$logo_path = $candidate;

		break;
	}
}

?>

<style>

	img.gf-condensed-logo {
		margin-bottom: 3mm;
	}

	table.gf-condensed {
		width: 100%;
		border-collapse: collapse;
		font-size: 10pt;
		/*
		 * Force an installed sans font. This install ships only DejaVu Sans
		 * variants in the PDF font dir — no serif — so an empty/serif font
		 * fallback makes mPDF fail looking for DejaVuSerifCondensed.ttf.
		 */
		font-family: dejavusanscondensed, sans-serif;
	}

	table.gf-condensed td {
		border: 1px solid <?php echo esc_html($border_colour); ?>;
		padding: 1.5mm 2mm;
		vertical-align: top;
	}

	table.gf-condensed td.title {
		background-color: <?php echo esc_html($title_bg); ?>;
		color: #ffffff;
		text-align: center;
		font-weight: bold;
		font-size: 11pt;
	}

	table.gf-condensed td.section {
		background-color: <?php echo esc_html($section_bg); ?>;
		text-align: center;
		font-weight: bold;
	}

	table.gf-condensed td.label {
		width: 32%;
		font-weight: bold;
		text-align: right;
	}

	table.gf-condensed td.value {
		text-align: left;
	}

	/* Lists / file uploads that Gravity PDF renders as <ul> inside a value */
	table.gf-condensed td.value ul,
	table.gf-condensed td.value ol {
		margin: 0;
		padding-left: 4mm;
	}

	table.gf-condensed td.value li {
		margin: 0;
		padding: 0;
		list-style-position: outside;
	}

</style>

<?php

/**
 * Determine whether a processed field value should be treated as empty.
 *
 * @param mixed $value The value taken from $form_data['field'].
 *
 * @return bool
 */
$gf_condensed_is_empty = static function ($value): bool {
	if (is_array($value)) {
		$value = implode('', array_map('strval', $value));
	}

	return trim(wp_strip_all_tags((string) $value)) === '';
};

/**
 * Render a processed field value to a string. Gravity PDF pre-escapes and
 * HTML-formats $form_data values (lists become <ul>, files become links, etc.)
 * so it is output as-is. Multi-select values arrive as an array of choice
 * labels and are stacked one per line.
 *
 * @param mixed $value
 *
 * @return string
 */
$gf_condensed_value = static function ($value): string {
	if (is_array($value)) {
		$value = implode('<br>', array_map('strval', $value));
	}

	return (string) $value;
};

/**
 * Pick the displayable value for a field.
 *
 * Choice-based fields (radio, checkbox, select, multiselect) store the raw
 * choice *value* under [id] — which is a meaningless "1"/"0" whenever the
 * choice values differ from their labels — and the choice *label* under
 * [id . '_name']. Prefer the label. Consent fields are not part of that
 * convention: [id] holds an array whose 'label' is the checkbox text and
 * whose 'value' is the tick itself.
 *
 * Note that $fields holds raw GF_Field objects, not Gravity PDF's Field_*
 * helpers, so every value has to come out of $form_data.
 *
 * @param object $field
 * @param array  $form_data
 *
 * @return mixed
 */
$gf_condensed_raw_value = static function ($field, array $form_data) {
	if ('consent' === $field->type) {
		$consent = $form_data['field'][ $field->id ] ?? null;

		if (! is_array($consent)) {
			return $consent;
		}

		return ! empty($consent['value']) ? ($consent['label'] ?? '') : '';
	}

	return $form_data['field'][ $field->id . '_name' ] ?? $form_data['field'][ $field->id ] ?? null;
};

/*
 * Decide whether the OpenID login fields can be trusted.
 *
 * owc-signicat-openid <= 3.2.4 saves "Ingelogd (<IDP>)" for every OpenID field
 * in the form instead of only the provider the applicant actually used, so a
 * form offering both DigiD and eHerkenning claims they used both. Sniff for it
 * rather than pinning a plugin version: within one login slot only a single
 * provider can legitimately be filled in, so keep the field when exactly one
 * is, and drop the whole slot when more are. Once the plugin is fixed the
 * remaining field prints by itself.
 */
$gf_condensed_openid_slots = [];

foreach ($form['fields'] as $field) {
	if (! str_starts_with((string) $field->type, 'owc-signicat-openid-')) {
		continue;
	}

	if (\GFFormsModel::is_field_hidden($form, $field, [], $entry)) {
		continue;
	}

	if ($gf_condensed_is_empty($form_data['field'][ $field->id ] ?? null)) {
		continue;
	}

	$gf_condensed_openid_slots[ ($field->openIdIsSecondLogin ?? false) ? '2' : '1' ][] = $field->id;
}

$gf_condensed_openid_ids = array_merge(
	[],
	...array_values(array_filter($gf_condensed_openid_slots, static fn (array $ids): bool => count($ids) === 1))
);

/* Build the rows first so section headers with nothing under them can be dropped */
$rows = [];

foreach ($form['fields'] as $field) {
	/* Skip fields hidden by conditional logic */
	if (\GFFormsModel::is_field_hidden($form, $field, [], $entry)) {
		continue;
	}

	/* Skip fields flagged with the "exclude" CSS class */
	if (isset($field->cssClass) && strpos($field->cssClass, 'exclude') !== false) {
		continue;
	}

	if ('section' === $field->type) {
		$rows[] = [
			'type' => 'section',
			'id' => $field->id,
			'label' => \GFCommon::get_label($field),
		];

		continue;
	}

	/* Skip field types that don't belong in a condensed value list */
	if (in_array($field->type, $skip_types, true)) {
		continue;
	}

	/* Only the OpenID fields that survived the sniff above (see $gf_condensed_openid_ids) */
	if (str_starts_with((string) $field->type, 'owc-signicat-openid-')
		&& ! in_array($field->id, $gf_condensed_openid_ids, false)) {
		continue;
	}

	$raw_value = $gf_condensed_raw_value($field, $form_data);

	/* Condensed default: hide empty fields */
	if ($gf_condensed_is_empty($raw_value)) {
		continue;
	}

	$rows[] = [
		'type' => 'row',
		'label' => \GFCommon::get_label($field),
		'value' => $gf_condensed_value($raw_value),
	];
}

/* Drop section headers not followed by at least one value row */
$rows = array_values(
	array_filter(
		$rows,
		static function ($row, $index) use ($rows) {
			if ('section' !== $row['type']) {
				return true;
			}

			return 'row' === ($rows[ $index + 1 ]['type'] ?? 'section');
		},
		ARRAY_FILTER_USE_BOTH
	)
);

/* Merge tags are replaced unescaped, so escape here: value rows are echoed raw */
$extra_rows = [];

foreach (preg_split('/\R/', ($settings['yard_condensed_extra_rows'] ?? '')) as $line) {
	if (! str_contains($line, '|')) {
		continue;
	}

	[ $label, $value ] = array_map('trim', explode('|', $line, 2));
	$value = $gfpdf->gform->process_tags($value, $form, $entry);

	if ($gf_condensed_is_empty($value)) {
		continue;
	}

	$extra_rows[] = [
		'type' => 'row',
		'label' => $gfpdf->gform->process_tags($label, $form, $entry),
		'value' => esc_html($value),
	];
}

$extra_rows_section = $settings['yard_condensed_extra_rows_section'] ?? '';
$extra_rows_after = 'after' === ($settings['yard_condensed_extra_rows_position'] ?? 'before');
$extra_rows_index = 0;

foreach ($rows as $index => $row) {
	if ('section' !== $row['type'] || (string) $row['id'] !== $extra_rows_section) {
		continue;
	}

	$extra_rows_index = $index;

	if ($extra_rows_after) {
		do {
			$extra_rows_index++;
		} while (isset($rows[ $extra_rows_index ]) && 'section' !== $rows[ $extra_rows_index ]['type']);
	}

	break;
}

array_splice($rows, $extra_rows_index, 0, $extra_rows);

?>

<?php if ('' !== $logo_path) : ?>
	<img class="gf-condensed-logo" src="<?php echo esc_attr($logo_path); ?>" height="45">
<?php endif; ?>

<table class="gf-condensed">

	<?php /* Form title bar */ ?>
	<tr>
		<td class="title" colspan="2"><?php echo esc_html($form['title']); ?></td>
	</tr>

	<?php foreach ($rows as $row) : ?>
		<?php if ('section' === $row['type']) : ?>
			<tr>
				<td class="section" colspan="2"><?php echo esc_html($row['label']); ?></td>
			</tr>
		<?php else : ?>
			<tr>
				<td class="label"><?php echo esc_html($row['label']); ?></td>
				<td class="value"><?php echo $row['value']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gravity PDF pre-escapes $form_data values?></td>
			</tr>
		<?php endif; ?>
	<?php endforeach; ?>

	<?php
	/* Product fields are grouped by Gravity PDF under 'products' */
	if (! empty($form_data['products'])) :
		?>
		<tr>
			<td class="section" colspan="2"><?php esc_html_e('Products', 'gravity-pdf'); ?></td>
		</tr>
		<?php
		foreach ($form_data['products'] as $product) :
			if (empty($product['name'])) {
				continue;
			}

			$price = isset($product['price_formatted']) ? $product['price_formatted'] : ($product['price'] ?? '');
			$qty = $product['quantity'] ?? '';
			?>
			<tr>
				<td class="label"><?php echo esc_html($product['name']); ?></td>
				<td class="value">
					<?php echo esc_html(trim('' !== $qty ? $qty . ' × ' : '') . $price); ?>
				</td>
			</tr>
			<?php
		endforeach;

		if (! empty($form_data['products_totals']['total'])) :
			?>
			<tr>
				<td class="label"><?php esc_html_e('Total', 'gravity-pdf'); ?></td>
				<td class="value"><?php echo esc_html($form_data['products_totals']['total']); ?></td>
			</tr>
			<?php
		endif;
	endif;
?>

</table>
