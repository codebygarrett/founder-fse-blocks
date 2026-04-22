/**
 * Founder FSE — Breadcrumbs block registration entry.
 *
 * Bundled by @wordpress/scripts into build/breadcrumbs/index.js alongside an
 * auto-generated index.asset.php containing exact dependency declarations.
 */

import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';
import './style.css';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
