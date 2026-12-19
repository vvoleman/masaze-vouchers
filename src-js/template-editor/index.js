/**
 * Vstupní bod editoru šablon poukazů.
 */
import { createRoot } from '@wordpress/element';
import App from './App';
import './style.scss';

const root = document.getElementById( 'vvoleman-vouchers-editor' );
if ( root && window.vvolemanVouchersEditor ) {
	createRoot( root ).render( <App data={ window.vvolemanVouchersEditor } /> );
}
