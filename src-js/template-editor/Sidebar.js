/**
 * Pravý panel: seznam oblastí se stavem sazby a nastavení vybrané oblasti.
 */
import { __ } from '@wordpress/i18n';
import { fitMessage, mm, regionStatus } from './labels';
import {
	SWATCHES,
	changeKind,
	fitToPage,
	kindOf,
	kinds,
	layoutText,
} from './model';

const ALIGN = [
	[ 'left', __( 'Left', 'vvoleman-vouchers' ), 'M4 6h16M4 12h10M4 18h14' ],
	[
		'center',
		__( 'Center', 'vvoleman-vouchers' ),
		'M4 6h16M7 12h10M5 18h14',
	],
	[ 'right', __( 'Right', 'vvoleman-vouchers' ), 'M4 6h16M10 12h10M6 18h14' ],
];
const VALIGN = [
	[ 'top', __( 'Top', 'vvoleman-vouchers' ), 'M4 4h16M8 9h8M8 13h8' ],
	[ 'center', __( 'Middle', 'vvoleman-vouchers' ), 'M8 8h8M8 12h8M8 16h8' ],
	[ 'bottom', __( 'Bottom', 'vvoleman-vouchers' ), 'M8 11h8M8 15h8M4 20h16' ],
];

function Icon( { d } ) {
	return (
		<svg
			width="20"
			height="20"
			viewBox="0 0 24 24"
			fill="none"
			stroke="currentColor"
			strokeWidth="2"
			strokeLinecap="round"
			aria-hidden="true"
		>
			<path d={ d } />
		</svg>
	);
}

function Segmented( { label, options, value, onChange } ) {
	return (
		<div className="vv-field">
			<span className="vv-field__label">{ label }</span>
			<div
				className="vv-segmented"
				role="radiogroup"
				aria-label={ label }
			>
				{ options.map( ( [ key, title, d ] ) => (
					<button
						key={ key }
						type="button"
						role="radio"
						aria-checked={ value === key }
						title={ title }
						aria-label={ title }
						onClick={ () => onChange( key ) }
					>
						<Icon d={ d } />
					</button>
				) ) }
			</div>
		</div>
	);
}

function NumberField( {
	id,
	label,
	value,
	onChange,
	step = 0.5,
	min,
	max,
	suffix,
} ) {
	return (
		<label htmlFor={ id } className="vv-field vv-field--small">
			<span className="vv-field__label">{ label }</span>
			<span className="vv-number">
				<input
					id={ id }
					type="number"
					value={
						Number.isFinite( value )
							? Math.round( value * 10 ) / 10
							: ''
					}
					step={ step }
					min={ min }
					max={ max }
					onChange={ ( event ) => {
						const number = parseFloat( event.target.value );
						if ( Number.isFinite( number ) ) {
							onChange( number );
						}
					} }
				/>
				{ suffix && <span aria-hidden="true">{ suffix }</span> }
			</span>
		</label>
	);
}

function Colors( { value, onChange } ) {
	const names = {
		'#1d1d1f': __( 'Black', 'vvoleman-vouchers' ),
		'#C2187A': __( 'Magenta', 'vvoleman-vouchers' ),
		'#3c434a': __( 'Dark grey', 'vvoleman-vouchers' ),
		'#ffffff': __( 'White', 'vvoleman-vouchers' ),
	};
	return (
		<div className="vv-field">
			<span className="vv-field__label">
				{ __( 'Colour', 'vvoleman-vouchers' ) }
			</span>
			<div className="vv-swatches">
				{ SWATCHES.map( ( hex ) => (
					<button
						key={ hex }
						type="button"
						className="vv-swatch"
						style={ { background: hex } }
						aria-pressed={
							value.toLowerCase() === hex.toLowerCase()
						}
						title={ names[ hex ] }
						aria-label={ names[ hex ] }
						onClick={ () => onChange( hex ) }
					/>
				) ) }
				<span className="vv-swatch vv-swatch--custom">
					<input
						type="color"
						value={ value }
						title={ __( 'Custom colour', 'vvoleman-vouchers' ) }
						aria-label={ __(
							'Custom colour',
							'vvoleman-vouchers'
						) }
						onChange={ ( event ) => onChange( event.target.value ) }
					/>
				</span>
				<code>{ value }</code>
			</div>
		</div>
	);
}

