/**
 * External dependencies
 */
import A11yCookieYes from '@yardinternet/a11y-cookie-yes';
import {
	A11yCards,
	A11yMobileMenu,
	Accordion,
	BraveNavigationManager,
	BraveDialogManager,
	FocusStyle,
	WebShareApi,
} from '@yardinternet/brave-frontend-kit';
import A11yToolbar from '@yardinternet/a11y-toolbar';

/**
 * Internal dependencies
 */
import MijnServices from './components/MijnServices';
import NavigationSpinner from './components/NavigationSpinner';
import Openkaarten from './components/Openkaarten';

import iconVolume from '../../images/icons/volume-2.svg?raw';
import iconTextSize from '../../images/icons/a-large-small.svg?raw';
import iconContrast from '../../images/icons/contrast.svg?raw';
import iconPrinter from '../../images/icons/printer.svg?raw';
import iconBook from '../../images/icons/book-a.svg?raw';

/**
 * Application entrypoint
 */
window.addEventListener( 'DOMContentLoaded', () => {
	A11yCookieYes.getInstance();
	new A11yCards();
	new A11yMobileMenu();
	const hasFontawesome = window.theme?.is_fontawesome_enabled ?? false;
	new A11yToolbar( '.js-a11y-toolbar', {
		showContrastButton:
			window.theme?.a11y_toolbar?.show_contrast_button ?? false,
		showTextSizeButton:
			window.theme?.a11y_toolbar?.show_text_size_button ?? false,
		showReadSpeakerButton: false,
		showPrintButton: window.theme?.a11y_toolbar?.show_print_button ?? false,
		showDeepLButton: window.theme?.is_deepl_enabled ?? false,
		showTolkieTranslateButton: window.theme?.is_tolkie_enabled ?? false,
		showLanguageButton: false,
		iconOptions: {
			/* Unlike the others, this one only accepts a class; it is masked in CSS. */
			toggleIcon: 'a11y-toolbar__toggle-icon',
			readSpeakerIcon: iconVolume,
			/* Same Font Awesome icons as the municipalities' main sites; the SVGs are the fallback without a kit. */
			textSizeIcon: hasFontawesome
				? 'fa-light fa-text-height'
				: iconTextSize,
			contrastIcon: hasFontawesome
				? 'fa-light fa-circle-half-stroke'
				: iconContrast,
			printIcon: hasFontawesome ? 'fa-light fa-print' : iconPrinter,
			openDyslexicIcon: iconBook,
		},
	} ).init();
	new Accordion();
	new BraveDialogManager();
	new BraveNavigationManager();
	new FocusStyle();
	new WebShareApi();

	NavigationSpinner();
	Openkaarten();
	MijnServices();
} );
