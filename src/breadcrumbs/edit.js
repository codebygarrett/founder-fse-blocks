/**
 * Founder FSE — Breadcrumbs block editor component.
 *
 * Uses @wordpress/server-side-render for a live context-aware preview in the
 * site editor, and InspectorControls for the separator / home-link / home-label
 * settings. All user-visible strings run through @wordpress/i18n.
 */

import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import ServerSideRender from '@wordpress/server-side-render';
import {
	PanelBody,
	TextControl,
	ToggleControl,
	BaseControl,
	Button,
	ButtonGroup,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const SEPARATOR_PRESETS = [ '›', '/', '—', '•', '|' ];

export default function Edit( { attributes, setAttributes } ) {
	const { separator, showHome, homeLabel } = attributes;
	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Breadcrumbs', 'founder-fse' ) }
					initialOpen={ true }
				>
					<ToggleControl
						label={ __( 'Show home link', 'founder-fse' ) }
						checked={ !! showHome }
						onChange={ ( value ) =>
							setAttributes( { showHome: value } )
						}
						help={ __(
							'Prepend a link to the site home.',
							'founder-fse'
						) }
					/>

					{ showHome && (
						<TextControl
							label={ __( 'Home label', 'founder-fse' ) }
							value={ homeLabel || '' }
							onChange={ ( value ) =>
								setAttributes( { homeLabel: value } )
							}
						/>
					) }

					<BaseControl
						label={ __( 'Separator', 'founder-fse' ) }
						help={ __(
							'Pick a preset or type a custom character.',
							'founder-fse'
						) }
						id="founder-fse-breadcrumbs-separator"
					>
						<ButtonGroup style={ { marginBottom: '8px' } }>
							{ SEPARATOR_PRESETS.map( ( sep ) => (
								<Button
									key={ sep }
									variant={
										separator === sep
											? 'primary'
											: 'secondary'
									}
									onClick={ () =>
										setAttributes( { separator: sep } )
									}
									aria-label={ `${ __(
										'Use separator',
										'founder-fse'
									) } ${ sep }` }
								>
									{ sep }
								</Button>
							) ) }
						</ButtonGroup>
						<TextControl
							value={ separator || '' }
							onChange={ ( value ) =>
								setAttributes( { separator: value } )
							}
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
					</BaseControl>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<ServerSideRender
					block="founder-fse/breadcrumbs"
					attributes={ attributes }
				/>
			</div>
		</>
	);
}