export function RegionList( { elements, layouts, selected, onSelect, onAdd } ) {
	return (
		<div className="vv-regions">
			<div className="vv-sidebar__head">
				<h2>{ __( 'Regions', 'vvoleman-vouchers' ) }</h2>
				<button type="button" className="vv-link" onClick={ onAdd }>
					{ __( '+ Add', 'vvoleman-vouchers' ) }
				</button>
			</div>
			{ elements.length === 0 && (
				<p className="vv-muted vv-regions__empty">
					{ __(
						'No regions yet. Drag over the photo to draw one.',
						'vvoleman-vouchers'
					) }
				</p>
			) }
			<ul>
				{ elements.map( ( element, index ) => {
					const status = regionStatus( element, layouts[ index ] );
					return (
						<li key={ index }>
							<button
								type="button"
								className={
									index === selected ? 'is-selected' : ''
								}
								aria-current={ index === selected }
								onClick={ () => onSelect( index ) }
							>
								<span className="vv-chip">{ index + 1 }</span>
								<span className="vv-regions__name">
									{ kindOf( element.kind ).label }
								</span>
								<span
									className={ `vv-status vv-status--${ status.tone }` }
								>
									{ status.text }
								</span>
							</button>
						</li>
					);
				} ) }
			</ul>
		</div>
	);
}

