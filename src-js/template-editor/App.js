/**
 * Editor šablony: plátno, panel, historie změn (zpět a znovu), uložení a náhled skutečného PDF.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Modal,
	Notice,
	Panel,
	Spinner,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import {
	useCallback,
	useEffect,
	useMemo,
	useReducer,
	useRef,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import Canvas from './Canvas';
import { loadFonts } from './fonts';
import { ElementInspector, PageInspector } from './Inspector';
import { clone, newElement, pageDimensions, PX_PER_MM } from './model';

const HISTORY = 100;

function reducer( state, action ) {
	switch ( action.type ) {
		case 'change': {
			const past = [ ...state.past, state.definition ].slice( -HISTORY );
			return {
				...state,
				definition: action.definition,
				past,
				future: [],
				dirty: true,
			};
		}
		case 'undo':
			if ( ! state.past.length ) {
				return state;
			}
			return {
				...state,
				definition: state.past[ state.past.length - 1 ],
				past: state.past.slice( 0, -1 ),
				future: [ state.definition, ...state.future ],
				dirty: true,
				selected: null,
			};
		case 'redo':
			if ( ! state.future.length ) {
				return state;
			}
			return {
				...state,
				definition: state.future[ 0 ],
				past: [ ...state.past, state.definition ],
				future: state.future.slice( 1 ),
				dirty: true,
				selected: null,
			};
		case 'select':
			return { ...state, selected: action.index };
		case 'page':
			return { ...state, page: action.page, selected: null };
		case 'saved':
			return { ...state, dirty: false };
		default:
			return state;
	}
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

export default function App( { data } ) {
	const [ state, dispatch ] = useReducer( reducer, {
		definition: data.definition,
		past: [],
		future: [],
		selected: null,
		page: 0,
		dirty: false,
	} );
	const [ id, setId ] = useState( data.id );
	const [ name, setName ] = useState( data.name );
	const [ images, setImages ] = useState( data.images || {} );
	const [ zoom, setZoom ] = useState( 1 );
	const [ showValues, setShowValues ] = useState( true );
	const [ busy, setBusy ] = useState( '' );
	const [ notice, setNotice ] = useState( null );
	const [ pdfUrl, setPdfUrl ] = useState( null );
	const [ , setFontsReady ] = useState( false );
	const stage = useRef( null );

	const { definition, selected, page: pageIndex } = state;
	const size = pageDimensions( definition );
	const page = definition.pages[ pageIndex ] || definition.pages[ 0 ];
	const element = selected === null ? null : page.elements[ selected ];

	useEffect( () => {
		loadFonts( data.fonts ).then( () => setFontsReady( true ) );
	}, [ data.fonts ] );

	// Přizpůsobí zvětšení šířce plochy při změně formátu.
	useEffect( () => {
		const width = stage.current ? stage.current.clientWidth - 64 : 800;
		const height = window.innerHeight - 260;
		setZoom(
			Math.max(
				0.3,
				Math.min(
					2.5,
					width / ( size[ 0 ] * PX_PER_MM ),
					height / ( size[ 1 ] * PX_PER_MM )
				)
			)
		);
	}, [ size[ 0 ], size[ 1 ] ] ); // eslint-disable-line react-hooks/exhaustive-deps

	useEffect( () => {
		const warn = ( event ) => {
			if ( state.dirty ) {
				event.preventDefault();
				event.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ state.dirty ] );

	const change = useCallback(
		( mutate ) => {
			const next = clone( state.definition );
			mutate( next );
			dispatch( { type: 'change', definition: next } );
		},
		[ state.definition ]
	);

	const changeElement = ( index, patch ) =>
		change( ( d ) => {
			d.pages[ pageIndex ].elements[ index ] = {
				...d.pages[ pageIndex ].elements[ index ],
				...patch,
			};
		} );

	const addElement = ( type, extra ) => {
		change( ( d ) => {
			d.pages[ pageIndex ].elements.push( newElement( type, d, extra ) );
		} );
		dispatch( { type: 'select', index: page.elements.length } );
	};

	const removeSelected = () => {
		if ( selected === null ) {
			return;
		}
		change( ( d ) => {
			d.pages[ pageIndex ].elements.splice( selected, 1 );
		} );
		dispatch( { type: 'select', index: null } );
	};

	const duplicateSelected = () => {
		if ( selected === null ) {
			return;
		}
		change( ( d ) => {
			const copy = clone( d.pages[ pageIndex ].elements[ selected ] );
			copy.box.x += 3;
			copy.box.y += 3;
			d.pages[ pageIndex ].elements.push( copy );
		} );
		dispatch( { type: 'select', index: page.elements.length } );
	};

	const layer = ( direction ) => {
		const target = selected + direction;
		if (
			selected === null ||
			target < 0 ||
			target >= page.elements.length
		) {
			return;
		}
		change( ( d ) => {
			const list = d.pages[ pageIndex ].elements;
			[ list[ selected ], list[ target ] ] = [
				list[ target ],
				list[ selected ],
			];
		} );
		dispatch( { type: 'select', index: target } );
	};

	const nudge = ( dx, dy ) => {
		if ( selected === null ) {
			return;
		}
		const box = page.elements[ selected ].box;
		changeElement( selected, {
			box: {
				...box,
				x: Math.round( ( box.x + dx ) * 10 ) / 10,
				y: Math.round( ( box.y + dy ) * 10 ) / 10,
			},
		} );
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
				data: { definition },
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

	const closePreview = () => {
		window.URL.revokeObjectURL( pdfUrl );
		setPdfUrl( null );
	};

	useEffect( () => {
		const onKey = ( event ) => {
			const mod = event.ctrlKey || event.metaKey;
			if ( mod && event.key.toLowerCase() === 's' ) {
				event.preventDefault();
				save();
				return;
			}
			if ( isTyping( event.target ) ) {
				return;
			}
			if ( mod && event.key.toLowerCase() === 'z' ) {
				event.preventDefault();
				dispatch( { type: event.shiftKey ? 'redo' : 'undo' } );
			} else if ( mod && event.key.toLowerCase() === 'y' ) {
				event.preventDefault();
				dispatch( { type: 'redo' } );
			} else if ( mod && event.key.toLowerCase() === 'd' ) {
				event.preventDefault();
				duplicateSelected();
			} else if ( event.key === 'Delete' || event.key === 'Backspace' ) {
				event.preventDefault();
				removeSelected();
			} else if ( event.key === 'Escape' ) {
				dispatch( { type: 'select', index: null } );
			} else if ( event.key.startsWith( 'Arrow' ) && selected !== null ) {
				event.preventDefault();
				const step = event.shiftKey ? 5 : 0.5;
				const map = {
					ArrowLeft: [ -step, 0 ],
					ArrowRight: [ step, 0 ],
					ArrowUp: [ 0, -step ],
					ArrowDown: [ 0, step ],
				};
				nudge( ...map[ event.key ] );
			}
		};
		window.addEventListener( 'keydown', onKey );
		return () => window.removeEventListener( 'keydown', onKey );
	} );

	const pages = useMemo(
		() =>
			definition.pages.map( ( _, i ) =>
				i === 0
					? __( 'Front', 'vvoleman-vouchers' )
					: __( 'Back', 'vvoleman-vouchers' )
			),
		[ definition.pages ]
	);

	return (
		<div className="vv-editor">
			<div className="vv-topbar">
				<Button
					variant="tertiary"
					icon="arrow-left-alt"
					href={ data.listUrl }
				>
					{ __( 'Templates', 'vvoleman-vouchers' ) }
				</Button>
				<TextControl
					className="vv-name"
					label={ __( 'Template name', 'vvoleman-vouchers' ) }
					hideLabelFromVision
					value={ name }
					onChange={ setName }
					__nextHasNoMarginBottom
					__next40pxDefaultSize
				/>
				<div className="vv-spacer" />
				<Button
					icon="undo"
					label={ __( 'Undo', 'vvoleman-vouchers' ) }
					disabled={ ! state.past.length }
					onClick={ () => dispatch( { type: 'undo' } ) }
				/>
				<Button
					icon="redo"
					label={ __( 'Redo', 'vvoleman-vouchers' ) }
					disabled={ ! state.future.length }
					onClick={ () => dispatch( { type: 'redo' } ) }
				/>
				<Button
					variant="secondary"
					onClick={ preview }
					isBusy={ busy === 'preview' }
					disabled={ busy !== '' }
				>
					{ __( 'Preview PDF', 'vvoleman-vouchers' ) }
				</Button>
				<Button
					variant="primary"
					onClick={ save }
					isBusy={ busy === 'save' }
					disabled={ busy !== '' || name.trim() === '' }
				>
					{ state.dirty || ! id
						? __( 'Save', 'vvoleman-vouchers' )
						: __( 'Saved', 'vvoleman-vouchers' ) }
				</Button>
			</div>
			{ notice && (
				<Notice
					status={ notice.status }
					onRemove={ () => setNotice( null ) }
				>
					{ notice.text }
				</Notice>
			) }
			<div className="vv-body">
				<div className="vv-stage" ref={ stage }>
					<div className="vv-toolbar">
						<div className="vv-tabs">
							{ pages.map( ( label, i ) => (
								<Button
									key={ i }
									variant={
										i === pageIndex
											? 'primary'
											: 'secondary'
									}
									size="small"
									onClick={ () =>
										dispatch( { type: 'page', page: i } )
									}
								>
									{ label }
								</Button>
							) ) }
							{ definition.pages.length === 1 ? (
								<Button
									size="small"
									variant="tertiary"
									icon="plus"
									onClick={ () => {
										change( ( d ) =>
											d.pages.push( {
												background_color: '#ffffff',
												background_image: null,
												elements: [],
											} )
										);
										dispatch( { type: 'page', page: 1 } );
									} }
								>
									{ __(
										'Add back side',
										'vvoleman-vouchers'
									) }
								</Button>
							) : (
								<Button
									size="small"
									variant="tertiary"
									isDestructive
									icon="trash"
									onClick={ () => {
										dispatch( { type: 'page', page: 0 } );
										change( ( d ) =>
											d.pages.splice( 1, 1 )
										);
									} }
								>
									{ __(
										'Remove back side',
										'vvoleman-vouchers'
									) }
								</Button>
							) }
						</div>
						<div className="vv-add">
							<Button
								size="small"
								variant="secondary"
								icon="editor-textcolor"
								onClick={ () => addElement( 'text' ) }
							>
								{ __( 'Text', 'vvoleman-vouchers' ) }
							</Button>
							<Button
								size="small"
								variant="secondary"
								icon="format-image"
								onClick={ () => {
									const frame = window.wp.media( {
										title: __(
											'Choose image',
											'vvoleman-vouchers'
										),
										library: {
											type: [ 'image/png', 'image/jpeg' ],
										},
										multiple: false,
									} );
									frame.on( 'select', () => {
										const image = frame
											.state()
											.get( 'selection' )
											.first()
											.toJSON();
										setImages( ( all ) => ( {
											...all,
											[ image.id ]: image.url,
										} ) );
										addElement( 'image', {
											image_id: image.id,
										} );
									} );
									frame.open();
								} }
							>
								{ __( 'Image', 'vvoleman-vouchers' ) }
							</Button>
							<Button
								size="small"
								variant="secondary"
								icon="screenoptions"
								onClick={ () => addElement( 'qr' ) }
							>
								{ __( 'QR code', 'vvoleman-vouchers' ) }
							</Button>
						</div>
						<div className="vv-view">
							<ToggleControl
								label={ __(
									'Sample data',
									'vvoleman-vouchers'
								) }
								checked={ showValues }
								onChange={ setShowValues }
								__nextHasNoMarginBottom
							/>
							<Button
								size="small"
								icon="minus"
								label={ __( 'Zoom out', 'vvoleman-vouchers' ) }
								onClick={ () =>
									setZoom( ( z ) => Math.max( 0.3, z - 0.1 ) )
								}
							/>
							<span className="vv-zoom">
								{ Math.round( zoom * 100 ) } %
							</span>
							<Button
								size="small"
								icon="plus"
								label={ __( 'Zoom in', 'vvoleman-vouchers' ) }
								onClick={ () =>
									setZoom( ( z ) => Math.min( 3, z + 0.1 ) )
								}
							/>
						</div>
					</div>
					<div className="vv-canvas-wrap">
						<Canvas
							page={ page }
							size={ size }
							zoom={ zoom }
							selected={ selected }
							onSelect={ ( index ) =>
								dispatch( { type: 'select', index } )
							}
							onChange={ changeElement }
							values={ data.placeholders }
							fonts={ data.fonts }
							images={ images }
							showValues={ showValues }
						/>
					</div>
					<p className="vv-hint">
						{ __(
							'Drag to move, handles resize. Arrows nudge by 0.5 mm, with Shift by 5 mm. Hold Alt to move without snapping.',
							'vvoleman-vouchers'
						) }
					</p>
				</div>
				<Panel className="vv-sidebar">
					{ element ? (
						<ElementInspector
							element={ element }
							size={ size }
							fonts={ data.fonts }
							values={ data.placeholders }
							onChange={ ( patch ) =>
								changeElement( selected, patch )
							}
							onImage={ ( imageId, url ) =>
								setImages( ( all ) => ( {
									...all,
									[ imageId ]: url,
								} ) )
							}
							onLayer={ layer }
							onDuplicate={ duplicateSelected }
							onDelete={ removeSelected }
						/>
					) : (
						<PageInspector
							definition={ definition }
							page={ page }
							pageIndex={ pageIndex }
							onDefinition={ ( patch ) =>
								change( ( d ) => Object.assign( d, patch ) )
							}
							onPage={ ( patch ) =>
								change( ( d ) =>
									Object.assign( d.pages[ pageIndex ], patch )
								)
							}
							onImage={ ( imageId, url ) =>
								setImages( ( all ) => ( {
									...all,
									[ imageId ]: url,
								} ) )
							}
						/>
					) }
				</Panel>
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
					onRequestClose={ closePreview }
					size="large"
					className="vv-preview"
				>
					<p>
						{ __(
							'Real PDF with sample data, exactly as customers will get it.',
							'vvoleman-vouchers'
						) }
					</p>
					<iframe
						title={ __( 'PDF preview', 'vvoleman-vouchers' ) }
						src={ pdfUrl }
					/>
				</Modal>
			) }
			{ busy === 'preview' && <Spinner /> }
		</div>
	);
}
