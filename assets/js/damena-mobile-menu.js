/**
 * Damena Mobile Menu Frontend Controller
 * Handles touch-safe native <dialog> Top-Layer drawer opening/closing,
 * Elementor Sticky spacer exclusion, body portaling, backdrop light-dismiss,
 * Escape / back-gesture dismissal, and anchor-link auto-close.
 */

(function ($) {
	'use strict';

	const CLOSE_FALLBACK_MS = 280;

	/**
	 * Find all Open buttons associated with a dialog or menu ID.
	 *
	 * @param {HTMLDialogElement} dialog Target dialog element.
	 * @return {HTMLElement[]}
	 */
	function getOpenTriggersForDialog(dialog) {
		const buttons = [];
		const dialogId = dialog.id;
		const menuId = dialog.getAttribute('data-menu-id');

		if (dialogId) {
			document.querySelectorAll('[aria-controls="' + CSS.escape(dialogId) + '"]').forEach(function (el) {
				buttons.push(el);
			});
		}

		if (menuId) {
			document.querySelectorAll('[data-damena-mm-open="' + CSS.escape(menuId) + '"]').forEach(function (el) {
				if (buttons.indexOf(el) === -1) {
					buttons.push(el);
				}
			});
		}

		return buttons;
	}

	/**
	 * Sync aria-expanded across all open buttons targeting a dialog.
	 *
	 * @param {HTMLDialogElement} dialog Target dialog.
	 * @param {boolean} isOpen Expanded state.
	 */
	function syncTriggerExpanded(dialog, isOpen) {
		const value = isOpen ? 'true' : 'false';
		getOpenTriggersForDialog(dialog).forEach(function (btn) {
			btn.setAttribute('aria-expanded', value);
		});
	}

	/**
	 * Locate the canonical dialog for a given Open trigger button,
	 * skipping any hidden Elementor Sticky spacer clones.
	 *
	 * @param {HTMLElement} button Clicked Open button.
	 * @return {HTMLDialogElement|null}
	 */
	function resolveDialogForOpenButton(button) {
		const controlsId = button.getAttribute('aria-controls');
		if (controlsId) {
			const matches = document.querySelectorAll('#' + CSS.escape(controlsId));
			for (let i = 0; i < matches.length; i++) {
				const candidate = matches[i];
				if (candidate.matches('dialog.damena-mm-dialog') && !candidate.closest('.elementor-sticky__spacer')) {
					return candidate;
				}
			}
		}

		const menuId = button.getAttribute('data-damena-mm-open');
		if (menuId) {
			const menuMatches = document.querySelectorAll(
				'dialog.damena-mm-dialog[data-menu-id="' + CSS.escape(menuId) + '"]'
			);
			for (let i = 0; i < menuMatches.length; i++) {
				if (!menuMatches[i].closest('.elementor-sticky__spacer')) {
					return menuMatches[i];
				}
			}
		}

		const allDialogs = document.querySelectorAll('dialog.damena-mm-dialog');
		for (let i = 0; i < allDialogs.length; i++) {
			if (!allDialogs[i].closest('.elementor-sticky__spacer')) {
				return allDialogs[i];
			}
		}

		return null;
	}

	/**
	 * Locate the currently open dialog matching a Close trigger button.
	 *
	 * @param {HTMLElement} button Clicked Close button.
	 * @return {HTMLDialogElement|null}
	 */
	function resolveDialogForCloseButton(button) {
		const targetMenuId = button.getAttribute('data-damena-mm-close');
		if (targetMenuId) {
			const exact = document.querySelector(
				'dialog.damena-mm-dialog[open][data-menu-id="' + CSS.escape(targetMenuId) + '"]'
			);
			if (exact) {
				return exact;
			}
		}

		const ancestor = button.closest('dialog.damena-mm-dialog[open]');
		if (ancestor) {
			return ancestor;
		}

		return document.querySelector('dialog.damena-mm-dialog[open]');
	}

	/**
	 * Open a mobile menu dialog cleanly.
	 *
	 * @param {HTMLDialogElement} dialog Target dialog element.
	 * @param {HTMLElement|null} invoker Triggering open button.
	 */
	function openDialog(dialog, invoker) {
		if (!dialog) {
			return;
		}

		if (dialog._damenaCloseTimer) {
			window.clearTimeout(dialog._damenaCloseTimer);
			dialog._damenaCloseTimer = null;
		}

		dialog.classList.remove('is-closing');
		dialog._damenaLastInvoker = invoker || null;

		const stacking = dialog.getAttribute('data-stacking') || 'top-layer';
		if (!dialog.hasAttribute('open')) {
			if (stacking === 'top-layer' && typeof dialog.showModal === 'function') {
				dialog.showModal();
			} else if (typeof dialog.show === 'function') {
				dialog.show();
			} else {
				dialog.setAttribute('open', '');
			}
		}

		syncTriggerExpanded(dialog, true);

		// Ensure animated or lazy Elementor elements inside the template display cleanly on open.
		dialog.querySelectorAll('.damena-mm-template-content .elementor-invisible').forEach(function (el) {
			el.classList.remove('elementor-invisible');
		});

		window.requestAnimationFrame(function () {
			window.requestAnimationFrame(function () {
				dialog.classList.add('is-open');
				window.dispatchEvent(new Event('resize'));
			});
		});
	}

	/**
	 * Finalize closing the dialog element and restoring trigger focus.
	 *
	 * @param {HTMLDialogElement} dialog Target dialog.
	 */
	function finalizeDialogClose(dialog) {
		if (dialog._damenaCloseTimer) {
			window.clearTimeout(dialog._damenaCloseTimer);
			dialog._damenaCloseTimer = null;
		}

		dialog.classList.remove('is-open', 'is-closing');

		if (dialog.hasAttribute('open')) {
			if (typeof dialog.close === 'function') {
				dialog.close();
			} else {
				dialog.removeAttribute('open');
				syncTriggerExpanded(dialog, false);
			}
		} else {
			syncTriggerExpanded(dialog, false);
		}
	}

	/**
	 * Close a mobile menu dialog with transition support.
	 *
	 * @param {HTMLDialogElement} dialog Target dialog element.
	 */
	function closeDialog(dialog) {
		if (!dialog || !dialog.hasAttribute('open')) {
			return;
		}

		if (dialog.classList.contains('is-closing')) {
			return;
		}

		const reduceMotion =
			window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		const panel = dialog.querySelector('.damena-mm-panel');

		dialog.classList.remove('is-open');
		dialog.classList.add('is-closing');

		if (reduceMotion || !panel) {
			finalizeDialogClose(dialog);
			return;
		}

		const onTransitionEnd = function (e) {
			if (e.target !== panel) {
				return;
			}
			panel.removeEventListener('transitionend', onTransitionEnd);
			finalizeDialogClose(dialog);
		};

		panel.addEventListener('transitionend', onTransitionEnd);
		dialog._damenaCloseTimer = window.setTimeout(function () {
			panel.removeEventListener('transitionend', onTransitionEnd);
			finalizeDialogClose(dialog);
		}, CLOSE_FALLBACK_MS);
	}

	/**
	 * Test whether pointer coordinates are outside the drawer panel box.
	 *
	 * @param {Event} event Pointer/click event.
	 * @param {HTMLElement} panel Panel container.
	 * @return {boolean}
	 */
	function isOutsidePanel(event, panel) {
		if (!panel || typeof event.clientX !== 'number') {
			return false;
		}
		if (panel.contains(event.target)) {
			return false;
		}
		const rect = panel.getBoundingClientRect();
		return (
			event.clientX < rect.left ||
			event.clientX > rect.right ||
			event.clientY < rect.top ||
			event.clientY > rect.bottom
		);
	}

	/**
	 * Bind lifecycle listeners on a single dialog element.
	 *
	 * @param {HTMLDialogElement} dialog Target dialog.
	 */
	function bindDialogLifecycle(dialog) {
		if (!dialog || dialog._damenaMmBound) {
			return;
		}
		dialog._damenaMmBound = true;

		const panel = dialog.querySelector('.damena-mm-panel');
		let pressedOutside = false;

		dialog.addEventListener('close', function () {
			if (dialog._damenaCloseTimer) {
				window.clearTimeout(dialog._damenaCloseTimer);
				dialog._damenaCloseTimer = null;
			}
			dialog.classList.remove('is-open', 'is-closing');
			syncTriggerExpanded(dialog, false);

			const invoker = dialog._damenaLastInvoker;
			dialog._damenaLastInvoker = null;
			if (invoker && invoker.isConnected && invoker.offsetParent !== null) {
				invoker.focus({ preventScroll: true });
			}
		});

		dialog.addEventListener('cancel', function (e) {
			if (e.cancelable) {
				e.preventDefault();
				closeDialog(dialog);
			}
		});

		dialog.addEventListener('pointerdown', function (e) {
			if (dialog.getAttribute('data-close-backdrop') !== 'yes') {
				pressedOutside = false;
				return;
			}
			pressedOutside = isOutsidePanel(e, panel);
		});

		dialog.addEventListener('pointerup', function (e) {
			if (dialog.getAttribute('data-close-backdrop') !== 'yes') {
				return;
			}
			if (pressedOutside && isOutsidePanel(e, panel)) {
				pressedOutside = false;
				closeDialog(dialog);
			}
			pressedOutside = false;
		});

		// Fallback for environments dispatching click without pointer events on backdrop
		dialog.addEventListener('click', function (e) {
			if (dialog.getAttribute('data-close-backdrop') !== 'yes') {
				return;
			}
			if (e.target === dialog && isOutsidePanel(e, panel)) {
				closeDialog(dialog);
			}
		});

		if (panel) {
			panel.addEventListener('click', function (e) {
				if (dialog.getAttribute('data-close-anchor') !== 'yes') {
					return;
				}
				const link = e.target.closest('a[href]');
				if (!link) {
					return;
				}
				const href = link.getAttribute('href') || '';
				if (!href || href === '#' || href.indexOf('javascript:') === 0) {
					return;
				}
				try {
					const url = new URL(link.href, window.location.href);
					if (
						url.origin === window.location.origin &&
						url.pathname === window.location.pathname &&
						url.hash
					) {
						closeDialog(dialog);
					}
				} catch (err) {
					// Ignore malformed URLs.
				}
			});
		}
	}

	/**
	 * Initialize Mobile Menu widgets inside a container or document.
	 * Portals real dialogs to document.body outside Elementor Sticky wrappers.
	 *
	 * @param {jQuery} $scope Container scope.
	 */
	function initMobileMenu($scope) {
		const isEditMode = Boolean(
			window.elementorFrontend &&
			window.elementorFrontend.isEditMode &&
			window.elementorFrontend.isEditMode()
		);

		$scope.find('.damena-mm-open-wrap').each(function () {
			const wrap = this;

			if (wrap.closest('.elementor-sticky__spacer')) {
				wrap.setAttribute('data-damena-mm-spacer', 'true');
				const clonedDialog = wrap.querySelector('dialog.damena-mm-dialog');
				if (clonedDialog) {
					clonedDialog.remove();
				}
				return;
			}

			const dialog = wrap.querySelector('dialog.damena-mm-dialog');
			if (!dialog) {
				return;
			}

			if (!isEditMode && dialog.parentNode !== document.body) {
				const uid = dialog.getAttribute('data-dialog-uid');
				if (uid) {
					document
						.querySelectorAll('body > dialog.damena-mm-dialog[data-dialog-uid="' + CSS.escape(uid) + '"]')
						.forEach(function (stale) {
							if (stale !== dialog) {
								stale.remove();
							}
						});
				}
				document.body.appendChild(dialog);
			}

			bindDialogLifecycle(dialog);
		});

		// Bind delegated Open / Close handlers idempotently so sticky clones and
		// dynamically rendered template buttons work reliably on real touch devices.
		$(document)
			.off('click.damenaMobileMenu')
			.on('click.damenaMobileMenu', '[data-damena-mm-open]', function (e) {
				if (isEditMode) {
					return;
				}
				e.preventDefault();
				e.stopPropagation();

				const button = this;
				const dialog = resolveDialogForOpenButton(button);
				if (!dialog) {
					return;
				}

				if (dialog.hasAttribute('open')) {
					closeDialog(dialog);
				} else {
					openDialog(dialog, button);
				}
			})
			.on('click.damenaMobileMenu', '[data-damena-mm-close]', function (e) {
				if (isEditMode) {
					return;
				}
				e.preventDefault();
				e.stopPropagation();

				const dialog = resolveDialogForCloseButton(this);
				if (dialog) {
					closeDialog(dialog);
				}
			});
	}

	$(function () {
		initMobileMenu($(document));
	});

	$(window).on('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/damena-mobile-menu.default',
				function ($scope) {
					initMobileMenu($scope);
				}
			);
			window.elementorFrontend.hooks.addAction(
				'frontend/element_ready/damena-mobile-menu-close.default',
				function ($scope) {
					initMobileMenu($scope);
				}
			);
		}
	});
})(jQuery);
