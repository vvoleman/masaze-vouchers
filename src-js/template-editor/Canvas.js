/**
 * Plátno editoru: fotka strany s ořezem jako v PDF a oblasti s vysázeným textem.
 * Tažením po volném místě se kreslí nová oblast, tažením oblasti se posouvá,
 * rohy mění velikost. Text se vykresluje po řádcích na pozice z fit.js, stejně jako v PDF.
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { cssFamily, lineTop } from './fonts';
import {
	MIN_REGION,
	MM_PER_PT,
	clamp,
	coverBox,
	fitToPage,
	kinds,
	layoutText,
	round,
} from './model';

const CORNERS = [ 'nw', 'ne', 'sw', 'se' ];

function QrMark( { color } ) {
	const finder = ( x, y ) => (
		<g key={ `${ x }-${ y }` }>
			<rect x={ x } y={ y } width="7" height="7" fill={ color } />
			<rect x={ x + 1 } y={ y + 1 } width="5" height="5" fill="#fff" />
			<rect x={ x + 2 } y={ y + 2 } width="3" height="3" fill={ color } />
		</g>
	);
	// Jen naznačený QR kód; skutečný vznikne v PDF z adresy rezervací.
	const dots = [];
	for ( let i = 0; i < 60; i++ ) {
		dots.push(
			<rect
				key={ i }
				x={ 8 + ( ( i * 7 ) % 13 ) }
				y={ 8 + ( ( i * 5 ) % 13 ) }
				width="1"
				height="1"
				fill={ color }
			/>
		);
	}
	return (
		<svg
			viewBox="0 0 29 29"
			width="100%"
			height="100%"
			aria-hidden="true"
			shapeRendering="crispEdges"
		>
			<rect width="29" height="29" fill="#fff" />
			{ finder( 1, 1 ) }
			{ finder( 21, 1 ) }
			{ finder( 1, 21 ) }
			{ dots }
		</svg>
	);
}

function Region( {
	element,
	index,
	layout,
	scale,
	selected,
	frames,
	image,
	onPointerDown,
} ) {
	const { box } = element;
	const px = ( v ) => v * scale;
	const ptPx = ( v ) => v * MM_PER_PT * scale;
	let body = null;
	if ( element.type === 'text' && layout && ! layout.hidden ) {
		const s = element.style;
		body = layout.lines.map( ( line, i ) => (
			<div
				key={ i }
				className="vv-line"
				style={ {
					left: ptPx( line.x ),
					top: ptPx( lineTop( line.y, layout.size, s.line_height ) ),
					height: ptPx( layout.size * s.line_height ),
					lineHeight: `${ ptPx( layout.size * s.line_height ) }px`,
					fontFamily: cssFamily( layout.family ),
					fontWeight: layout.bold ? 700 : 400,
					fontStyle: s.italic ? 'italic' : 'normal',
					fontSize: ptPx( layout.size ),
					letterSpacing: ptPx( s.letter_spacing ),
					color: s.color,
				} }
			>
				{ line.text }
			</div>
		) );
	} else if ( element.type === 'qr' ) {
		const side = Math.min( box.width, box.height );
		body = (
			<div style={ { width: px( side ), height: px( side ) } }>
				<QrMark color={ element.color } />
			</div>
		);
	} else if ( element.type === 'image' && image ) {
		body = (
			<img
				src={ image.url }
				alt=""
				draggable={ false }
				className="vv-region__image"
			/>
		);
	}
	return (
		<div
			className={
				'vv-region' +
				( selected ? ' is-selected' : '' ) +
				( frames ? ' has-frame' : '' ) +
				( layout?.overflow ? ' is-overflow' : '' )
			}
			style={ {
				left: px( box.x ),
				top: px( box.y ),
				width: px( box.width ),
				height: px( box.height ),
			} }
			onPointerDown={ ( event ) => onPointerDown( event, index, 'move' ) }
			data-region={ index + 1 }
		>
			<div
				className={
					'vv-region__clip' +
					( element.type === 'text' ? ' is-text' : '' )
				}
			>
				{ body }
			</div>
			{ frames && (
				<span className="vv-region__badge" aria-hidden="true">
					{ index + 1 }
				</span>
			) }
			{ selected &&
				frames &&
				CORNERS.map( ( corner ) => (
					<span
						key={ corner }
						className={ `vv-handle vv-handle--${ corner }` }
						onPointerDown={ ( event ) =>
							onPointerDown( event, index, corner )
						}
					/>
				) ) }
		</div>
	);
}

export default function Canvas( {
	page,
	size,
	scale,
	images,
	values,
	fonts,
	selected,
	frames,
	drawing,
	onSelect,
	onBegin,
	onLive,
	onCreate,
	onDrawEnd,
} ) {
	const ref = useRef();
	const action = useRef( null );
	const [ rubber, setRubber ] = useState( null );
	const [ pending, setPending ] = useState( null );
	const photo = page.background_image
		? images[ page.background_image ]
		: null;
	const cover =
		photo && photo.width
			? coverBox( photo, size, page.focus_x ?? 0.5, page.focus_y ?? 0.5 )
			: null;

	useEffect( () => {
		const onKey = ( event ) => event.key === 'Escape' && setPending( null );
		window.addEventListener( 'keydown', onKey );
		return () => window.removeEventListener( 'keydown', onKey );
	}, [] );

	const toMm = ( event ) => {
		const rect = ref.current.getBoundingClientRect();
		return [
			clamp( ( event.clientX - rect.left ) / scale, 0, size[ 0 ] ),
			clamp( ( event.clientY - rect.top ) / scale, 0, size[ 1 ] ),
		];
	};

	const onPointerDown = ( event, index, mode ) => {
		if ( event.button !== 0 ) {
			return;
		}
		event.stopPropagation();
		event.preventDefault();
		setPending( null );
		ref.current.setPointerCapture( event.pointerId );
		const start = toMm( event );
		if ( index === null || drawing ) {
			action.current = { mode: 'draw', start };
			setRubber( { x: start[ 0 ], y: start[ 1 ], width: 0, height: 0 } );
			return;
		}
		onSelect( index );
		action.current = {
			mode,
			index,
			start,
			box: page.elements[ index ].box,
			begun: false,
		};
	};

	const onPointerMove = ( event ) => {
		const a = action.current;
		if ( ! a ) {
			return;
		}
		const [ x, y ] = toMm( event );
		if ( a.mode === 'draw' ) {
			setRubber( {
				x: round( Math.min( x, a.start[ 0 ] ) ),
				y: round( Math.min( y, a.start[ 1 ] ) ),
				width: round( Math.abs( x - a.start[ 0 ] ) ),
				height: round( Math.abs( y - a.start[ 1 ] ) ),
			} );
			return;
		}
		const dx = x - a.start[ 0 ];
		const dy = y - a.start[ 1 ];
		if ( ! a.begun ) {
			if ( Math.hypot( dx, dy ) * scale < 3 ) {
				return;
			}
			a.begun = true;
			onBegin();
		}
		const b = a.box;
		let next;
		if ( a.mode === 'move' ) {
			next = { ...b, x: round( b.x + dx ), y: round( b.y + dy ) };
		} else {
			const left = a.mode.includes( 'w' );
			const top = a.mode.includes( 'n' );
			const right = b.x + b.width;
			const bottom = b.y + b.height;
			const nx = round(
				left ? Math.min( b.x + dx, right - MIN_REGION ) : b.x
			);
			const ny = round(
				top ? Math.min( b.y + dy, bottom - MIN_REGION ) : b.y
			);
			next = {
				x: nx,
				y: ny,
				width: left ? right - nx : round( b.width + dx ),
				height: top ? bottom - ny : round( b.height + dy ),
			};
			const element = page.elements[ a.index ];
			if ( element.type === 'qr' ) {
				// Čtverec: řídí delší z obou posunů, protější roh zůstává na místě.
				const side = Math.max( next.width, next.height );
				next = {
					x: left ? right - side : b.x,
					y: top ? bottom - side : b.y,
					width: side,
					height: side,
				};
			}
		}
		const element = page.elements[ a.index ];
		onLive( a.index, {
			...element,
			box: fitToPage( element, next, size ),
		} );
	};

	const onPointerUp = () => {
		const a = action.current;
		action.current = null;
		if ( ! a || a.mode !== 'draw' ) {
			return;
		}
		const box = rubber;
		setRubber( null );
		if ( box && box.width >= MIN_REGION && box.height >= MIN_REGION ) {
			setPending( box );
		} else if ( ! drawing ) {
			onSelect( null );
		}
		onDrawEnd();
	};

	const choose = ( kind ) => {
		const box = pending;
		setPending( null );
		onCreate( kind, box );
	};

	return (
		<div
			ref={ ref }
			className={ 'vv-canvas' + ( drawing ? ' is-drawing' : '' ) }
			style={ {
				width: size[ 0 ] * scale,
				height: size[ 1 ] * scale,
				background: page.background_color,
			} }
			onPointerDown={ ( event ) => onPointerDown( event, null, 'draw' ) }
			onPointerMove={ onPointerMove }
			onPointerUp={ onPointerUp }
			role="application"
			aria-label={ __( 'Voucher page', 'vvoleman-vouchers' ) }
		>
			{ cover && (
				<img
					className="vv-canvas__photo"
					src={ photo.url }
					alt=""
					draggable={ false }
					style={ {
						left: cover.x * scale,
						top: cover.y * scale,
						width: cover.width * scale,
						height: cover.height * scale,
					} }
				/>
			) }
			{ page.elements.map( ( element, index ) => (
				<Region
					key={ index }
					element={ element }
					index={ index }
					layout={
						element.type === 'text'
							? layoutText( element, values, fonts )
							: null
					}
					scale={ scale }
					selected={ index === selected }
					frames={ frames }
					image={
						element.type === 'image'
							? images[ element.image_id ]
							: null
					}
					onPointerDown={ onPointerDown }
				/>
			) ) }
			{ rubber && (
				<div
					className="vv-rubber"
					style={ {
						left: rubber.x * scale,
						top: rubber.y * scale,
						width: rubber.width * scale,
						height: rubber.height * scale,
					} }
				/>
			) }
			{ pending && (
				<>
					<div
						className="vv-rubber"
						style={ {
							left: pending.x * scale,
							top: pending.y * scale,
							width: pending.width * scale,
							height: pending.height * scale,
						} }
					/>
					<div
						className={
							'vv-picker' +
							( pending.y > size[ 1 ] / 2 ? ' is-above' : '' )
						}
						style={ {
							left: Math.max(
								0,
								Math.min(
									pending.x * scale,
									size[ 0 ] * scale - 240
								)
							),
							top:
								pending.y > size[ 1 ] / 2
									? pending.y * scale - 6
									: ( pending.y + pending.height ) * scale +
									  6,
						} }
						onPointerDown={ ( event ) => event.stopPropagation() }
					>
						<p className="vv-picker__title">
							{ __(
								'What should this region print?',
								'vvoleman-vouchers'
							) }
						</p>
						{ kinds().map( ( k ) => (
							<button
								key={ k.kind }
								type="button"
								onClick={ () => choose( k.kind ) }
							>
								{ k.option }
							</button>
						) ) }
						<button
							type="button"
							className="vv-link"
							onClick={ () => setPending( null ) }
						>
							{ __( 'Cancel', 'vvoleman-vouchers' ) }
						</button>
					</div>
				</>
			) }
		</div>
	);
}