export function Inspector( {
	element,
	index,
	page,
	fonts,
	values,
	onChange,
	onDelete,
} ) {
	const set = ( patch ) => onChange( { ...element, ...patch } );
	const setStyle = ( patch ) =>
		set( { style: { ...element.style, ...patch } } );
	const setBox = ( patch ) =>
		set( {
			box: fitToPage( element, { ...element.box, ...patch }, page ),
		} );
	const layout =
		element.type === 'text' ? layoutText( element, values, fonts ) : null;
	const isQr = element.type === 'qr';
	const s = element.style;

	return (
		<div className="vv-inspector">
			<div className="vv-inspector__head">
				<span className="vv-chip vv-chip--big">{ index + 1 }</span>
				<h2>{ kindOf( element.kind ).label }</h2>
				<button
					type="button"
					className="vv-icon-button"
					onClick={ onDelete }
					title={ __( 'Delete region', 'vvoleman-vouchers' ) }
					aria-label={ __( 'Delete region', 'vvoleman-vouchers' ) }
				>
					<Icon d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
				</button>
			</div>

			{ element.type !== 'image' && (
				<label htmlFor="vv-kind" className="vv-field">
					<span className="vv-field__label">
						{ __( 'What it prints', 'vvoleman-vouchers' ) }
					</span>
					<select
						id="vv-kind"
						value={ element.kind }
						onChange={ ( event ) =>
							onChange(
								changeKind( element, event.target.value )
							)
						}
					>
						{ kinds().map( ( k ) => (
							<option key={ k.kind } value={ k.kind }>
								{ k.option }
							</option>
						) ) }
					</select>
				</label>
			) }

			{ element.type === 'text' && (
				<label htmlFor="vv-text" className="vv-field">
					<span className="vv-field__label">
						{ __( 'Text', 'vvoleman-vouchers' ) }
					</span>
					<textarea
						id="vv-text"
						rows={ 2 }
						value={ element.content }
						maxLength={ 2000 }
						onChange={ ( event ) =>
							set( { content: event.target.value } )
						}
					/>
					<span className="vv-muted vv-small">
						{ __(
							'Values in braces such as {code} are filled in from the voucher.',
							'vvoleman-vouchers'
						) }
					</span>
				</label>
			) }

			<div className="vv-grid vv-grid--4">
				<NumberField
					id="vv-x"
					label={ __( 'X mm', 'vvoleman-vouchers' ) }
					value={ element.box.x }
					onChange={ ( x ) => setBox( { x } ) }
				/>
				<NumberField
					id="vv-y"
					label={ __( 'Y mm', 'vvoleman-vouchers' ) }
					value={ element.box.y }
					onChange={ ( y ) => setBox( { y } ) }
				/>
				<NumberField
					id="vv-width"
					label={ __( 'Width', 'vvoleman-vouchers' ) }
					value={ element.box.width }
					onChange={ ( width ) =>
						setBox( isQr ? { width, height: width } : { width } )
					}
				/>
				<NumberField
					id="vv-height"
					label={ __( 'Height', 'vvoleman-vouchers' ) }
					value={ element.box.height }
					onChange={ ( height ) =>
						setBox( isQr ? { width: height, height } : { height } )
					}
				/>
			</div>

			{ element.type === 'text' && (
				<>
					<div className="vv-grid vv-grid--2">
						<label htmlFor="vv-font" className="vv-field">
							<span className="vv-field__label">
								{ __( 'Font', 'vvoleman-vouchers' ) }
							</span>
							<select
								id="vv-font"
								value={ s.font }
								onChange={ ( event ) => {
									if ( event.target.value === '__upload' ) {
										window.open(
											fonts.listUrl + '#vv-fonts',
											'_blank',
											'noopener'
										);
										return;
									}
									setStyle( { font: event.target.value } );
								} }
							>
								{ ! fonts.slots[ s.font ] && (
									<option value={ s.font }>
										{ __(
											'Missing font',
											'vvoleman-vouchers'
										) }
									</option>
								) }
								{ fonts.fonts.map( ( f ) => (
									<option key={ f.family } value={ f.family }>
										{ f.label }
									</option>
								) ) }
								<option value="__upload">
									{ __(
										'Upload your own…',
										'vvoleman-vouchers'
									) }
								</option>
							</select>
						</label>
						<label htmlFor="vv-weight" className="vv-field">
							<span className="vv-field__label">
								{ __( 'Weight', 'vvoleman-vouchers' ) }
							</span>
							<select
								id="vv-weight"
								value={ s.weight >= fonts.boldFrom ? 700 : 400 }
								onChange={ ( event ) =>
									setStyle( {
										weight: Number( event.target.value ),
									} )
								}
							>
								<option value={ 400 }>
									{ __( 'Regular', 'vvoleman-vouchers' ) }
								</option>
								<option value={ 700 }>
									{ __( 'Bold', 'vvoleman-vouchers' ) }
								</option>
							</select>
						</label>
					</div>

					<fieldset className="vv-field vv-size">
						<legend className="vv-field__label">
							{ __( 'Font size', 'vvoleman-vouchers' ) }
						</legend>
						<div className="vv-size__row">
							<NumberField
								id="vv-size-min"
								label={ __( 'from', 'vvoleman-vouchers' ) }
								value={ s.min_size }
								min={ 4 }
								max={ s.size }
								onChange={ ( v ) =>
									setStyle( {
										min_size: Math.min(
											Math.max( v, 4 ),
											s.size
										),
									} )
								}
							/>
							<NumberField
								id="vv-size-max"
								label={ __( 'to', 'vvoleman-vouchers' ) }
								value={ s.size }
								min={ 4 }
								max={ 200 }
								onChange={ ( v ) =>
									setStyle( {
										size: Math.max( v, 4 ),
										min_size: Math.min(
											s.min_size,
											Math.max( v, 4 )
										),
									} )
								}
							/>
							<span className="vv-muted">
								{ __( 'pt', 'vvoleman-vouchers' ) }
							</span>
						</div>
						<p
							className={
								'vv-fit' +
								( layout.overflow ? ' is-error' : '' )
							}
							role="status"
						>
							{ fitMessage( element, layout ) }
						</p>
					</fieldset>

					<div className="vv-grid vv-grid--2">
						<Segmented
							label={ __( 'Horizontal', 'vvoleman-vouchers' ) }
							options={ ALIGN }
							value={ s.align }
							onChange={ ( align ) => setStyle( { align } ) }
						/>
						<Segmented
							label={ __( 'Vertical', 'vvoleman-vouchers' ) }
							options={ VALIGN }
							value={ s.valign }
							onChange={ ( valign ) => setStyle( { valign } ) }
						/>
					</div>

					<Colors
						value={ s.color }
						onChange={ ( color ) => setStyle( { color } ) }
					/>

					<details className="vv-more">
						<summary>
							{ __( 'More text settings', 'vvoleman-vouchers' ) }
						</summary>
						<div className="vv-grid vv-grid--2">
							<NumberField
								id="vv-letter-spacing"
								label={ __(
									'Letter spacing (pt)',
									'vvoleman-vouchers'
								) }
								value={ s.letter_spacing }
								step={ 0.1 }
								min={ -5 }
								max={ 50 }
								onChange={ ( v ) =>
									setStyle( { letter_spacing: v } )
								}
							/>
							<NumberField
								id="vv-line-height"
								label={ __(
									'Line height',
									'vvoleman-vouchers'
								) }
								value={ s.line_height }
								step={ 0.05 }
								min={ 0.5 }
								max={ 4 }
								onChange={ ( v ) =>
									setStyle( { line_height: v } )
								}
							/>
						</div>
						<label htmlFor="vv-uppercase" className="vv-check">
							<input
								id="vv-uppercase"
								type="checkbox"
								checked={ s.uppercase }
								onChange={ ( event ) =>
									setStyle( {
										uppercase: event.target.checked,
									} )
								}
							/>
							{ __( 'Capital letters', 'vvoleman-vouchers' ) }
						</label>
						<label htmlFor="vv-hide-empty" className="vv-check">
							<input
								id="vv-hide-empty"
								type="checkbox"
								checked={ element.hide_if_empty }
								onChange={ ( event ) =>
									set( {
										hide_if_empty: event.target.checked,
									} )
								}
							/>
							{ __(
								'Leave empty when a value is missing',
								'vvoleman-vouchers'
							) }
						</label>
					</details>
				</>
			) }

			{ isQr && (
				<>
					<Colors
						value={ element.color }
						onChange={ ( color ) => set( { color } ) }
					/>
					<p className="vv-muted vv-small">
						{ __(
							'The QR code leads to the short /rezervace address of the website, set in WooCommerce on the Vouchers tab. It keeps a 1 : 1 ratio and prints at least 18 mm.',
							'vvoleman-vouchers'
						) }
					</p>
				</>
			) }

			{ element.type === 'image' && (
				<p className="vv-muted vv-small">
					{ __(
						'Image from an older template. You can move it, resize it or delete it.',
						'vvoleman-vouchers'
					) }
				</p>
			) }

			<p className="vv-muted vv-small">
				{ __(
					'Arrows move by 1 mm, with Shift by 5 mm. Delete removes the region.',
					'vvoleman-vouchers'
				) }
			</p>
		</div>
	);
}

