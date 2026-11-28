/* Editor side of the Solenne dynamic blocks: sidebar controls + live server-rendered preview. */
(function (wp) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, ToggleControl, RangeControl, Button, Notice } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	const icon = el('svg', { viewBox: '0 0 24 24', width: 24, height: 24 },
		el('path', { d: 'M3 20V9l9-6 9 6v11h-6v-6H9v6z', fill: 'none', stroke: 'currentColor', strokeWidth: 1.6 }));

	// attr, control, label, extra
	const controls = {
		'cinematic-hero': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Headline'], ['text', 'area', 'Intro'], ['image', 'image', 'Background image'], ['ctaText', 'text', 'Button label'], ['ctaUrl', 'text', 'Button link'], ['useVideo', 'toggle', 'Use the aerial film instead of the image']],
		'film-tour': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading']],
		'villa-flythrough': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading'], ['model', 'text', 'GLB model URL (blank = theme model)']],
		'featured-residences': [['heading', 'text', 'Heading'], ['count', 'range', 'Residences to show', { min: 2, max: 12 }]],
		'residence-explorer': [['perPage', 'range', 'Residences per page', { min: 3, max: 24, step: 3 }], ['showMap', 'toggle', 'Show map view']],
		'residence-gallery': [],
		'residence-specs': [],
		'residence-map': [],
		'mortgage-calculator': [['price', 'range', 'Default price (non-residence pages)', { min: 1000000, max: 40000000, step: 250000 }], ['rate', 'range', 'Default rate %', { min: 2, max: 10, step: 0.05 }]],
		'viewing-form': [['heading', 'text', 'Heading'], ['text', 'area', 'Intro']],
		stats: [],
		testimonials: [],
	};

	const contextual = ['residence-gallery', 'residence-specs', 'residence-map'];

	Object.keys(controls).forEach((slug) => {
		const name = 'solenne/' + slug;
		registerBlockType(name, {
			icon,
			edit: (props) => {
				const { attributes, setAttributes, context } = props;
				const blockProps = useBlockProps({ className: 'solenne-editor-preview' });
				const fields = controls[slug].map(([key, type, label, extra = {}]) => {
					const onChange = (v) => setAttributes({ [key]: v });
					switch (type) {
						case 'area': return el(TextareaControl, { key, label, value: attributes[key], onChange });
						case 'toggle': return el(ToggleControl, { key, label, checked: !!attributes[key], onChange });
						case 'range': return el(RangeControl, Object.assign({ key, label, value: attributes[key], onChange }, extra));
						case 'image': return el(MediaUploadCheck, { key },
							el(MediaUpload, {
								allowedTypes: ['image'],
								onSelect: (m) => setAttributes({ [key]: m.url }),
								render: ({ open }) => el('div', { className: 'solenne-editor-media' },
									attributes[key] ? el('img', { src: attributes[key], style: { width: '100%', borderRadius: 6, marginBottom: 8 } }) : null,
									el(Button, { variant: 'secondary', onClick: open }, attributes[key] ? 'Replace image' : 'Choose image'),
									attributes[key] ? el(Button, { variant: 'link', isDestructive: true, onClick: () => setAttributes({ [key]: '' }) }, 'Use default') : null),
							}));
						default: return el(TextControl, { key, label, value: attributes[key], onChange });
					}
				});
				const needsResidence = contextual.includes(slug) && context && context.postType && context.postType !== 'solenne_property';
				return el(Fragment, null,
					fields.length ? el(InspectorControls, null, el(PanelBody, { title: 'Settings', initialOpen: true }, fields)) : null,
					el('div', blockProps,
						needsResidence ? el(Notice, { status: 'info', isDismissible: false }, 'This block shows the current residence. Use it in the “Single Residence” template.') : null,
						el(ServerSideRender, { block: name, attributes, urlQueryArgs: context && context.postId ? { post_id: context.postId } : {} })));
			},
			save: () => null,
		});
	});
})(window.wp);
