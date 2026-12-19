/**
 * Postranní panel: nastavení stránky, nebo vybraného prvku (pozice, text, písmo, barvy).
 */
import {
	BaseControl,
	Button,
	ColorPalette,
	PanelBody,
	RangeControl,
	SelectControl,
	TextareaControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { fontOptions, weightOptions } from './fonts';
import { PAGE_SIZES } from './model';

const COLORS = [
	{ name: 'Black', color: '#000000' },
	{ name: 'Dark', color: '#222222' },
	{ name: 'Grey', color: '#666666' },
	{ name: 'White', color: '#ffffff' },
	{ name: 'Magenta', color: '#c2187a' },
	{ name: 'Pink', color: '#de2588' },
	{ name: 'Light pink', color: '#fdf3f8' },
];

const PLACEHOLDER_LABELS = () => ( {
	code: __( 'Code', 'vvoleman-vouchers' ),
	service: __( 'Service', 'vvoleman-vouchers' ),
	variant: __( 'Variant', 'vvoleman-vouchers' ),
	recipient: __( 'Recipient', 'vvoleman-vouchers' ),
	entries: __( 'Entries', 'vvoleman-vouchers' ),
	valid_until: __( 'Valid until', 'vvoleman-vouchers' ),
	issued_on: __( 'Issued on', 'vvoleman-vouchers' ),
	price: __( 'Price', 'vvoleman-vouchers' ),
	order_number: __( 'Order number', 'vvoleman-vouchers' ),
	shop_name: __( 'Shop name', 'vvoleman-vouchers' ),
	shop_phone: __( 'Shop phone', 'vvoleman-vouchers' ),
	shop_email: __( 'Shop email', 'vvoleman-vouchers' ),
	shop_address: __( 'Shop address', 'vvoleman-vouchers' ),
	shop_web: __( 'Shop web', 'vvoleman-vouchers' ),
	booking_url: __( 'Booking link', 'vvoleman-vouchers' ),
} );

function Color( { label, value, onChange } ) {
	return (
		<BaseControl
			id={ `vv-color-${ label }` }
			label={ label }
			__nextHasNoMarginBottom
		>
			<ColorPalette
				colors={ COLORS }
				value={ value }
				onChange={ ( color ) =>
					color && onChange( color.toLowerCase().slice( 0, 7 ) )
				}
				clearable={ false }
				disableAlpha
			/>
		</BaseControl>
	);
}

function NumberField( {
	label,
	value,
	onChange,
	min,
	max,
	step = 0.5,
	suffix,
} ) {
	return (
		<TextControl
			type="number"
			label={ suffix ? `${ label } (${ suffix })` : label }
			value={ value }
			min={ min }
			max={ max }
			step={ step }
			onChange={ ( v ) => {
				const n = parseFloat( v );
				if ( ! Number.isNaN( n ) ) {
					onChange( Math.min( max, Math.max( min, n ) ) );
				}
			} }
			__nextHasNoMarginBottom
			__next40pxDefaultSize
		/>
	);
}

function Choice( { label, value, options, onChange } ) {
	return (
		<BaseControl
			id={ `vv-choice-${ label }` }
			label={ label }
			__nextHasNoMarginBottom
		>
			<div className="vv-segmented" role="group" aria-label={ label }>
				{ options.map( ( option ) => (
					<Button
						key={ option.value }
						size="small"
						variant={
							option.value === value ? 'primary' : 'secondary'
						}
						isPressed={ option.value === value }
						onClick={ () => onChange( option.value ) }
					>
						{ option.label }
					</Button>
				) ) }
			</div>
		</BaseControl>
	);
}

function chooseImage( onSelect ) {
	const frame = window.wp.media( {
		title: __( 'Choose image', 'vvoleman-vouchers' ),
		library: { type: [ 'image/png', 'image/jpeg' ] },
		multiple: false,
	} );
	frame.on( 'select', () => {
		const image = frame.state().get( 'selection' ).first().toJSON();
		onSelect( image.id, image.url );
	} );
	frame.open();
}

export function PageInspector( {
	definition,
	page,
	pageIndex,
	onDefinition,
	onPage,
	onImage,
} ) {
	return (
		<>
			<PanelBody title={ __( 'Format', 'vvoleman-vouchers' ) }>
				<SelectControl
					label={ __( 'Page size', 'vvoleman-vouchers' ) }
					value={ definition.size }
					options={ Object.keys( PAGE_SIZES ).map( ( key ) => ( {
						label: `${ key } (${ PAGE_SIZES[ key ][ 0 ] } × ${ PAGE_SIZES[ key ][ 1 ] } mm)`,
						value: key,
					} ) ) }
					onChange={ ( size ) => onDefinition( { size } ) }
					__nextHasNoMarginBottom
				/>
				<Choice
					label={ __( 'Orientation', 'vvoleman-vouchers' ) }
					value={ definition.orientation }
					options={ [
						{
							value: 'portrait',
							label: __( 'Portrait', 'vvoleman-vouchers' ),
						},
						{
							value: 'landscape',
							label: __( 'Landscape', 'vvoleman-vouchers' ),
						},
					] }
					onChange={ ( orientation ) =>
						onDefinition( { orientation } )
					}
				/>
			</PanelBody>
			<PanelBody
				title={
					pageIndex === 0
						? __( 'Front side', 'vvoleman-vouchers' )
						: __( 'Back side', 'vvoleman-vouchers' )
				}
			>
				<Color
					label={ __( 'Background color', 'vvoleman-vouchers' ) }
					value={ page.background_color }
					onChange={ ( color ) =>
						onPage( { background_color: color } )
					}
				/>
				<BaseControl
					id="vv-background-image"
					label={ __( 'Background image', 'vvoleman-vouchers' ) }
					help={ __(
						'PNG or JPEG covering the whole page, e.g. exported from your design.',
						'vvoleman-vouchers'
					) }
					__nextHasNoMarginBottom
				>
					<div className="vv-row">
						<Button
							variant="secondary"
							onClick={ () =>
								chooseImage( ( id, url ) => {
									onImage( id, url );
									onPage( { background_image: id } );
								} )
							}
						>
							{ page.background_image
								? __( 'Replace', 'vvoleman-vouchers' )
								: __( 'Choose', 'vvoleman-vouchers' ) }
						</Button>
						{ page.background_image && (
							<Button
								variant="tertiary"
								isDestructive
								onClick={ () =>
									onPage( { background_image: null } )
								}
							>
								{ __( 'Remove', 'vvoleman-vouchers' ) }
							</Button>
						) }
					</div>
				</BaseControl>
			</PanelBody>
		</>
	);
}

export function ElementInspector( {
	element,
	size,
	fonts,
	values,
	onChange,
	onImage,
	onLayer,
	onDuplicate,
	onDelete,
} ) {
	const box = element.box;
	const labels = PLACEHOLDER_LABELS();
	const setBox = ( patch ) => onChange( { box: { ...box, ...patch } } );
	const setStyle = ( patch ) =>
		onChange( { style: { ...element.style, ...patch } } );
	const insert = ( name ) =>
		onChange( { content: `${ element.content || '' }{${ name }}` } );

	return (
		<>
			{ element.type === 'text' && (
				<PanelBody title={ __( 'Text', 'vvoleman-vouchers' ) }>
					<TextareaControl
						label={ __( 'Content', 'vvoleman-vouchers' ) }
						help={ __(
							'Placeholders in braces are replaced with voucher data.',
							'vvoleman-vouchers'
						) }
						value={ element.content }
						onChange={ ( content ) => onChange( { content } ) }
						rows={ 3 }
						__nextHasNoMarginBottom
					/>
					<div className="vv-chips">
						{ Object.keys( labels ).map( ( name ) => (
							<Button
								key={ name }
								size="small"
								variant="secondary"
								onClick={ () => insert( name ) }
								label={ values[ name ] || '' }
								showTooltip
							>
								{ labels[ name ] }
							</Button>
						) ) }
					</div>
					<ToggleControl
						label={ __(
							'Hide when a placeholder is empty',
							'vvoleman-vouchers'
						) }
						help={ __(
							'For example "for {recipient}" when the customer left the name empty.',
							'vvoleman-vouchers'
						) }
						checked={ element.hide_if_empty }
						onChange={ ( hide ) =>
							onChange( { hide_if_empty: hide } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			) }
			{ element.type === 'text' && (
				<PanelBody title={ __( 'Typography', 'vvoleman-vouchers' ) }>
					<SelectControl
						label={ __( 'Font', 'vvoleman-vouchers' ) }
						value={ element.style.font }
						options={ fontOptions( fonts ) }
						onChange={ ( font ) => {
							const weights = weightOptions( fonts, font ).map(
								( w ) => parseInt( w.value, 10 )
							);
							setStyle( {
								font,
								weight: weights.includes( element.style.weight )
									? element.style.weight
									: weights[ 0 ],
							} );
						} }
						__nextHasNoMarginBottom
					/>
					<div className="vv-grid">
						<NumberField
							label={ __( 'Size', 'vvoleman-vouchers' ) }
							value={ element.style.size }
							min={ 4 }
							max={ 200 }
							suffix="pt"
							onChange={ ( v ) => setStyle( { size: v } ) }
						/>
						<SelectControl
							label={ __( 'Weight', 'vvoleman-vouchers' ) }
							value={ String( element.style.weight ) }
							options={ weightOptions(
								fonts,
								element.style.font
							) }
							onChange={ ( v ) =>
								setStyle( { weight: parseInt( v, 10 ) } )
							}
							__nextHasNoMarginBottom
						/>
						<NumberField
							label={ __(
								'Letter spacing',
								'vvoleman-vouchers'
							) }
							value={ element.style.letter_spacing }
							min={ -5 }
							max={ 50 }
							step={ 0.1 }
							suffix="pt"
							onChange={ ( v ) =>
								setStyle( { letter_spacing: v } )
							}
						/>
						<NumberField
							label={ __( 'Line height', 'vvoleman-vouchers' ) }
							value={ element.style.line_height }
							min={ 0.5 }
							max={ 4 }
							step={ 0.05 }
							onChange={ ( v ) => setStyle( { line_height: v } ) }
						/>
					</div>
					<Choice
						label={ __( 'Alignment', 'vvoleman-vouchers' ) }
						value={ element.style.align }
						options={ [
							{
								value: 'left',
								label: __( 'Left', 'vvoleman-vouchers' ),
							},
							{
								value: 'center',
								label: __( 'Center', 'vvoleman-vouchers' ),
							},
							{
								value: 'right',
								label: __( 'Right', 'vvoleman-vouchers' ),
							},
						] }
						onChange={ ( align ) => setStyle( { align } ) }
					/>
					<ToggleControl
						label={ __( 'Uppercase', 'vvoleman-vouchers' ) }
						checked={ element.style.uppercase }
						onChange={ ( uppercase ) => setStyle( { uppercase } ) }
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Italic', 'vvoleman-vouchers' ) }
						checked={ element.style.italic }
						onChange={ ( italic ) => setStyle( { italic } ) }
						__nextHasNoMarginBottom
					/>
					<Color
						label={ __( 'Color', 'vvoleman-vouchers' ) }
						value={ element.style.color }
						onChange={ ( color ) => setStyle( { color } ) }
					/>
				</PanelBody>
			) }
			{ element.type === 'qr' && (
				<PanelBody title={ __( 'QR code', 'vvoleman-vouchers' ) }>
					<SelectControl
						label={ __( 'QR code leads to', 'vvoleman-vouchers' ) }
						value={
							[
								'{booking_url}',
								'{code}',
								'{shop_web}',
							].includes( element.content )
								? element.content
								: 'custom'
						}
						options={ [
							{
								label: labels.booking_url,
								value: '{booking_url}',
							},
							{ label: labels.code, value: '{code}' },
							{ label: labels.shop_web, value: '{shop_web}' },
							{
								label: __( 'Custom text', 'vvoleman-vouchers' ),
								value: 'custom',
							},
						] }
						onChange={ ( v ) =>
							onChange( {
								content: v === 'custom' ? 'https://' : v,
							} )
						}
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __( 'Content', 'vvoleman-vouchers' ) }
						value={ element.content }
						onChange={ ( content ) => onChange( { content } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<Color
						label={ __( 'Color', 'vvoleman-vouchers' ) }
						value={ element.color }
						onChange={ ( color ) => onChange( { color } ) }
					/>
				</PanelBody>
			) }
			{ element.type === 'image' && (
				<PanelBody title={ __( 'Image', 'vvoleman-vouchers' ) }>
					<Button
						variant="secondary"
						onClick={ () =>
							chooseImage( ( id, url ) => {
								onImage( id, url );
								onChange( { image_id: id } );
							} )
						}
					>
						{ __( 'Replace image', 'vvoleman-vouchers' ) }
					</Button>
				</PanelBody>
			) }
			<PanelBody title={ __( 'Position and size', 'vvoleman-vouchers' ) }>
				<div className="vv-grid">
					<NumberField
						label="X"
						value={ box.x }
						min={ -size[ 0 ] }
						max={ size[ 0 ] * 2 }
						suffix="mm"
						onChange={ ( x ) => setBox( { x } ) }
					/>
					<NumberField
						label="Y"
						value={ box.y }
						min={ -size[ 1 ] }
						max={ size[ 1 ] * 2 }
						suffix="mm"
						onChange={ ( y ) => setBox( { y } ) }
					/>
					<NumberField
						label={ __( 'Width', 'vvoleman-vouchers' ) }
						value={ box.width }
						min={ 1 }
						max={ 1000 }
						suffix="mm"
						onChange={ ( width ) => setBox( { width } ) }
					/>
					<NumberField
						label={ __( 'Height', 'vvoleman-vouchers' ) }
						value={ box.height }
						min={ 1 }
						max={ 1000 }
						suffix="mm"
						onChange={ ( height ) => setBox( { height } ) }
					/>
				</div>
				<div className="vv-row">
					<Button
						size="small"
						variant="secondary"
						onClick={ () =>
							setBox( { x: ( size[ 0 ] - box.width ) / 2 } )
						}
					>
						{ __( 'Center horizontally', 'vvoleman-vouchers' ) }
					</Button>
					<Button
						size="small"
						variant="secondary"
						onClick={ () =>
							setBox( { y: ( size[ 1 ] - box.height ) / 2 } )
						}
					>
						{ __( 'Center vertically', 'vvoleman-vouchers' ) }
					</Button>
				</div>
				<RangeControl
					label={ __( 'Quick width', 'vvoleman-vouchers' ) }
					value={ box.width }
					min={ 1 }
					max={ size[ 0 ] }
					step={ 0.5 }
					onChange={ ( width ) => setBox( { width } ) }
					__nextHasNoMarginBottom
					__next40pxDefaultSize
				/>
			</PanelBody>
			<PanelBody title={ __( 'Element', 'vvoleman-vouchers' ) }>
				<div className="vv-row">
					<Button
						size="small"
						variant="secondary"
						icon="arrow-up-alt2"
						onClick={ () => onLayer( 1 ) }
					>
						{ __( 'Forward', 'vvoleman-vouchers' ) }
					</Button>
					<Button
						size="small"
						variant="secondary"
						icon="arrow-down-alt2"
						onClick={ () => onLayer( -1 ) }
					>
						{ __( 'Backward', 'vvoleman-vouchers' ) }
					</Button>
					<Button
						size="small"
						variant="secondary"
						icon="admin-page"
						onClick={ onDuplicate }
					>
						{ __( 'Duplicate', 'vvoleman-vouchers' ) }
					</Button>
					<Button
						size="small"
						variant="secondary"
						icon="trash"
						isDestructive
						onClick={ onDelete }
					>
						{ __( 'Delete', 'vvoleman-vouchers' ) }
					</Button>
				</div>
			</PanelBody>
		</>
	);
}