export function PageInfo( { page, size, photo, onFocus } ) {
	const spare =
		photo && photo.width
			? Math.abs( photo.width / photo.height - size[ 0 ] / size[ 1 ] ) >
			  0.01
			: false;
	return (
		<div className="vv-inspector">
			<p className="vv-muted">
				{ __(
					'Select a region on the photo or in the list. Drag over an empty spot of the photo to draw a new one.',
					'vvoleman-vouchers'
				) }
			</p>
			{ spare && (
				<div className="vv-grid vv-grid--2">
					<label htmlFor="vv-crop-x" className="vv-field">
						<span className="vv-field__label">
							{ __( 'Crop horizontally', 'vvoleman-vouchers' ) }
						</span>
						<input
							id="vv-crop-x"
							type="range"
							min={ 0 }
							max={ 1 }
							step={ 0.01 }
							value={ page.focus_x ?? 0.5 }
							onChange={ ( event ) =>
								onFocus( {
									focus_x: Number( event.target.value ),
								} )
							}
						/>
					</label>
					<label htmlFor="vv-crop-y" className="vv-field">
						<span className="vv-field__label">
							{ __( 'Crop vertically', 'vvoleman-vouchers' ) }
						</span>
						<input
							id="vv-crop-y"
							type="range"
							min={ 0 }
							max={ 1 }
							step={ 0.01 }
							value={ page.focus_y ?? 0.5 }
							onChange={ ( event ) =>
								onFocus( {
									focus_y: Number( event.target.value ),
								} )
							}
						/>
					</label>
				</div>
			) }
			<p className="vv-muted vv-small">
				{ mm( size[ 0 ] ) } × { mm( size[ 1 ] ) } mm
			</p>
		</div>
	);
}
