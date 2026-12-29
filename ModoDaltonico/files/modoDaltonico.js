/**
 * Modo Daltónico - Lógica del cliente.
 *
 * - Lee window.ModoDaltonicoConfig (o el <meta name="modo-daltonico-config">
 *   generado por el servidor, sin JavaScript inline, conforme a la CSP).
 * - Persiste el estado en localStorage (md_active, md_type) y lo sincroniza
 *   entre pestañas mediante el evento "storage".
 * - Fallback seguro: ante cualquier error se retiran las clases del modo y
 *   la página queda con sus colores originales.
 */
(function modoDaltonico(window, document) {
	'use strict';

	const STORAGE_ACTIVE = 'md_active';
	const STORAGE_TYPE = 'md_type';
	const TYPES = ['protanopia', 'deuteranopia', 'tritanopia'];
	const SVG_NS = 'http://www.w3.org/2000/svg';
	const ROOT = document.documentElement;

	/* Matrices de daltonización (feColorMatrix, espacio sRGB). */
	const MATRICES = {
		protanopia: '1 0 0 0 0 '
			+ '0.4789 0.4769 0.0442 0 0 '
			+ '0.5973 -0.6887 1.0914 0 0 '
			+ '0 0 0 1 0',
		deuteranopia: '1 0 0 0 0 '
			+ '0.1628 0.7250 0.1122 0 0 '
			+ '0.4547 -0.6454 1.1907 0 0 '
			+ '0 0 0 1 0',
		tritanopia: '0.7412 -0.4072 0.6660 0 0 '
			+ '0.0751 0.5852 0.3397 0 0 '
			+ '0 0 1 0 0 '
			+ '0 0 0 1 0',
	};

	const memoryStore = {};
	const state = { active: false, type: TYPES[0] };
	const ui = {};
	let config = null;

	/* ---------- Almacenamiento con fallback en memoria ---------- */

	function storageGet(key) {
		try {
			return window.localStorage.getItem(key);
		} catch (e) {
			return Object.prototype.hasOwnProperty.call(memoryStore, key) ? memoryStore[key] : null;
		}
	}

	function storageSet(key, value) {
		memoryStore[key] = value;
		try {
			window.localStorage.setItem(key, value);
		} catch (e) {
			/* localStorage no disponible: se mantiene en memoria. */
		}
	}

	/* ---------- Configuración ---------- */

	function readConfig() {
		let cfg = window.ModoDaltonicoConfig;
		if (!cfg || typeof cfg !== 'object') {
			const meta = document.querySelector('meta[name="modo-daltonico-config"]');
			cfg = meta ? JSON.parse(meta.getAttribute('content')) : {};
		}
		cfg.strings = cfg.strings || {};
		window.ModoDaltonicoConfig = cfg;
		return cfg;
	}

	function str(key, fallback) {
		return config.strings[key] || fallback;
	}

	function validType(type) {
		return TYPES.indexOf(type) !== -1;
	}

	function cssLoaded() {
		const value = window.getComputedStyle(ROOT).getPropertyValue('--md-loaded');
		return String(value).trim() === '1';
	}

	/* ---------- Estado ---------- */

	function loadState() {
		let storedActive = storageGet(STORAGE_ACTIVE);
		if (storedActive !== '1' && storedActive !== '0') {
			storedActive = config.initialActive ? '1' : '0';
			storageSet(STORAGE_ACTIVE, storedActive);
		}
		state.active = storedActive === '1';

		const storedType = storageGet(STORAGE_TYPE);
		if (validType(storedType)) {
			state.type = storedType;
		} else {
			state.type = validType(config.contrastType) ? config.contrastType : TYPES[0];
		}
	}

	function applyState() {
		TYPES.forEach((type) => {
			ROOT.classList.toggle(`md-${type}`, state.active && state.type === type);
		});
		ROOT.classList.toggle('md-active', state.active);
	}

	function clearState() {
		ROOT.classList.remove('md-active');
		TYPES.forEach((type) => ROOT.classList.remove(`md-${type}`));
	}

	/* ---------- Construcción del DOM ---------- */

	function buildSvgFilters() {
		const svg = document.createElementNS(SVG_NS, 'svg');
		svg.setAttribute('class', 'md-svg-defs');
		svg.setAttribute('aria-hidden', 'true');
		svg.setAttribute('focusable', 'false');
		const defs = document.createElementNS(SVG_NS, 'defs');

		TYPES.forEach((type) => {
			const filter = document.createElementNS(SVG_NS, 'filter');
			filter.setAttribute('id', `md-filter-${type}`);
			filter.setAttribute('color-interpolation-filters', 'sRGB');
			const matrix = document.createElementNS(SVG_NS, 'feColorMatrix');
			matrix.setAttribute('type', 'matrix');
			matrix.setAttribute('values', MATRICES[type]);
			filter.appendChild(matrix);
			defs.appendChild(filter);
		});

		svg.appendChild(defs);
		document.body.appendChild(svg);
	}

	function buildWidget() {
		const widget = document.createElement('div');
		widget.className = 'md-widget';
		widget.setAttribute('role', 'region');
		widget.setAttribute('aria-label', str('widget', 'Modo Daltónico'));

		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'md-toggle';
		button.title = str('ayudaBoton', '');
		const icon = document.createElement('span');
		icon.className = 'md-toggle-icon';
		icon.setAttribute('aria-hidden', 'true');
		const label = document.createElement('span');
		label.className = 'md-toggle-label';
		button.appendChild(icon);
		button.appendChild(label);

		const selectId = 'md-select-type';
		const selectLabel = document.createElement('label');
		selectLabel.className = 'md-sr-only';
		selectLabel.setAttribute('for', selectId);
		selectLabel.textContent = str('selectorModo', 'Tipo');

		const select = document.createElement('select');
		select.id = selectId;
		select.className = 'md-select';
		select.title = str('selectorModo', '');
		TYPES.forEach((type) => {
			const option = document.createElement('option');
			option.value = type;
			option.textContent = str(type, type);
			select.appendChild(option);
		});

		const badge = document.createElement('span');
		badge.className = 'md-badge';
		badge.setAttribute('role', 'status');
		badge.setAttribute('aria-live', 'polite');

		widget.appendChild(button);
		widget.appendChild(selectLabel);
		widget.appendChild(select);
		widget.appendChild(badge);
		document.body.appendChild(widget);
		document.body.classList.add('md-has-widget');

		ui.button = button;
		ui.label = label;
		ui.select = select;
		ui.badge = badge;
	}

	function updateUi() {
		if (!ui.button) {
			return;
		}
		ui.button.setAttribute('aria-pressed', state.active ? 'true' : 'false');
		ui.label.textContent = state.active
			? (config.activeLabel || 'On')
			: (config.inactiveLabel || 'Off');
		ui.button.setAttribute(
			'aria-label',
			`${str('widget', 'Modo Daltónico')}: ${state.active ? str('desactivar', 'Off') : str('activar', 'On')}`,
		);
		ui.select.value = state.type;
		ui.badge.hidden = !state.active;
		ui.badge.textContent = state.active
			? `${str('indicadorActivo', 'Activo')} · ${str(state.type, state.type)}`
			: '';
	}

	/* ---------- Comunicación con el servidor (opcional, no bloqueante) ---------- */

	function notifyServer() {
		if (!config.toggleUrl || !config.toggleToken || typeof window.fetch !== 'function') {
			return;
		}
		const body = new URLSearchParams();
		body.append('activo', state.active ? 'on' : 'off');
		body.append(config.toggleTokenName || 'plugin_ModoDaltonico_toggle_token', config.toggleToken);

		window.fetch(config.toggleUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body,
		})
			.then((response) => response.json())
			.then((data) => {
				if (data && data.ok && data.token) {
					config.toggleToken = data.token;
				}
			})
			.catch(() => {
				/* El estado vive en localStorage; un fallo del servidor no afecta al usuario. */
			});
	}

	/* ---------- Acciones públicas ---------- */

	function toggleActive() {
		state.active = !state.active;
		storageSet(STORAGE_ACTIVE, state.active ? '1' : '0');
		applyState();
		updateUi();
		notifyServer();
	}

	function setType(type) {
		if (!validType(type)) {
			return;
		}
		state.type = type;
		storageSet(STORAGE_TYPE, type);
		applyState();
		updateUi();
	}

	/* ---------- Inicialización ---------- */

	function onStorage(event) {
		if (event.key !== STORAGE_ACTIVE && event.key !== STORAGE_TYPE && event.key !== null) {
			return;
		}
		loadState();
		applyState();
		updateUi();
	}

	function init() {
		try {
			config = readConfig();
			if (!cssLoaded()) {
				/* Fallback: sin estilos no se aplica nada. */
				clearState();
				return;
			}
			loadState();
			buildSvgFilters();
			buildWidget();
			applyState();
			updateUi();

			ui.button.addEventListener('click', toggleActive);
			ui.select.addEventListener('change', (event) => setType(event.target.value));
			window.addEventListener('storage', onStorage);

			window.ModoDaltonico = { toggleActive, setType };
		} catch (e) {
			clearState();
			if (window.console && window.console.warn) {
				window.console.warn('ModoDaltonico: desactivado por error', e);
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}(window, document));
