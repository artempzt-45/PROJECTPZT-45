/* global MP_DATA */
(function () {
	'use strict';

	const D = window.MP_DATA || {};
	const $ = (selector, root) => (root || document).querySelector(selector);
	const $$ = (selector, root) => Array.from((root || document).querySelectorAll(selector));

	const TYPE_LABELS = {
		book: 'Книга',
		movie: 'Фильм',
		series: 'Сериал',
		game: 'Игра'
	};

	const TYPE_PLURAL = {
		book: 'Книги',
		movie: 'Фильмы и сериалы',
		series: 'Сериалы',
		game: 'Игры'
	};

	const STATUS_COLORS = {
		planned: '#9aa4b4',
		in_progress: '#5aa9e6',
		done: '#6ecf9f',
		dropped: '#f07178'
	};

	function esc(value) {
		return String(value == null ? '' : value).replace(/[&<>"']/g, (char) => ({
			'&': '&amp;',
			'<': '&lt;',
			'>': '&gt;',
			'"': '&quot;',
			"'": '&#39;'
		}[char]));
	}

	function typeLabel(type) {
		return TYPE_LABELS[type] || 'Запись';
	}

	function badgeClass(type) {
		return 'mp-badge mp-badge-' + (type || 'book');
	}

	function statusClass(status) {
		if (status === 'done') {
			return 'is-done';
		}
		if (status === 'in_progress') {
			return 'is-progress';
		}
		if (status === 'dropped') {
			return 'is-dropped';
		}
		return '';
	}

	async function api(path, options) {
		const opts = options || {};
		const headers = Object.assign(
			{
				'Content-Type': 'application/json',
				'X-WP-Nonce': D.nonce || ''
			},
			opts.headers || {}
		);

		const response = await fetch((D.rest || '') + path, Object.assign({}, opts, {
			credentials: 'same-origin',
			headers
		}));

		let data = null;
		try {
			data = await response.json();
		} catch (error) {
			data = null;
		}

		if (!response.ok) {
			if (response.status === 401 && D.loginUrl) {
				window.location.href = D.loginUrl;
			}
			const message = data && data.message ? data.message : (D.i18n && D.i18n.error) || 'Ошибка запроса';
			const err = new Error(message);
			err.status = response.status;
			err.data = data;
			throw err;
		}

		return data;
	}

	function toast(message, isError) {
		let wrap = $('.mp-toast-wrap');
		if (!wrap) {
			wrap = document.createElement('div');
			wrap.className = 'mp-toast-wrap';
			document.body.appendChild(wrap);
		}

		const item = document.createElement('div');
		item.className = 'mp-toast' + (isError ? ' is-error' : '');
		item.textContent = message;
		wrap.appendChild(item);

		window.setTimeout(() => {
			item.style.opacity = '0';
			item.style.transform = 'translateY(8px)';
			window.setTimeout(() => item.remove(), 250);
		}, 3200);
	}

	function coverMarkup(item, className) {
		const type = item.type || item.item_type || 'book';
		const label = typeLabel(type);
		const cover = item.cover || item.cover_url || '';
		const extra = className || '';

		return '<div class="' + extra + (cover ? '' : ' is-empty') + '" data-label="' + esc(label) + '">' +
			(cover ? '<img src="' + esc(cover) + '" alt="' + esc(item.title || '') + '">' : '') +
			'<span class="' + badgeClass(type) + '">' + esc(label) + '</span>' +
			'</div>';
	}

	function bindCoverFallbacks(root) {
		const drop = (img) => {
			const parent = img.parentElement;
			if (parent) {
				parent.classList.add('is-empty');
			}
			img.remove();
		};

		$$('img', root).forEach((img) => {
			img.addEventListener('error', () => drop(img));
			img.addEventListener('load', () => {
				// Open Library отдаёт для отсутствующей обложки GIF 1×1.
				if (img.naturalWidth <= 2 || img.naturalHeight <= 2) {
					drop(img);
				}
			});
			if (img.complete && img.naturalWidth > 0 && (img.naturalWidth <= 2 || img.naturalHeight <= 2)) {
				drop(img);
			}
		});
	}

	function skeletons(count) {
		let html = '';
		for (let i = 0; i < count; i += 1) {
			html += '<div class="mp-skeleton" aria-hidden="true"></div>';
		}
		return html;
	}

	/* ---------------------------------------------------------------------
	 * Авторизация
	 * --------------------------------------------------------------------- */

	function initAuth() {
		$$('[data-auth-tab]').forEach((button) => {
			button.addEventListener('click', () => {
				const tab = button.getAttribute('data-auth-tab');
				$$('[data-auth-tab]').forEach((item) => {
					const active = item === button;
					item.classList.toggle('is-active', active);
					item.setAttribute('aria-selected', active ? 'true' : 'false');
				});
				$$('[data-auth-panel]').forEach((panel) => {
					panel.hidden = panel.getAttribute('data-auth-panel') !== tab;
				});
			});
		});

		$$('[data-toggle-password]').forEach((button) => {
			button.addEventListener('click', () => {
				const wrap = button.closest('.mp-password-wrap');
				const input = wrap ? $('input', wrap) : null;
				if (!input) {
					return;
				}
				const visible = input.type === 'text';
				input.type = visible ? 'password' : 'text';
				button.textContent = visible ? 'Показать' : 'Скрыть';
				button.setAttribute('aria-label', visible ? 'Показать пароль' : 'Скрыть пароль');
			});
		});
	}

	/* ---------------------------------------------------------------------
	 * Поиск
	 * --------------------------------------------------------------------- */

	function initSearch(root) {
		const tabs = $$('[data-mp-type]', root);
		const subtabs = $('[data-mp-subtypes]', root);
		const form = $('.mp-search-form', root);
		const input = $('input[type="search"]', root);
		const results = $('[data-mp-results]', root);
		const more = $('[data-mp-more]', root);

		if (!form || !input || !results) {
			return;
		}

		const state = {
			type: 'book',
			subtype: 'all',
			q: '',
			page: 1,
			loading: false,
			pending: false
		};

		const placeholders = {
			book: 'Например: «Дюна»',
			screen: 'Например: «Интерстеллар»',
			game: 'Например: «Ведьмак 3»'
		};

		function setType(type) {
			state.type = type;
			tabs.forEach((tab) => {
				const active = tab.getAttribute('data-mp-type') === type;
				tab.classList.toggle('is-active', active);
				tab.setAttribute('aria-selected', active ? 'true' : 'false');
			});
			if (subtabs) {
				subtabs.hidden = type !== 'screen';
			}
			input.placeholder = placeholders[type] || placeholders.book;
		}

		function setSubtype(subtype) {
			state.subtype = subtype;
			if (!subtabs) {
				return;
			}
			$$('button', subtabs).forEach((button) => {
				button.classList.toggle('is-active', button.getAttribute('data-mp-subtype') === subtype);
			});
		}

		function resultMarkup(item) {
			const metaParts = [item.creator, item.year].filter(Boolean);
			if (item.type === 'series' && item.seasons) {
				metaParts.push('сезонов: ' + esc(item.seasons));
			}
			const meta = metaParts.join(' · ');
			const extra = item.extra ? '<p class="mp-result-desc">' + esc(item.extra) + '</p>' : '';
			const action = item.in_library
				? '<a class="mp-btn mp-btn-ghost mp-btn-sm" href="' + esc(D.libraryUrl) + '">На полке</a>'
				: '<button type="button" class="mp-btn mp-btn-sm" data-add>Добавить на полку</button>';
			const sourceLink = item.external_url && /^https?:\/\//i.test(item.external_url)
				? '<a class="mp-text-link mp-result-source" href="' + esc(item.external_url) + '" target="_blank" rel="noopener noreferrer">Подробнее на источнике</a>'
				: '';

			return '<article class="mp-result" data-result-key="' + esc(item.type + ':' + item.external_id) + '">' +
				coverMarkup(item, 'mp-result-cover') +
				'<div class="mp-result-body">' +
					'<h3>' + esc(item.title) + '</h3>' +
					'<p class="mp-result-meta">' + esc(meta || 'Данные уточняются') + '</p>' +
					(item.description ? '<p class="mp-result-desc">' + esc(item.description) + '</p>' : extra) +
					'<div class="mp-result-actions">' + action + sourceLink + '</div>' +
				'</div>' +
			'</article>';
		}

		async function addItem(button, item) {
			button.disabled = true;
			button.textContent = 'Добавляем…';

			try {
				await api('library', {
					method: 'POST',
					body: JSON.stringify({
						type: item.type,
						external_id: item.external_id,
						source: item.source,
						title: item.title,
						creator: item.creator,
						year: item.year,
						cover: item.cover,
						description: item.description,
						external_url: item.external_url
					})
				});

				const card = button.closest('.mp-result');
				const actions = button.parentElement;
				if (actions) {
					actions.innerHTML = '<a class="mp-btn mp-btn-ghost mp-btn-sm" href="' + esc(D.libraryUrl) + '">На полке</a>';
				}
				if (card) {
					card.dataset.inLibrary = '1';
				}
				toast(D.i18n.added);
				document.dispatchEvent(new CustomEvent('mp:library-changed'));
			} catch (error) {
				if (error.status === 409) {
					const actions = button.parentElement;
					if (actions) {
						actions.innerHTML = '<a class="mp-btn mp-btn-ghost mp-btn-sm" href="' + esc(D.libraryUrl) + '">На полке</a>';
					}
					toast(D.i18n.exists);
				} else {
					button.disabled = false;
					button.textContent = 'Добавить на полку';
					toast(error.message || D.i18n.error, true);
				}
			}
		}

		async function runSearch(reset) {
			const q = input.value.trim();

			if (q.length < 2) {
				toast('Введите хотя бы два символа', true);
				input.focus();
				return;
			}

			if (state.loading) {
				state.pending = true;
				return;
			}

			state.loading = true;
			state.pending = false;
			state.q = q;

			if (reset) {
				state.page = 1;
				results.innerHTML = skeletons(8);
				if (more) {
					more.hidden = true;
				}
			} else if (more) {
				more.disabled = true;
				more.textContent = 'Загружаем…';
			}

			const params = new URLSearchParams({
				type: state.type,
				q,
				page: String(state.page)
			});

			if (state.type === 'screen') {
				params.set('subtype', state.subtype);
			}

			try {
				const data = await api('search?' + params.toString());
				const items = Array.isArray(data.results) ? data.results : [];

				if (reset) {
					results.innerHTML = '';
				}

				if (!items.length && reset) {
					results.innerHTML = '<div class="mp-search-hint">' +
						'<span class="mp-icon">⌕</span>' +
						'<p>' + esc(D.i18n.nothingFound) + '</p>' +
						'</div>';
				} else {
					results.insertAdjacentHTML('beforeend', items.map(resultMarkup).join(''));
					bindCoverFallbacks(results);

					$$('[data-add]', results).forEach((button) => {
						if (button.dataset.bound === '1') {
							return;
						}
						button.dataset.bound = '1';
						button.addEventListener('click', () => {
							const card = button.closest('.mp-result');
							const key = card ? card.getAttribute('data-result-key') : '';
							const item = items.find((entry) => entry.type + ':' + entry.external_id === key);
							if (item) {
								addItem(button, item);
							}
						});
					});
				}

				if (more) {
					const hasMore = state.type === 'book' && items.length >= 12 && state.page < 5;
					more.hidden = !hasMore;
					more.disabled = false;
					more.textContent = 'Показать ещё';
				}
			} catch (error) {
				if (reset) {
					results.innerHTML = '<div class="mp-search-hint"><p>' + esc(error.message || D.i18n.error) + '</p></div>';
				}
				toast(error.message || D.i18n.error, true);
			} finally {
				state.loading = false;
				if (state.pending) {
					state.pending = false;
					runSearch(true);
				}
			}
		}

		tabs.forEach((tab) => {
			tab.addEventListener('click', () => {
				setType(tab.getAttribute('data-mp-type'));
				if (state.q) {
					runSearch(true);
				}
			});
		});

		if (subtabs) {
			$$('button', subtabs).forEach((button) => {
				button.addEventListener('click', () => {
					setSubtype(button.getAttribute('data-mp-subtype'));
					if (state.q) {
						runSearch(true);
					}
				});
			});
		}

		form.addEventListener('submit', (event) => {
			event.preventDefault();
			runSearch(true);
		});

		if (more) {
			more.addEventListener('click', () => {
				state.page += 1;
				runSearch(false);
			});
		}

		setType('book');
		setSubtype('all');
	}

	/* ---------------------------------------------------------------------
	 * Полка
	 * --------------------------------------------------------------------- */

	function initLibrary(root) {
		const grid = $('[data-mp-library-grid]', root);
		const empty = $('[data-mp-empty]', root);
		const noresult = $('[data-mp-noresult]', root);
		const dialog = $('[data-mp-dialog]', root);

		if (!grid) {
			return;
		}

		const state = {
			type: 'all',
			status: 'all',
			sort: 'recent',
			q: '',
			items: [],
			loading: false,
			pending: false
		};

		let debounce = null;

		function statValue(name) {
			const node = $('[data-mp-stat="' + name + '"]', root);
			if (node) {
				node.textContent = name === 'avg'
					? (arguments[1] == null ? '—' : Number(arguments[1]).toFixed(1).replace('.', ','))
					: String(arguments[1]);
			}
		}

		function renderStats(stats) {
			if (!stats) {
				return;
			}
			const total = $('[data-mp-stat="total"]', root);
			const rated = $('[data-mp-stat="rated"]', root);
			const avg = $('[data-mp-stat="avg"]', root);
			const comments = $('[data-mp-stat="comments"]', root);

			if (total) {
				total.textContent = stats.total;
			}
			if (rated) {
				rated.textContent = stats.rated;
			}
			if (avg) {
				avg.textContent = stats.avg_rating == null ? '—' : Number(stats.avg_rating).toFixed(1).replace('.', ',');
			}
			if (comments) {
				comments.textContent = stats.comments;
			}
		}

		function itemMarkup(item) {
			const meta = [item.creator, item.year].filter(Boolean).join(' · ');
			const rating = item.rating
				? '<span class="mp-score"><span aria-hidden="true">★</span> ' + esc(item.rating) + '/10</span>'
				: '<span class="mp-score is-empty">Без оценки</span>';
			const date = item.rated_at_display
				? '<time datetime="' + esc(item.rated_at) + '">' + esc(item.rated_at_display) + '</time>'
				: '<time>—</time>';
			const note = item.comment
				? '<p class="mp-note">' + esc(item.comment_excerpt || item.comment) + '</p>'
				: '<p class="mp-note">Без заметки</p>';

			return '<article class="mp-shelf-card" data-id="' + esc(item.id) + '">' +
				coverMarkup(item, 'mp-shelf-cover') +
				'<div class="mp-shelf-body">' +
					'<div class="mp-shelf-top">' +
						'<span class="mp-status-pill ' + statusClass(item.status) + '">' + esc(item.status_label) + '</span>' +
					'</div>' +
					'<h3>' + esc(item.title) + '</h3>' +
					'<p class="mp-shelf-meta">' + esc(meta || '—') + '</p>' +
					'<div class="mp-score-row">' + rating + date + '</div>' +
					note +
					'<div class="mp-card-actions">' +
						'<button type="button" data-mp-edit>Изменить</button>' +
						'<button type="button" data-mp-delete>Удалить</button>' +
					'</div>' +
				'</div>' +
			'</article>';
		}

		function renderItems(items) {
			state.items = items;
			grid.innerHTML = items.map(itemMarkup).join('');
			bindCoverFallbacks(grid);

			const hasFilter = state.type !== 'all' || state.status !== 'all' || state.q !== '';
			if (empty) {
				empty.hidden = items.length > 0 || hasFilter;
			}
			if (noresult) {
				noresult.hidden = items.length > 0 || !hasFilter;
			}

			$$('[data-mp-edit]', grid).forEach((button) => {
				button.addEventListener('click', () => {
					const card = button.closest('.mp-shelf-card');
					const id = card ? Number(card.getAttribute('data-id')) : 0;
					const item = state.items.find((entry) => Number(entry.id) === id);
					if (item) {
						openDialog(item);
					}
				});
			});

			$$('[data-mp-delete]', grid).forEach((button) => {
				button.addEventListener('click', () => {
					const card = button.closest('.mp-shelf-card');
					const id = card ? Number(card.getAttribute('data-id')) : 0;
					const item = state.items.find((entry) => Number(entry.id) === id);
					if (item) {
						removeItem(item);
					}
				});
			});
		}

		async function load() {
			if (state.loading) {
				state.pending = true;
				return;
			}
			state.loading = true;
			state.pending = false;
			grid.innerHTML = skeletons(4);

			const params = new URLSearchParams({
				type: state.type,
				status: state.status,
				sort: state.sort,
				q: state.q
			});

			try {
				const data = await api('library?' + params.toString());
				renderItems(Array.isArray(data.items) ? data.items : []);
				renderStats(data.stats);
			} catch (error) {
				grid.innerHTML = '';
				toast(error.message || D.i18n.error, true);
			} finally {
				state.loading = false;
				if (state.pending) {
					state.pending = false;
					load();
				}
			}
		}

		function openDialog(item) {
			if (!dialog) {
				return;
			}

			const title = $('[data-mp-dialog-title]', dialog);
			const meta = $('[data-mp-dialog-meta]', dialog);
			const type = $('[data-mp-dialog-type]', dialog);
			const cover = $('[data-mp-dialog-cover]', dialog);
			const status = $('[data-mp-edit-status]', dialog);
			const rating = $('[data-mp-edit-rating]', dialog);
			const comment = $('[data-mp-edit-comment]', dialog);
			const date = $('[data-mp-edit-date]', dialog);

			dialog.dataset.id = item.id;
			dialog.dataset.type = item.item_type;

			if (title) {
				title.textContent = item.title;
			}
			if (meta) {
				meta.textContent = [item.creator, item.year, item.type_label].filter(Boolean).join(' · ');
			}
			if (type) {
				type.textContent = item.type_label;
				type.className = badgeClass(item.item_type);
			}
			if (cover) {
				cover.innerHTML = item.cover_url ? '<img src="' + esc(item.cover_url) + '" alt="' + esc(item.title) + '">' : '';
				cover.classList.toggle('is-empty', !item.cover_url);
				cover.dataset.label = item.type_label;
				bindCoverFallbacks(cover);
			}
			if (status) {
				status.value = item.status || 'planned';
			}
			if (rating) {
				rating.value = item.rating ? String(item.rating) : '';
			}
			if (comment) {
				comment.value = item.comment || '';
			}
			if (date) {
				date.value = item.rated_at || '';
			}

			if (typeof dialog.showModal === 'function') {
				dialog.showModal();
			} else {
				dialog.setAttribute('open', 'open');
			}
			document.body.classList.add('mp-modal-open');
		}

		function closeDialog() {
			if (!dialog) {
				return;
			}
			if (typeof dialog.close === 'function') {
				dialog.close();
			} else {
				dialog.removeAttribute('open');
			}
			document.body.classList.remove('mp-modal-open');
		}

		async function saveDialog() {
			if (!dialog) {
				return;
			}

			const id = Number(dialog.dataset.id || 0);
			const status = $('[data-mp-edit-status]', dialog);
			const rating = $('[data-mp-edit-rating]', dialog);
			const comment = $('[data-mp-edit-comment]', dialog);
			const date = $('[data-mp-edit-date]', dialog);
			const save = $('[data-mp-save]', dialog);

			if (!id) {
				return;
			}

			if (save) {
				save.disabled = true;
				save.textContent = 'Сохраняем…';
			}

			try {
				await api('library/' + id, {
					method: 'PATCH',
					body: JSON.stringify({
						status: status ? status.value : 'planned',
						rating: rating && rating.value ? Number(rating.value) : null,
						comment: comment ? comment.value : '',
						rated_at: date ? date.value : ''
					})
				});
				closeDialog();
				toast(D.i18n.saved);
				document.dispatchEvent(new CustomEvent('mp:library-changed'));
			} catch (error) {
				toast(error.message || D.i18n.error, true);
			} finally {
				if (save) {
					save.disabled = false;
					save.textContent = 'Сохранить';
				}
			}
		}

		async function removeItem(item) {
			if (!window.confirm(D.i18n.confirmDelete)) {
				return;
			}

			try {
				await api('library/' + item.id, { method: 'DELETE' });
				closeDialog();
				toast(D.i18n.deleted);
				document.dispatchEvent(new CustomEvent('mp:library-changed'));
			} catch (error) {
				toast(error.message || D.i18n.error, true);
			}
		}

		$$('[data-mp-filter="type"] button', root).forEach((button) => {
			button.addEventListener('click', () => {
				state.type = button.getAttribute('data-value');
				$$('[data-mp-filter="type"] button', root).forEach((item) => {
					item.classList.toggle('is-active', item === button);
				});
				load();
			});
		});

		$$('[data-mp-filter="status"], [data-mp-filter="sort"]', root).forEach((select) => {
			select.addEventListener('change', () => {
				state[select.getAttribute('data-mp-filter')] = select.value;
				load();
			});
		});

		const query = $('[data-mp-filter="q"]', root);
		if (query) {
			query.addEventListener('input', () => {
				window.clearTimeout(debounce);
				debounce = window.setTimeout(() => {
					state.q = query.value.trim();
					load();
				}, 350);
			});
		}

		const resetFilters = $('[data-mp-reset-filters]', root);
		if (resetFilters) {
			resetFilters.addEventListener('click', () => {
				state.type = 'all';
				state.status = 'all';
				state.sort = 'recent';
				state.q = '';
				$$('[data-mp-filter="type"] button', root).forEach((item) => {
					item.classList.toggle('is-active', item.getAttribute('data-value') === 'all');
				});
				const statusSelect = $('[data-mp-filter="status"]', root);
				const sortSelect = $('[data-mp-filter="sort"]', root);
				if (statusSelect) {
					statusSelect.value = 'all';
				}
				if (sortSelect) {
					sortSelect.value = 'recent';
				}
				if (query) {
					query.value = '';
				}
				load();
			});
		}

		if (dialog) {
			const close = $('[data-mp-close]', dialog);
			const form = $('[data-mp-edit-form]', dialog);
			const remove = $('[data-mp-delete]', dialog);

			if (close) {
				close.addEventListener('click', closeDialog);
			}

			if (form) {
				form.addEventListener('submit', (event) => {
					event.preventDefault();
					saveDialog();
				});
			}

			if (remove) {
				remove.addEventListener('click', () => {
					const id = Number(dialog.dataset.id || 0);
					const item = state.items.find((entry) => Number(entry.id) === id);
					if (item) {
						removeItem(item);
					}
				});
			}

			dialog.addEventListener('click', (event) => {
				if (event.target === dialog) {
					closeDialog();
				}
			});

			dialog.addEventListener('close', () => {
				document.body.classList.remove('mp-modal-open');
			});
		}

		document.addEventListener('mp:library-changed', load);
		load();
	}

	/* ---------------------------------------------------------------------
	 * Статистика
	 * --------------------------------------------------------------------- */

	function initStats(root) {
		if (!root) {
			return;
		}

		const empty = $('[data-mp-empty]', root);
		const grid = $('.mp-stats-grid', root);

		function renderStats(stats) {
			if (!stats) {
				return;
			}

			const totalNode = $('[data-mp-stat="total"]', root);
			const ratedNode = $('[data-mp-stat="rated"]', root);
			const avgNode = $('[data-mp-stat="avg"]', root);
			const commentsNode = $('[data-mp-stat="comments"]', root);

			if (totalNode) {
				totalNode.textContent = stats.total;
			}
			if (ratedNode) {
				ratedNode.textContent = stats.rated;
			}
			if (avgNode) {
				avgNode.textContent = stats.avg_rating == null ? '—' : Number(stats.avg_rating).toFixed(1).replace('.', ',');
			}
			if (commentsNode) {
				commentsNode.textContent = stats.comments;
			}

			if (empty) {
				empty.hidden = stats.total > 0;
			}
			if (grid) {
				grid.hidden = stats.total === 0;
			}

			const donut = $('[data-mp-donut]', root);
			const donutTotal = $('[data-mp-donut-total]', root);
			const legend = $('[data-mp-legend]', root);

			if (donutTotal) {
				donutTotal.textContent = stats.total;
			}

			if (donut && legend) {
				const groups = (stats.groups || []).filter((group) => group.total > 0);
				const sum = groups.reduce((acc, group) => acc + Number(group.total), 0);

				if (!sum) {
					donut.style.background = 'conic-gradient(var(--mp-surface-3) 0 100%)';
					legend.innerHTML = '<div class="mp-legend-item"><span class="mp-legend-dot" style="background:var(--mp-surface-3)"></span>Пока нет записей<strong>0</strong></div>';
				} else {
					let start = 0;
					const parts = [];
					groups.forEach((group) => {
						const share = Number(group.total) / sum;
						const end = start + share * 100;
						parts.push(group.color + ' ' + start + '% ' + end + '%');
						start = end;
					});
					donut.style.background = 'conic-gradient(' + parts.join(', ') + ')';
					legend.innerHTML = groups.map((group) =>
						'<div class="mp-legend-item"><span class="mp-legend-dot" style="background:' + esc(group.color) + '"></span>' +
						esc(group.title) + '<strong>' + esc(group.total) + '</strong></div>'
					).join('');
				}
			}

			const bars = $('[data-mp-status-bars]', root);
			if (bars) {
				const max = Math.max.apply(null, (stats.by_status || []).map((item) => Number(item.total)).concat([1]));
				bars.innerHTML = (stats.by_status || []).map((item) =>
					'<div class="mp-status-bar-row">' +
						'<span>' + esc(item.title) + '</span>' +
						'<div class="mp-status-bar-track"><div class="mp-status-bar-fill" style="width:' + (Number(item.total) / max * 100) + '%;background:' + esc(STATUS_COLORS[item.code] || '#e8b45a') + '"></div></div>' +
						'<strong>' + esc(item.total) + '</strong>' +
					'</div>'
				).join('');
			}

			const chart = $('[data-mp-rating-chart]', root);
			if (chart) {
				const distribution = stats.distribution || {};
				let max = 1;
				Object.keys(distribution).forEach((key) => {
					max = Math.max(max, Number(distribution[key]));
				});

				const barsHtml = [];
				for (let rating = 1; rating <= 10; rating += 1) {
					const count = Number(distribution[rating] || distribution[String(rating)] || 0);
					const height = count ? Math.max(6, (count / max) * 100) : 2;
					barsHtml.push(
						'<div class="mp-rating-bar">' +
							(count ? '<strong>' + count + '</strong>' : '') +
							'<div class="mp-rating-bar-fill" style="height:' + height + '%"></div>' +
							'<span>' + rating + '</span>' +
						'</div>'
					);
				}
				chart.innerHTML = barsHtml.join('');
			}

			const recent = $('[data-mp-recent]', root);
			if (recent) {
				if (!stats.recent || !stats.recent.length) {
					recent.innerHTML = '<p class="mp-home-empty">Пока нет изменений.</p>';
				} else {
					recent.innerHTML = stats.recent.map((item) =>
						'<a class="mp-recent-item" href="' + esc(D.libraryUrl) + '">' +
							'<span class="mp-recent-dot" style="background:' + esc(item.type_color) + '"></span>' +
							'<span class="mp-recent-title">' + esc(item.title) + '</span>' +
							'<span class="mp-recent-meta">' + esc(item.type_label) + ' · ' + esc(item.status_label) + '</span>' +
						'</a>'
					).join('');
				}
			}
		}

		const refreshStats = () => api('stats').then(renderStats).catch((error) => toast(error.message || D.i18n.error, true));
		refreshStats();
		document.addEventListener('mp:library-changed', refreshStats);
	}

	/* ---------------------------------------------------------------------
	 * Меню
	 * --------------------------------------------------------------------- */

	function initMenu() {
		const toggle = $('[data-mp-menu-toggle]');
		const wrap = $('#mp-nav-wrap');
		if (!toggle || !wrap) {
			return;
		}

		toggle.addEventListener('click', () => {
			const open = wrap.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});

		$$('a', wrap).forEach((link) => {
			link.addEventListener('click', () => {
				wrap.classList.remove('is-open');
				toggle.setAttribute('aria-expanded', 'false');
			});
		});
	}

	document.addEventListener('DOMContentLoaded', () => {
		initAuth();
		initMenu();

		const searchRoot = $('[data-mp-view="search"]');
		if (searchRoot && D.loggedIn) {
			initSearch(searchRoot);
		}

		const libraryRoot = $('[data-mp-view="library"]');
		if (libraryRoot && D.loggedIn) {
			initLibrary(libraryRoot);
		}

		const statsRoot = $('[data-mp-view="stats"]');
		if (statsRoot && D.loggedIn) {
			initStats(statsRoot);
		}
	});
})();
