/**
 * Nová šablona, krok 1: fotka poukazu (přetažením, z počítače nebo z knihovny médií),
 * formát a volitelně fotka druhé strany. Pak editor oblastí.
 */
import { useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { choosePhoto, uploadPhoto } from './media';
import { BLURRY_DPI, photoDpi, pixelsFor } from './model';
import PhotoCrop from './PhotoCrop';
import { formatLabel, mm } from './labels';

function PhotoPicker( {
	photo,
	page,
	focus,
	onFocus,
	onPhoto,
	onError,
	compact,
} ) {
	const input = useRef();
	const [ busy, setBusy ] = useState( false );
	const [ over, setOver ] = useState( false );

	const take = async ( load ) => {
		setBusy( true );
		onError( '' );
		try {
			const result = await load();
			if ( result ) {
				onPhoto( result );
			}
		} catch ( error ) {
			onError(
				error.message ||
					__(
						'The photo could not be uploaded.',
						'vvoleman-vouchers'
					)
			);
		}
		setBusy( false );
	};
	const onDrop = ( event ) => {
		event.preventDefault();
		setOver( false );
		const file = event.dataTransfer.files[ 0 ];
		if ( file ) {
			take( () => uploadPhoto( file ) );
		}
	};
	const dpi = photo ? photoDpi( photo, page ) : 0;

	return (
		<div
			className={
				'vv-drop' +
				( over ? ' is-over' : '' ) +
				( compact ? ' is-compact' : '' ) +
				( photo ? ' has-photo' : '' )
			}
			onDragOver={ ( event ) => {
				event.preventDefault();
				setOver( true );
			} }
			onDragLeave={ () => setOver( false ) }
			onDrop={ onDrop }
		>
			{ photo && (
				<>
					<PhotoCrop
						image={ photo }
						page={ page }
						focus={ focus }
						onFocus={ onFocus }
						width={ compact ? 280 : 520 }
					/>
					<p className="vv-muted">
						{ sprintf(
							/* translators: 1: width in px, 2: height in px, 3: resolution in DPI. */
							__(
								'Photo %1$d × %2$d px, %3$d DPI',
								'vvoleman-vouchers'
							),
							photo.width,
							photo.height,
							dpi
						) }
					</p>
					{ dpi < BLURRY_DPI && (
						<p className="vv-warning" role="alert">
							{ sprintf(
								/* translators: 1: width in px, 2: height in px. */
								__(
									'The photo is small and will look blurry in print. Use at least %1$d × %2$d px.',
									'vvoleman-vouchers'
								),
								pixelsFor( page[ 0 ] ),
								pixelsFor( page[ 1 ] )
							) }
						</p>
					) }
				</>
			) }
			{ ! photo && ! compact && (
				<>
					<span className="vv-drop__icon" aria-hidden="true">
						<svg
							width="32"
							height="32"
							viewBox="0 0 24 24"
							fill="none"
							stroke="currentColor"
							strokeWidth="1.8"
							strokeLinecap="round"
							strokeLinejoin="round"
						>
							<rect x="3" y="4" width="18" height="16" rx="2" />
							<circle cx="9" cy="10" r="2" />
							<path d="m21 16-5-5-9 9" />
						</svg>
					</span>
					<h2>
						{ __(
							'Drop the voucher photo here',
							'vvoleman-vouchers'
						) }
					</h2>
					<p className="vv-muted vv-drop__lead">
						{ __(
							'A finished voucher design without the texts that change (name, code, validity). You then click those in as regions.',
							'vvoleman-vouchers'
						) }
					</p>
				</>
			) }
			<div className="vv-drop__actions">
				<button
					type="button"
					className={
						'vv-button' +
						( photo || compact ? ' vv-button--outline' : '' )
					}
					onClick={ () => input.current.click() }
					disabled={ busy }
				>
					{ photo
						? __( 'Choose another photo', 'vvoleman-vouchers' )
						: __( 'Choose from computer', 'vvoleman-vouchers' ) }
				</button>
				<button
					type="button"
					className="vv-link"
					onClick={ () => take( choosePhoto ) }
					disabled={ busy }
				>
					{ __(
						'or choose from the media library',
						'vvoleman-vouchers'
					) }
				</button>
			</div>
			<input
				ref={ input }
				type="file"
				accept="image/jpeg,image/png"
				hidden
				onChange={ ( event ) => {
					const file = event.target.files[ 0 ];
					event.target.value = '';
					if ( file ) {
						take( () => uploadPhoto( file ) );
					}
				} }
			/>
			{ ! photo && ! compact && (
				<p className="vv-muted vv-small">
					{ __(
						'JPG or PNG, ideally 300 DPI. We will warn you if a smaller photo would be blurry in print.',
						'vvoleman-vouchers'
					) }
				</p>
			) }
			{ busy && (
				<p className="vv-muted">
					{ __( 'Uploading…', 'vvoleman-vouchers' ) }
				</p>
			) }
		</div>
	);
}

export default function Start( { data, onStart } ) {
	const [ formatId, setFormatId ] = useState( data.formats[ 0 ].id );
	const [ front, setFront ] = useState( null );
	const [ back, setBack ] = useState( null );
	const [ focus, setFocus ] = useState( [
		[ 0.5, 0.5 ],
		[ 0.5, 0.5 ],
	] );
	const [ error, setError ] = useState( '' );
	const format = data.formats.find( ( f ) => f.id === formatId );
	const page = [ format.width, format.height ];
	const setPageFocus = ( index ) => ( value ) =>
		setFocus( ( all ) =>
			all.map( ( f, i ) => ( i === index ? value : f ) )
		);

	const start = () => {
		const pages = [ front, back ]
			.filter( Boolean )
			.map( ( photo, index ) => ( {
				background_color: '#ffffff',
				background_image: photo.id,
				focus_x: focus[ index ][ 0 ],
				focus_y: focus[ index ][ 1 ],
				elements: [],
			} ) );
		const images = {};
		[ front, back ].filter( Boolean ).forEach( ( photo ) => {
			images[ photo.id ] = photo;
		} );
		onStart(
			{
				schema: 2,
				size: format.size,
				orientation: format.orientation,
				pages,
			},
			images
		);
	};

	return (
		<div className="vv-start">
			<div>
				<div className="vv-muted">
					<a href={ data.listUrl }>
						{ __( 'Templates', 'vvoleman-vouchers' ) }
					</a>
				</div>
				<h1 className="vv-start__title">
					{ __( 'New voucher template', 'vvoleman-vouchers' ) }
				</h1>
			</div>
			{ error && (
				<p className="vv-alert" role="alert">
					{ error }
				</p>
			) }
			<div className="vv-start__body">
				<PhotoPicker
					photo={ front }
					page={ page }
					focus={ focus[ 0 ] }
					onFocus={ setPageFocus( 0 ) }
					onPhoto={ setFront }
					onError={ setError }
				/>
				<div className="vv-start__side">
					<fieldset className="vv-panel">
						<legend>{ __( 'Format', 'vvoleman-vouchers' ) }</legend>
						{ data.formats.map( ( f ) => (
							<label
								htmlFor={ `vv-format-${ f.id }` }
								aria-label={ formatLabel( f ) }
								key={ f.id }
								className={
									'vv-choice' +
									( f.id === formatId ? ' is-checked' : '' )
								}
							>
								<input
									id={ `vv-format-${ f.id }` }
									type="radio"
									name="vv-format"
									checked={ f.id === formatId }
									onChange={ () => setFormatId( f.id ) }
								/>
								<span>
									<strong>{ formatLabel( f ) }</strong>
									<br />
									<span className="vv-muted vv-small">
										{ sprintf(
											/* translators: 1: width in mm, 2: height in mm, 3: width in px, 4: height in px. */
											__(
												'%1$s × %2$s mm, %3$d × %4$d px',
												'vvoleman-vouchers'
											),
											mm( f.width ),
											mm( f.height ),
											pixelsFor( f.width ),
											pixelsFor( f.height )
										) }
									</span>
								</span>
							</label>
						) ) }
						<p className="vv-muted vv-small">
							{ __(
								'If the photo does not have the exact proportions, we show the crop and you can move it.',
								'vvoleman-vouchers'
							) }
						</p>
					</fieldset>
					<div className="vv-panel">
						<h2>{ __( 'Back side', 'vvoleman-vouchers' ) }</h2>
						<p className="vv-muted">
							{ __(
								'Optionally a second photo, for example with the terms. You can draw regions on it too.',
								'vvoleman-vouchers'
							) }
						</p>
						<PhotoPicker
							compact
							photo={ back }
							page={ page }
							focus={ focus[ 1 ] }
							onFocus={ setPageFocus( 1 ) }
							onPhoto={ setBack }
							onError={ setError }
						/>
						{ back && (
							<button
								type="button"
								className="vv-link vv-link--danger"
								onClick={ () => setBack( null ) }
							>
								{ __(
									'Remove the back side',
									'vvoleman-vouchers'
								) }
							</button>
						) }
					</div>
					<button
						type="button"
						className="vv-button vv-button--large"
						disabled={ ! front }
						onClick={ start }
					>
						{ __( 'Continue to regions', 'vvoleman-vouchers' ) }
					</button>
				</div>
			</div>
		</div>
	);
}
