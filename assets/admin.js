/* DW Post Schema: caixa de schema no editor de posts. */
(function () {
	'use strict';

	var root = document.getElementById('dwps-box');
	if (!root) {
		return;
	}

	var t = window.dwpsI18n || {};
	var canExtra = root.getAttribute('data-can-extra') === '1';

	function q(name) {
		return root.querySelector('[data-dwps="' + name + '"]');
	}

	var store = q('faq-store');
	var list = q('faq-list');
	var blogToggle = q('blogposting');
	var blogOptions = q('blogposting-options');
	var pastePanel = q('paste-panel');
	var pasteInput = q('paste-input');
	var pasteMsg = q('paste-msg');
	var extra = q('extra');
	var extraStatus = q('extra-status');

	var AUTO_TYPES = ['Article', 'BlogPosting', 'NewsArticle', 'TechArticle', 'WebPage', 'WebSite', 'Organization', 'BreadcrumbList', 'Person', 'ImageObject'];

	var faq = [];
	try {
		faq = JSON.parse(store.value || '[]');
		if (!Array.isArray(faq)) {
			faq = [];
		}
	} catch (e) {
		faq = [];
	}

	function fmt(text, n) {
		return String(text || '').replace('%d', n);
	}

	function sync() {
		store.value = JSON.stringify(faq);
	}

	function make(tag, className, text) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (text !== undefined) {
			node.textContent = text;
		}
		return node;
	}

	function iconButton(label, symbol, disabled, onClick) {
		var btn = make('button', 'dwps-icon-btn', symbol);
		btn.type = 'button';
		btn.title = label;
		btn.setAttribute('aria-label', label);
		btn.disabled = !!disabled;
		btn.addEventListener('click', onClick);
		return btn;
	}

	function move(index, step) {
		var target = index + step;
		if (target < 0 || target >= faq.length) {
			return;
		}
		var item = faq.splice(index, 1)[0];
		faq.splice(target, 0, item);
		render();
	}

	function render(focusIndex) {
		list.innerHTML = '';

		if (!faq.length) {
			list.appendChild(make('div', 'dwps-empty', t.empty));
			sync();
			return;
		}

		faq.forEach(function (item, index) {
			var card = make('div', 'dwps-faq-item');
			var head = make('div', 'dwps-faq-item__head');
			var actions = make('div', 'dwps-faq-item__actions');

			head.appendChild(make('span', 'dwps-faq-item__num', String(index + 1)));

			var question = make('input', 'dwps-input');
			question.type = 'text';
			question.placeholder = t.question;
			question.value = item.q || '';
			question.addEventListener('input', function () {
				faq[index].q = question.value;
				sync();
			});
			question.addEventListener('keydown', function (event) {
				if (event.key === 'Enter') {
					event.preventDefault();
				}
			});
			head.appendChild(question);

			actions.appendChild(iconButton(t.up, '↑', index === 0, function () { move(index, -1); }));
			actions.appendChild(iconButton(t.down, '↓', index === faq.length - 1, function () { move(index, 1); }));
			actions.appendChild(iconButton(t.remove, '×', false, function () {
				var filled = (faq[index].q || '').trim() || (faq[index].a || '').trim();
				if (filled && !window.confirm(t.confirmRemove)) {
					return;
				}
				faq.splice(index, 1);
				render();
			}));
			head.appendChild(actions);

			var answer = make('textarea', 'dwps-textarea');
			answer.rows = 3;
			answer.placeholder = t.answer;
			answer.value = item.a || '';
			answer.addEventListener('input', function () {
				faq[index].a = answer.value;
				sync();
			});

			card.appendChild(head);
			card.appendChild(answer);
			list.appendChild(card);

			if (focusIndex === index) {
				question.focus();
			}
		});

		sync();
	}

	function showMsg(el, lines, type) {
		if (!el) {
			return;
		}
		if (!lines || !lines.length) {
			el.hidden = true;
			el.textContent = '';
			return;
		}
		el.className = 'dwps-msg dwps-msg--' + (type || 'ok');
		el.textContent = lines.join(' ');
		el.hidden = false;
	}

	/* ---------- BlogPosting ---------- */

	if (blogToggle && blogOptions) {
		blogToggle.addEventListener('change', function () {
			blogOptions.hidden = !blogToggle.checked;
		});
	}

	/* ---------- FAQ ---------- */

	q('add').addEventListener('click', function () {
		faq.push({ q: '', a: '' });
		render(faq.length - 1);
	});

	/* ---------- Colar JSON-LD ---------- */

	function chunks(text) {
		var found = [];
		var re = /<script[^>]*>([\s\S]*?)<\/script>/gi;
		var match;
		while ((match = re.exec(text)) !== null) {
			found.push(match[1]);
		}
		return found.length ? found : [text];
	}

	function flatten(value) {
		if (!value || typeof value !== 'object') {
			return [];
		}
		if (Array.isArray(value)) {
			return value.reduce(function (acc, item) {
				return acc.concat(flatten(item));
			}, []);
		}
		if (Array.isArray(value['@graph'])) {
			return flatten(value['@graph']);
		}
		return value['@type'] ? [value] : [];
	}

	function typesOf(node) {
		var type = node['@type'];
		return Array.isArray(type) ? type : [type];
	}

	function hasType(node, list) {
		return typesOf(node).some(function (type) {
			return list.indexOf(type) !== -1;
		});
	}

	function asList(value) {
		if (!value) {
			return [];
		}
		return Array.isArray(value) ? value : [value];
	}

	function readExtra() {
		if (!extra || !extra.value.trim()) {
			return [];
		}
		try {
			return flatten(JSON.parse(extra.value));
		} catch (e) {
			return null;
		}
	}

	function importJson() {
		var text = pasteInput.value.trim();

		if (!text) {
			showMsg(pasteMsg, [t.pasteEmpty], 'error');
			return;
		}

		var nodes = [];
		try {
			chunks(text).forEach(function (chunk) {
				nodes = nodes.concat(flatten(JSON.parse(chunk.trim())));
			});
		} catch (e) {
			showMsg(pasteMsg, [t.pasteInvalid, e.message], 'error');
			return;
		}

		var existing = faq.map(function (item) {
			return (item.q || '').trim().toLowerCase();
		});
		var added = 0;
		var duplicated = 0;
		var ignored = 0;
		var others = [];

		nodes.forEach(function (node) {
			if (hasType(node, ['FAQPage'])) {
				asList(node.mainEntity).forEach(function (question) {
					var name = String(question.name || '').trim();
					var accepted = asList(question.acceptedAnswer)[0] || {};
					var text = String(accepted.text || '').trim();

					if (!name || !text) {
						return;
					}
					if (existing.indexOf(name.toLowerCase()) !== -1) {
						duplicated++;
						return;
					}
					faq.push({ q: name, a: text });
					existing.push(name.toLowerCase());
					added++;
				});
			} else if (hasType(node, AUTO_TYPES)) {
				ignored++;
			} else {
				delete node['@context'];
				others.push(node);
			}
		});

		var lines = [];
		var locked = false;

		if (others.length) {
			var current = readExtra();
			if (!canExtra || current === null) {
				locked = true;
			} else {
				extra.value = JSON.stringify(current.concat(others), null, 2);
				extra.closest('details').open = true;
				validateExtra();
				lines.push(fmt(t.importedExtra, others.length));
			}
		}

		if (added) {
			lines.unshift(fmt(t.importedFaq, added));
		}
		if (duplicated) {
			lines.push(fmt(t.duplicatedFaq, duplicated));
		}
		if (ignored) {
			lines.push(fmt(t.ignoredAuto, ignored));
		}
		if (locked) {
			lines.push(canExtra ? t.jsonError : t.extraLocked);
		}

		if (!added && !lines.length) {
			showMsg(pasteMsg, [t.pasteNothing], 'error');
			return;
		}

		render();
		pasteInput.value = '';
		pastePanel.hidden = true;
		showMsg(pasteMsg, lines, added || (others.length && !locked) ? 'ok' : 'warn');
	}

	q('paste-toggle').addEventListener('click', function () {
		pastePanel.hidden = !pastePanel.hidden;
		showMsg(pasteMsg, null);
		if (!pastePanel.hidden) {
			pasteInput.focus();
		}
	});

	q('paste-cancel').addEventListener('click', function () {
		pasteInput.value = '';
		pastePanel.hidden = true;
	});

	q('paste-import').addEventListener('click', importJson);

	/* ---------- Schema adicional ---------- */

	function validateExtra() {
		if (!extra) {
			return;
		}
		var value = extra.value.replace(/<\/?script[^>]*>/gi, '').trim();
		if (!value) {
			showMsg(extraStatus, null);
			return;
		}
		try {
			JSON.parse(value);
			showMsg(extraStatus, [t.jsonOk], 'ok');
		} catch (e) {
			showMsg(extraStatus, [t.jsonError, e.message], 'error');
		}
	}

	if (extra) {
		extra.addEventListener('input', validateExtra);
		validateExtra();
	}

	render();
})();
