/**
 * Fotka poukazu: nahrání z počítače (REST /wp/v2/media) nebo výběr z knihovny médií.
 * PDF umí jen JPEG a PNG, jiné formáty odmítneme hned tady.
 */
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

export const PHOTO_TYPES = [ 'image/jpeg', 'image/png' ];

const wrongType = () =>
	new Error( __( 'Choose a JPG or PNG photo.', 'vvoleman-vouchers' ) );

/**
 * @param {File} file Soubor z inputu nebo přetažení.
 * @return {Promise<{id: number, url: string, width: number, height: number}>} Nahraná fotka.
 */
export async function uploadPhoto( file ) {
	if ( ! PHOTO_TYPES.includes( file.type ) ) {
		throw wrongType();
	}
	const body = new window.FormData();
	body.append( 'file', file, file.name );
	const media = await apiFetch( {
		path: '/wp/v2/media',
		method: 'POST',
		body,
	} );
	return {
		id: media.id,
		url: media.source_url,
		width: media.media_details?.width ?? 0,
		height: media.media_details?.height ?? 0,
	};
}

/**
 * @return {Promise<{id: number, url: string, width: number, height: number}|null>} Vybraná fotka, null = zavřeno.
 */
export function choosePhoto() {
	return new Promise( ( resolve, reject ) => {
		const frame = window.wp.media( {
			title: __( 'Voucher photo', 'vvoleman-vouchers' ),
			button: { text: __( 'Use this photo', 'vvoleman-vouchers' ) },
			library: { type: PHOTO_TYPES },
			multiple: false,
		} );
		let chosen = false;
		frame.on( 'select', () => {
			chosen = true;
			const a = frame.state().get( 'selection' ).first().toJSON();
			if ( ! PHOTO_TYPES.includes( a.mime ) ) {
				reject( wrongType() );
				return;
			}
			resolve( {
				id: a.id,
				url: a.url,
				width: a.width,
				height: a.height,
			} );
		} );
		frame.on( 'close', () => ! chosen && resolve( null ) );
		frame.open();
	} );
}
