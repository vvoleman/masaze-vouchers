/**
 * Editor šablony poukazu: u nové šablony nejdřív výběr fotky a formátu (Start),
 * pak oblasti na fotce. Změny mají historii (zpět, znovu), uložení vytvoří novou revizi.
 */
import apiFetch from '@wordpress/api-fetch';
import { Modal, Spinner } from '@wordpress/components';
import {
	useCallback,
	useEffect,
	useReducer,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import Canvas from './Canvas';
import { loadFonts } from './fonts';
import { formatLabel, mm } from './labels';
import { choosePhoto, uploadPhoto } from './media';
import {
	BLURRY_DPI,
	clone,
	fitToPage,
	layoutText,
	newRegion,
	pageDimensions,
	photoDpi,
} from './model';
import { Inspector, PageInfo, RegionList } from './Sidebar';
import Start from './Start';

const BASE_WIDTH = 760;
const ZOOMS = [ 0.5, 0.75, 1, 1.25, 1.5, 2 ];
const HISTORY = 100;

function history( state, action ) {
	switch ( action.type ) {
		case 'begin':
			return {
				...state,
				past: [ ...state.past, state.present ].slice( -HISTORY ),
				future: [],
			};
		case 'live':
			return { ...state, present: action.definition, dirty: true };
		case 'set':
			return {
				past: [ ...state.past, state.present ].slice( -HISTORY ),
				present: action.definition,
				future: [],
				dirty: true,
			};
		case 'undo':
			return state.past.length
				? {
						past: state.past.slice( 0, -1 ),
						present: state.past[ state.past.length - 1 ],
						future: [ state.present, ...state.future ],
						dirty: true,
				  }
				: state;
		case 'redo':
			return state.future.length
				? {
						past: [ ...state.past, state.present ],
						present: state.future[ 0 ],
						future: state.future.slice( 1 ),
						dirty: true,
				  }
				: state;
		case 'reset':
			return {
				past: [],
				present: action.definition,
				future: [],
				dirty: !! action.dirty,
			};
		case 'saved':
			return { ...state, dirty: false };
	}
	return state;
}

function base64ToBlob( data ) {
	const binary = window.atob( data );
	const bytes = new Uint8Array( binary.length );
	for ( let i = 0; i < binary.length; i++ ) {
		bytes[ i ] = binary.charCodeAt( i );
	}
	return new window.Blob( [ bytes ], { type: 'application/pdf' } );
}

const isTyping = ( target ) =>
	[ 'INPUT', 'TEXTAREA', 'SELECT' ].includes( target.tagName ) ||
	target.isContentEditable;

function ToolButton( { label, icon, onClick, disabled, pressed, children } ) {
	return (
		<button
			type="button"
			className={
				'vv-tool' +
				( children ? '' : ' vv-tool--icon' ) +
				( pressed ? ' is-pressed' : '' )
			}
			onClick={ onClick }
			disabled={ disabled }
			title={ label }
			aria-label={ children ? undefined : label }
			aria-pressed={ pressed }
		>
			<svg
				width="18"
				height="18"
				viewBox="0 0 24 24"
				fill="none"
				stroke="currentColor"
				strokeWidth="2"
				strokeLinecap="round"
				strokeLinejoin="round"
				aria-hidden="true"
			>
				<path d={ icon } />
			</svg>
			{ children }
		</button>
	);
}

export default function App( { data } ) {
	const [ id, setId ] = useState( data.id );
	const [ name, setName ] = useState( data.name );
	const [ savedName, setSavedName ] = useState( data.name );
	const [ images, setImages ] = useState( data.images || {} );
	const [ state, dispatch ] = useReducer( history, {
		past: [],
		present: data.definition,
		future: [],
		dirty: false,
	} );
	const [ pageIndex, setPageIndex ] = useState( 0 );
	const [ selected, setSelected ] = useState( null );
	const [ sample, setSample ] = useState( 'short' );
	const [ frames, setFrames ] = useState( true );
	const [ zoom, setZoom ] = useState( 1 );
	const [ drawing, setDrawing ] = useState( false );
	const [ busy, setBusy ] = useState( '' );
	const [ notice, setNotice ] = useState( null );
	const [ pdfUrl, setPdfUrl ] = useState( null );
	const [ , setFontsReady ] = useState( false );

	const definition = state.present;
	const dirty = state.dirty || name !== savedName;

	useEffect( () => {
		loadFonts( data ).then( () => setFontsReady( true ) );
	}, [ data ] );

	useEffect( () => {
		const warn = ( event ) => {
			if ( dirty ) {
				event.preventDefault();
				event.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ dirty ] );

	const page = definition?.pages[ pageIndex ];
	const size = definition ? pageDimensions( definition ) : [ 210, 148 ];
	const scale = ( BASE_WIDTH / size[ 0 ] ) * zoom;
	const values = data.samples[ sample ];

	const updatePage = useCallback(
		( type, change ) => {
			const next = clone( definition );
			change( next.pages[ pageIndex ] );
			dispatch( { type, definition: next } );
		},
		[ definition, pageIndex ]
	);

	const setElement = ( index, element, type = 'set' ) =>
		updatePage( type, ( p ) => {
			p.elements[ index ] = element;
		} );

	const removeElement = ( index ) => {
		updatePage( 'set', ( p ) => {
			p.elements.splice( index, 1 );
		} );
		setSelected( null );
	};

	const createRegion = ( kind, box ) => {
		const region = newRegion( kind, box );
		region.box = fitToPage( region, region.box, size );
		updatePage( 'set', ( p ) => {
			p.elements.push( region );
		} );
		setSelected( page.elements.length );
	};

	const save = async () => {
		setBusy( 'save' );
		setNotice( null );
		try {
			const result = await apiFetch( {
				path: id
					? `/vvoleman-vouchers/v1/templates/${ id }`
					: '/vvoleman-vouchers/v1/templates',
				method: id ? 'PUT' : 'POST',
				data: { name, definition },
			} );
			dispatch( { type: 'saved' } );
			setSavedName( name );
			setNotice( {
				status: 'success',
				text: __(
					'Template saved. New vouchers will use this version, issued ones keep theirs.',
					'vvoleman-vouchers'
				),
			} );
			if ( ! id ) {
				setId( result.id );
				window.history.replaceState(
					null,
					'',
					`${ data.editUrl }&id=${ result.id }`
				);
			}
		} catch ( error ) {
			setNotice( {
				status: 'error',
				text:
					error.message ||
					__( 'Saving failed.', 'vvoleman-vouchers' ),
			} );
		}
		setBusy( '' );
	};

	const preview = async () => {
		setBusy( 'preview' );
		setNotice( null );
		try {
			const result = await apiFetch( {
				path: '/vvoleman-vouchers/v1/templates/preview',
				method: 'POST',
				data: { definition, sample },
			} );
			setPdfUrl(
				window.URL.createObjectURL( base64ToBlob( result.pdf ) )
			);
		} catch ( error ) {
			setNotice( {
				status: 'error',
				text:
					error.message ||
					__( 'Preview failed.', 'vvoleman-vouchers' ),
			} );
		}
		setBusy( '' );
	};

	const replacePhoto = async ( file ) => {
		setNotice( null );
		try {
			const photo = file
				? await uploadPhoto( file )
				: await choosePhoto();
			if ( ! photo ) {
				return;
			}
			setImages( ( all ) => ( { ...all, [ photo.id ]: photo } ) );
			updatePage( 'set', ( p ) => {
				p.background_image = photo.id;
				p.focus_x = 0.5;
				p.focus_y = 0.5;
			} );
		} catch ( error ) {
			setNotice( { status: 'error', text: error.message } );
		}
	};

	useEffect( () => {
		if ( ! definition ) {
			return undefined;
		}
		const onKey = ( event ) => {
			const mod = event.ctrlKey || event.metaKey;
			const key = event.key.toLowerCase();
			if ( mod && key === 's' ) {
				event.preventDefault();
				save();
				return;
			}
			if ( isTyping( event.target ) || pdfUrl ) {
				return;
			}
			if ( mod && key === 'z' ) {
				event.preventDefault();
				dispatch( { type: event.shiftKey ? 'redo' : 'undo' } );
				return;
			}
			if ( mod && key === 'y' ) {
				event.preventDefault();
				dispatch( { type: 'redo' } );
				return;
			}
			if ( selected === null || ! page.elements[ selected ] ) {
				return;
			}
			if ( event.key === 'Delete' || event.key === 'Backspace' ) {
				event.preventDefault();
				removeElement( selected );
				return;
			}
			const step = event.shiftKey ? 5 : 1;
			const move = {
				ArrowLeft: [ -step, 0 ],
				ArrowRight: [ step, 0 ],
				ArrowUp: [ 0, -step ],
				ArrowDown: [ 0, step ],
			}[ event.key ];
			if ( move ) {
				event.preventDefault();
				const element = page.elements[ selected ];
				const box = {
					...element.box,
					x: element.box.x + move[ 0 ],
					y: element.box.y + move[ 1 ],
				};
				setElement( selected, {
					...element,
					box: fitToPage( element, box, size ),
				} );
			}
			if ( event.key === 'Escape' ) {
				setSelected( null );
				setDrawing( false );
			}
		};
		window.addEventListener( 'keydown', onKey );
		return () => window.removeEventListener( 'keydown', onKey );
	} );

	if ( ! definition ) {
		return (
			<Start
				data={ data }
				onStart={ ( start, photos ) => {
					setImages( ( all ) => ( { ...all, ...photos } ) );
					dispatch( {
						type: 'reset',
						definition: start,
						dirty: true,
					} );
				} }
			/>
		);
	}

	const photo = page.background_image
		? images[ page.background_image ]
		: null;
	const dpi = photo && photo.width ? photoDpi( photo, size ) : null;
	const layouts = page.elements.map( ( e ) =>
		e.type === 'text' ? layoutText( e, values, data ) : null
	);
	const element = selected !== null ? page.elements[ selected ] : null;

	return (
		<div className="vv-editor">
			<header className="vv-editor__header">
				<a className="vv-back" href={ data.listUrl }>
					<svg
						width="16"
						height="16"
						viewBox="0 0 24 24"
						fill="none"
						stroke="currentColor"
						strokeWidth="2.4"
						strokeLinecap="round"
						strokeLinejoin="round"
						aria-hidden="true"
					>
						<path d="M15 18l-6-6 6-6" />
					</svg>
					{ __( 'Templates', 'vvoleman-vouchers' ) }
				</a>
				<div className="vv-editor__name">
					<label htmlFor="vv-name" className="screen-reader-text">
						{ __( 'Template name', 'vvoleman-vouchers' ) }
					</label>
					<input
						id="vv-name"
						value={ name }
						maxLength={ 190 }
						onChange={ ( event ) => setName( event.target.value ) }
					/>
					{ dirty && (
						<span className="vv-badge-unsaved">
							{ __( 'Unsaved changes', 'vvoleman-vouchers' ) }
						</span>
					) }
				</div>
				<div className="vv-editor__actions">
					<button
						type="button"
						className="vv-button vv-button--outline"
						onClick={ preview }
						disabled={ !! busy }
					>
						{ busy === 'preview' ? <Spinner /> : null }
						{ __( 'PDF preview', 'vvoleman-vouchers' ) }
					</button>
					<button
						type="button"
						className="vv-button"
						onClick={ save }
						disabled={ !! busy || ! name.trim() }
					>
						{ busy === 'save' ? <Spinner /> : null }
						{ __( 'Save template', 'vvoleman-vouchers' ) }
					</button>
				</div>
			</header>
			{ notice && (
				<div
					className={ `vv-notice vv-notice--${ notice.status }` }
					role={ notice.status === 'error' ? 'alert' : 'status' }
				>
					{ notice.text }
					<button
						type="button"
						className="vv-link"
						onClick={ () => setNotice( null ) }
					>
						{ __( 'Close', 'vvoleman-vouchers' ) }
					</button>
				</div>
			) }
			<div className="vv-editor__body">
				<div className="vv-editor__main">
					<div className="vv-toolbar">
						<ToolButton
							label={ __( 'Replace photo', 'vvoleman-vouchers' ) }
							icon="M3 7h4l2-3h6l2 3h4v13H3zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8"
							onClick={ () => replacePhoto( null ) }
						>
							{ __( 'Replace photo', 'vvoleman-vouchers' ) }
						</ToolButton>
						<ToolButton
							label={ __( 'Draw a region', 'vvoleman-vouchers' ) }
							icon="M4 4h6M14 4h6v6M20 14v6h-6M10 20H4v-6M4 10V4"
							onClick={ () => setDrawing( ! drawing ) }
							pressed={ drawing }
						>
							{ __( 'Draw a region', 'vvoleman-vouchers' ) }
						</ToolButton>
						<span className="vv-toolbar__sep" />
						<ToolButton
							label={ __( 'Undo', 'vvoleman-vouchers' ) }
							icon="M9 14 4 9l5-5M4 9h11a5 5 0 0 1 0 10h-3"
							onClick={ () => dispatch( { type: 'undo' } ) }
							disabled={ ! state.past.length }
						/>
						<ToolButton
							label={ __( 'Redo', 'vvoleman-vouchers' ) }
							icon="m15 14 5-5-5-5M20 9H9a5 5 0 0 0 0 10h3"
							onClick={ () => dispatch( { type: 'redo' } ) }
							disabled={ ! state.future.length }
						/>
						<span className="vv-toolbar__sep" />
						<span className="vv-muted">
							{ __( 'Sample data', 'vvoleman-vouchers' ) }
						</span>
						<div
							className="vv-toggle"
							role="radiogroup"
							aria-label={ __(
								'Sample data',
								'vvoleman-vouchers'
							) }
						>
							{ [
								[ 'short', __( 'Short', 'vvoleman-vouchers' ) ],
								[ 'long', __( 'Long', 'vvoleman-vouchers' ) ],
							].map( ( [ key, label ] ) => (
								<button
									key={ key }
									type="button"
									role="radio"
									aria-checked={ sample === key }
									onClick={ () => setSample( key ) }
								>
									{ label }
								</button>
							) ) }
						</div>
						{ definition.pages.length > 1 && (
							<div
								className="vv-toggle"
								role="radiogroup"
								aria-label={ __( 'Page', 'vvoleman-vouchers' ) }
							>
								{ definition.pages.map( ( p, i ) => (
									<button
										key={ i }
										type="button"
										role="radio"
										aria-checked={ pageIndex === i }
										onClick={ () => {
											setPageIndex( i );
											setSelected( null );
										} }
									>
										{ i === 0
											? __( 'Front', 'vvoleman-vouchers' )
											: __(
													'Back',
													'vvoleman-vouchers'
											  ) }
									</button>
								) ) }
							</div>
						) }
						<label
							htmlFor="vv-frames"
							className="vv-toolbar__frames"
						>
							<input
								id="vv-frames"
								type="checkbox"
								checked={ frames }
								onChange={ ( event ) =>
									setFrames( event.target.checked )
								}
							/>
							{ __( 'Show regions', 'vvoleman-vouchers' ) }
						</label>
						<span className="vv-zoom">
							<button
								type="button"
								className="vv-link"
								aria-label={ __(
									'Zoom out',
									'vvoleman-vouchers'
								) }
								disabled={ zoom === ZOOMS[ 0 ] }
								onClick={ () =>
									setZoom(
										ZOOMS[ ZOOMS.indexOf( zoom ) - 1 ]
									)
								}
							>
								−
							</button>
							<span>{ Math.round( zoom * 100 ) } %</span>
							<button
								type="button"
								className="vv-link"
								aria-label={ __(
									'Zoom in',
									'vvoleman-vouchers'
								) }
								disabled={ zoom === ZOOMS[ ZOOMS.length - 1 ] }
								onClick={ () =>
									setZoom(
										ZOOMS[ ZOOMS.indexOf( zoom ) + 1 ]
									)
								}
							>
								+
							</button>
						</span>
					</div>
					<div
						className="vv-stage"
						onDragOver={ ( event ) => event.preventDefault() }
						onDrop={ ( event ) => {
							event.preventDefault();
							const file = event.dataTransfer.files[ 0 ];
							if ( file ) {
								replacePhoto( file );
							}
						} }
					>
						<div className="vv-stage__inner">
							<div className="vv-stage__meta">
								<span>
									{ formatLabel( definition ) },{ ' ' }
									{ mm( size[ 0 ] ) } × { mm( size[ 1 ] ) } mm
								</span>
								{ dpi !== null && (
									<span
										className={
											dpi < BLURRY_DPI
												? 'vv-warning-text'
												: ''
										}
									>
										{ sprintf(
											/* translators: 1: width in px, 2: height in px, 3: resolution in DPI. */
											__(
												'photo %1$d × %2$d px, %3$d DPI',
												'vvoleman-vouchers'
											),
											photo.width,
											photo.height,
											dpi
										) }
										{ dpi < BLURRY_DPI &&
											` ${ __(
												'(blurry in print)',
												'vvoleman-vouchers'
											) }` }
									</span>
								) }
							</div>
							<Canvas
								page={ page }
								size={ size }
								scale={ scale }
								images={ images }
								values={ values }
								fonts={ data }
								selected={ selected }
								frames={ frames }
								drawing={ drawing }
								onSelect={ setSelected }
								onBegin={ () => dispatch( { type: 'begin' } ) }
								onLive={ ( index, next ) =>
									setElement( index, next, 'live' )
								}
								onCreate={ createRegion }
								onDrawEnd={ () => setDrawing( false ) }
							/>
							<p className="vv-muted vv-small">
								{ __(
									'Click a region to edit it. Drag over an empty spot of the photo to draw a new one.',
									'vvoleman-vouchers'
								) }
							</p>
						</div>
					</div>
				</div>
				<aside className="vv-sidebar">
					<RegionList
						elements={ page.elements }
						layouts={ layouts }
						selected={ selected }
						onSelect={ setSelected }
						onAdd={ () => setDrawing( true ) }
					/>
					{ element ? (
						<Inspector
							key={ selected }
							element={ element }
							index={ selected }
							page={ size }
							fonts={ data }
							values={ values }
							onChange={ ( next ) =>
								setElement( selected, next )
							}
							onDelete={ () => removeElement( selected ) }
						/>
					) : (
						<PageInfo
							page={ page }
							size={ size }
							photo={ photo }
							onFocus={ ( patch ) =>
								updatePage( 'set', ( p ) =>
									Object.assign( p, patch )
								)
							}
						/>
					) }
				</aside>
			</div>
			{ pdfUrl && (
				<Modal
					title={ sprintf(
						/* translators: %s: template name. */ __(
							'Preview of %s',
							'vvoleman-vouchers'
						),
						name
					) }
					onRequestClose={ () => {
						window.URL.revokeObjectURL( pdfUrl );
						setPdfUrl( null );
					} }
					size="large"
					className="vv-preview"
				>
					<p>
						{ sample === 'long'
							? __(
									'Real PDF with the long sample data, exactly as customers will get it.',
									'vvoleman-vouchers'
							  )
							: __(
									'Real PDF with the short sample data, exactly as customers will get it.',
									'vvoleman-vouchers'
							  ) }
					</p>
					<iframe
						title={ __( 'PDF preview', 'vvoleman-vouchers' ) }
						src={ pdfUrl }
					/>
				</Modal>
			) }
		</div>
	);
}
