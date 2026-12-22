/**
 * Fotka ve formátu strany s ořezem jako v PDF. Když má fotka jiný poměr stran,
 * jde ořez posunout tažením (posun 0 až 1, ukládá se jako focus_x a focus_y strany).
 */
import { useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { clamp, coverBox } from './model';

export default function PhotoCrop( { image, page, focus, onFocus, width } ) {
	const drag = useRef( null );
	const scale = width / page[ 0 ];
	const cover = coverBox( image, page, focus[ 0 ], focus[ 1 ] );
	const spareX = cover.width - page[ 0 ];
	const spareY = cover.height - page[ 1 ];
	const movable = spareX > 0.5 || spareY > 0.5;

	const onPointerDown = ( event ) => {
		if ( ! movable ) {
			return;
		}
		event.currentTarget.setPointerCapture( event.pointerId );
		drag.current = { x: event.clientX, y: event.clientY, focus };
	};
	const onPointerMove = ( event ) => {
		if ( ! drag.current ) {
			return;
		}
		const d = drag.current;
		// Táhne se fotka: posun doprava odkryje levou část (posun ořezu se zmenší).
		const fx =
			spareX > 0
				? d.focus[ 0 ] - ( event.clientX - d.x ) / scale / spareX
				: 0.5;
		const fy =
			spareY > 0
				? d.focus[ 1 ] - ( event.clientY - d.y ) / scale / spareY
				: 0.5;
		onFocus( [ clamp( fx, 0, 1 ), clamp( fy, 0, 1 ) ] );
	};
	const onPointerUp = () => {
		drag.current = null;
	};

	return (
		<div
			className={ 'vv-crop' + ( movable ? ' is-movable' : '' ) }
			style={ { width, height: page[ 1 ] * scale } }
			onPointerDown={ onPointerDown }
			onPointerMove={ onPointerMove }
			onPointerUp={ onPointerUp }
			title={
				movable
					? __( 'Drag to move the crop', 'vvoleman-vouchers' )
					: undefined
			}
		>
			<img
				src={ image.url }
				alt=""
				draggable={ false }
				style={ {
					left: cover.x * scale,
					top: cover.y * scale,
					width: cover.width * scale,
					height: cover.height * scale,
				} }
			/>
		</div>
	);
}
