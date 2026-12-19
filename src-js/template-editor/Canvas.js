/**
 * Plátno jedné strany: pozadí, prvky, přetahování, změna velikosti a vodítka přichycení.
 */
import { useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
	cssFamily,
	fillPlaceholders,
	hasEmptyPlaceholder,
	PX_PER_MM,
	round,
	snapBox,
} from './model';

const HANDLES = [ 'nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w' ];

function resize( box, handle, dx, dy ) {
	const next = { ...box };
	if ( handle.includes( 'e' ) ) {
		next.width = Math.max( 2, box.width + dx );
	}
	if ( handle.includes( 's' ) ) {
		next.height = Math.max( 2, box.height + dy );
	}
	if ( handle.includes( 'w' ) ) {
		const width = Math.max( 2, box.width - dx );
		next.x = box.x + box.width - width;
		next.width = width;
	}
	if ( handle.includes( 'n' ) ) {
		const height = Math.max( 2, box.height - dy );
		next.y = box.y + box.height - height;
		next.height = height;
	}
	return {
		...next,
		x: round( next.x ),
		y: round( next.y ),
		width: round( next.width ),
		height: round( next.height ),
	};
}

function ElementView( { element, values, fonts, images, showValues, scale } ) {
	if ( element.type === 'image' ) {
		const url = images[ element.image_id ];
		return url ? (
			<img src={ url } alt="" draggable={ false } />
		) : (
			<div className="vv-missing">
				{ __( 'Image', 'vvoleman-vouchers' ) }
			</div>
		);
	}
	if ( element.type === 'qr' ) {
		return (
			<div
				className="vv-qr"
				style={ { color: element.color } }
				title={ fillPlaceholders( element.content, values ) }
			>
				<span className="dashicons dashicons-screenoptions" />
				<small>{ element.content }</small>
			</div>
		);
	}
	const s = element.style;
	const text = showValues
		? fillPlaceholders( element.content, values )
		: element.content;
	return (
		<div
			className="vv-text"
			style={ {
				fontFamily: cssFamily( s.font, fonts ),
				fontSize: `${ s.size * ( 96 / 72 ) * scale }px`,
				fontWeight: s.weight,
				fontStyle: s.italic ? 'italic' : 'normal',
				color: s.color,
				textAlign: s.align,
				letterSpacing: `${ s.letter_spacing * ( 96 / 72 ) * scale }px`,
				lineHeight: s.line_height,
				textTransform: s.uppercase ? 'uppercase' : 'none',
			} }
		>
			{ text }
		</div>
	);
}

export default function Canvas( {
	page,
	size,
	zoom,
	selected,
	onSelect,
	onChange,
	values,
	fonts,
	images,
	showValues,
} ) {
	const [ width, height ] = size;
	const scale = zoom;
	const px = ( mm ) => mm * PX_PER_MM * scale;
	const drag = useRef( null );
	const [ guides, setGuides ] = useState( [] );
	const [ live, setLive ] = useState( null );

	const start = ( event, index, handle = null ) => {
		if ( event.button !== 0 ) {
			return;
		}
		event.stopPropagation();
		event.preventDefault();
		onSelect( index );
		drag.current = {
			index,
			handle,
			startX: event.clientX,
			startY: event.clientY,
			box: page.elements[ index ].box,
			moved: false,
		};
		event.currentTarget.setPointerCapture( event.pointerId );
	};

	const move = ( event ) => {
		const d = drag.current;
		if ( ! d ) {
			return;
		}
		const dx = ( event.clientX - d.startX ) / ( PX_PER_MM * scale );
		const dy = ( event.clientY - d.startY ) / ( PX_PER_MM * scale );
		if ( ! d.moved && Math.abs( dx ) + Math.abs( dy ) < 0.3 ) {
			return;
		}
		d.moved = true;
		if ( d.handle ) {
			setLive( {
				index: d.index,
				box: resize( d.box, d.handle, dx, dy ),
			} );
			return;
		}
		const others = page.elements
			.filter( ( _, i ) => i !== d.index )
			.map( ( e ) => e.box );
		const moved = { ...d.box, x: d.box.x + dx, y: d.box.y + dy };
		const snapped = event.altKey
			? {
					box: { ...moved, x: round( moved.x ), y: round( moved.y ) },
					guides: [],
			  }
			: snapBox( moved, others, size );
		setGuides( snapped.guides );
		setLive( {
			index: d.index,
			box: {
				...snapped.box,
				x: round( snapped.box.x, 0.1 ),
				y: round( snapped.box.y, 0.1 ),
			},
		} );
	};

	const end = () => {
		const d = drag.current;
		drag.current = null;
		setGuides( [] );
		if ( d && d.moved && live ) {
			onChange( live.index, { box: live.box } );
		}
		setLive( null );
	};

	return (
		<div
			className="vv-page"
			style={ {
				width: px( width ),
				height: px( height ),
				backgroundColor: page.background_color,
			} }
			onPointerDown={ () => onSelect( null ) }
			role="presentation"
		>
			{ page.background_image && images[ page.background_image ] && (
				<img
					className="vv-page-bg"
					src={ images[ page.background_image ] }
					alt=""
					draggable={ false }
				/>
			) }
			{ page.elements.map( ( element, index ) => {
				const box =
					live && live.index === index ? live.box : element.box;
				const hidden =
					showValues &&
					element.type !== 'image' &&
					element.hide_if_empty &&
					hasEmptyPlaceholder( element.content || '', values );
				const isSelected = selected === index;
				return (
					<div
						key={ index }
						className={ `vv-el vv-el-${ element.type }${
							isSelected ? ' is-selected' : ''
						}${ hidden ? ' is-hidden' : '' }` }
						style={ {
							left: px( box.x ),
							top: px( box.y ),
							width: px( box.width ),
							height: px( box.height ),
						} }
						onPointerDown={ ( e ) => start( e, index ) }
						onPointerMove={ move }
						onPointerUp={ end }
						onPointerCancel={ end }
						role="button"
						tabIndex={ -1 }
						aria-label={ element.type }
					>
						<ElementView
							element={ element }
							values={ values }
							fonts={ fonts }
							images={ images }
							showValues={ showValues }
							scale={ scale }
						/>
						{ isSelected &&
							HANDLES.map( ( handle ) => (
								<span
									key={ handle }
									className={ `vv-handle vv-handle-${ handle }` }
									onPointerDown={ ( e ) =>
										start( e, index, handle )
									}
									onPointerMove={ move }
									onPointerUp={ end }
									role="presentation"
								/>
							) ) }
						{ isSelected && live && live.index === index && (
							<span className="vv-size">
								{ box.x.toFixed( 1 ) } × { box.y.toFixed( 1 ) }{ ' ' }
								mm, { box.width.toFixed( 1 ) } ×{ ' ' }
								{ box.height.toFixed( 1 ) } mm
							</span>
						) }
					</div>
				);
			} ) }
			{ guides.map( ( g, i ) => (
				<span
					key={ i }
					className={ `vv-guide vv-guide-${ g.axis }` }
					style={
						g.axis === 'x'
							? { left: px( g.at ) }
							: { top: px( g.at ) }
					}
				/>
			) ) }
		</div>
	);
}
