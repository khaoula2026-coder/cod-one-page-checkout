document.addEventListener( 'DOMContentLoaded', function () {
	const tabs       = document.querySelectorAll( '.cod-opc-nav-btn' );
	const panels     = document.querySelectorAll( '.cod-opc-tab-panel' );
	const titleEl    = document.getElementById( 'cod-opc-current-title' );
	const mainHeader = document.getElementById( 'cod-opc-main-header' );
	const toastEl    = document.getElementById( 'cod-opc-toast' );

	let ordersChartInstance  = null;
	let revenueChartInstance = null;
	let toastTimer           = null;

	function showToast( message, isError ) {
		if ( ! toastEl || ! message ) {
			return;
		}
		clearTimeout( toastTimer );
		toastEl.textContent = message;
		toastEl.classList.toggle( 'is-error', Boolean( isError ) );
		toastEl.hidden = false;

		toastTimer = setTimeout( function () {
			toastEl.hidden = true;
		}, 3200 );
	}

	function getCurrentSectionSlug() {
		const currentActive = document.querySelector( '.cod-opc-nav-btn.is-active' );
		return currentActive ? currentActive.getAttribute( 'data-section' ) : '';
	}

	function syncHeaderForSection( sectionSlug ) {
		if ( ! mainHeader ) {
			return;
		}
		mainHeader.classList.toggle( 'is-analytics', sectionSlug === 'analytics' );
		mainHeader.classList.toggle( 'is-form-builder', sectionSlug === 'form-builder' );
	}

	syncHeaderForSection( getCurrentSectionSlug() );

	// Tab switching
	tabs.forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			const targetId    = tab.getAttribute( 'data-target' );
			const nextTitle   = tab.getAttribute( 'data-title' );
			const sectionSlug = tab.getAttribute( 'data-section' );

			tabs.forEach( function ( item ) {
				const isSelected = item === tab;
				item.classList.toggle( 'is-active', isSelected );
				item.setAttribute( 'aria-selected', isSelected ? 'true' : 'false' );
			} );

			panels.forEach( function ( panel ) {
				const isMatch = panel.id === targetId;
				panel.classList.toggle( 'is-active', isMatch );
				panel.hidden = ! isMatch;
			} );

			if ( titleEl && nextTitle ) {
				titleEl.textContent = nextTitle;
			}

			syncHeaderForSection( sectionSlug );
		} );
	} );

	// Charts
	function renderCharts( chartsPayload ) {
		if ( typeof Chart === 'undefined' || ! chartsPayload ) {
			return;
		}

		const labels  = chartsPayload.labels || [];
		const orders  = chartsPayload.orders || [];
		const revenue = chartsPayload.revenue || [];

		const ordersCanvas  = document.getElementById( 'cod-daily-orders-chart' );
		const revenueCanvas = document.getElementById( 'cod-daily-revenue-chart' );

		if ( ordersCanvas ) {
			if ( ordersChartInstance ) {
				ordersChartInstance.destroy();
			}
			ordersChartInstance = new Chart( ordersCanvas.getContext( '2d' ), {
				type: 'line',
				data: {
					labels: labels,
					datasets: [
						{
							label: ( window.codOpcPanelData && window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.orders ) || 'Orders',
							data: orders,
							borderColor: '#4f46e5',
							backgroundColor: 'rgba(79, 70, 229, 0.08)',
							borderWidth: 2,
							pointRadius: 2,
							fill: true,
							tension: 0.25,
						},
					],
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { display: false } },
					scales: {
						y: { beginAtZero: true, ticks: { precision: 0 } },
						x: { grid: { display: false } },
					},
				},
			} );
		}

		if ( revenueCanvas ) {
			if ( revenueChartInstance ) {
				revenueChartInstance.destroy();
			}
			revenueChartInstance = new Chart( revenueCanvas.getContext( '2d' ), {
				type: 'line',
				data: {
					labels: labels,
					datasets: [
						{
							label: ( window.codOpcPanelData && window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.revenue ) || 'Revenue',
							data: revenue,
							borderColor: '#10b981',
							backgroundColor: 'rgba(16, 185, 129, 0.08)',
							borderWidth: 2,
							pointRadius: 2,
							fill: true,
							tension: 0.25,
						},
					],
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { display: false } },
					scales: {
						y: { beginAtZero: true },
						x: { grid: { display: false } },
					},
				},
			} );
		}
	}

	function escapeHtml( str ) {
		const div = document.createElement( 'div' );
		div.textContent = str == null ? '' : String( str );
		return div.innerHTML;
	}

	function updateAnalyticsUI( payload ) {
		if ( ! payload ) {
			return;
		}

		if ( payload.kpis ) {
			Object.keys( payload.kpis ).forEach( function ( key ) {
				const el = document.querySelector( '[data-kpi="' + key + '"]' );
				if ( el ) {
					el.innerHTML = payload.kpis[ key ];
				}
			} );
		}

		if ( payload.charts ) {
			renderCharts( payload.charts );
		}

		const tbody = document.querySelector( '#cod-recent-orders-table tbody' );
		if ( tbody && Array.isArray( payload.recent_orders ) ) {
			if ( payload.recent_orders.length === 0 ) {
				tbody.innerHTML = '<tr><td colspan="6" class="cod-empty-cell">No orders found yet.</td></tr>';
			} else {
				tbody.innerHTML = payload.recent_orders
					.map( function ( row ) {
						const safeStatus = String( row.status || '' ).replace( /[^a-zA-Z0-9_-]/g, '' );
						return (
							'<tr>' +
							'<td><a href="' + escapeHtml( row.edit_url ) + '">' + escapeHtml( row.number ) + '</a></td>' +
							'<td>' + escapeHtml( row.customer ) + '</td>' +
							'<td>' + escapeHtml( row.items ) + '</td>' +
							'<td>' + row.total_html + '</td>' +
							'<td><span class="cod-status-badge is-' + safeStatus + '">' + escapeHtml( row.status_name ) + '</span></td>' +
							'<td>' + escapeHtml( row.date ) + '</td>' +
							'</tr>'
						);
					} )
					.join( '' );
			}
		}

		const topList = document.getElementById( 'cod-top-products-list' );
		if ( topList && Array.isArray( payload.top_products ) ) {
			if ( payload.top_products.length === 0 ) {
				topList.innerHTML = '<li class="cod-empty-item">No product sales in the last 30 days.</li>';
			} else {
				topList.innerHTML = payload.top_products
					.map( function ( prod, idx ) {
						return (
							'<li class="cod-top-product-item">' +
							'<span class="cod-rank-badge">' + ( idx + 1 ) + '</span>' +
							'<span class="cod-product-name">' + escapeHtml( prod.name ) + '</span>' +
							'<span class="cod-sold-badge">' + escapeHtml( String( prod.sold ) ) + ' sold</span>' +
							'</li>'
						);
					} )
					.join( '' );
			}
		}
	}

	if ( window.codOpcPanelData && window.codOpcPanelData.analytics ) {
		renderCharts( window.codOpcPanelData.analytics.charts );
	}

	// Analytics Refresh AJAX
	const refreshBtn = document.getElementById( 'cod-opc-refresh-analytics' );
	if ( refreshBtn && window.codOpcPanelData && window.codOpcPanelData.actions ) {
		refreshBtn.addEventListener( 'click', function () {
			if ( refreshBtn.classList.contains( 'is-loading' ) ) {
				return;
			}
			refreshBtn.classList.add( 'is-loading' );

			const body = new URLSearchParams();
			body.append( 'action', window.codOpcPanelData.actions.analytics );
			body.append( 'nonce', window.codOpcPanelData.nonce );

			fetch( window.codOpcPanelData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( resp ) {
					if ( resp && resp.success && resp.data ) {
						updateAnalyticsUI( resp.data );
					}
				} )
				.finally( function () {
					refreshBtn.classList.remove( 'is-loading' );
				} );
		} );
	}

	// Form Builder: Display Type selection
	const typeCards = document.querySelectorAll( '.cod-fb-type-card' );
	typeCards.forEach( function ( card ) {
		card.addEventListener( 'click', function () {
			typeCards.forEach( function ( c ) { c.classList.remove( 'is-selected' ); } );
			card.classList.add( 'is-selected' );
		} );
	} );

	// Form Builder: Accordion edit toggle
	document.querySelectorAll( '.cod-fb-edit-btn' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			const card = btn.closest( '.cod-fb-field-card' );
			if ( ! card ) {
				return;
			}
			const editor = card.querySelector( '.cod-fb-field-editor' );
			if ( ! editor ) {
				return;
			}
			const isExpanded = btn.getAttribute( 'aria-expanded' ) === 'true';
			btn.setAttribute( 'aria-expanded', isExpanded ? 'false' : 'true' );
			editor.hidden = isExpanded;
		} );
	} );

	// Form Builder: Drag & Drop
	const fieldsList = document.getElementById( 'cod-fb-fields-list' );
	let draggedCard = null;

	if ( fieldsList ) {
		fieldsList.querySelectorAll( '.cod-fb-field-card' ).forEach( function ( card ) {
			card.addEventListener( 'dragstart', function () {
				draggedCard = card;
				card.classList.add( 'is-dragging' );
			} );

			card.addEventListener( 'dragend', function () {
				if ( draggedCard ) {
					draggedCard.classList.remove( 'is-dragging' );
				}
				draggedCard = null;
				fieldsList.querySelectorAll( '.cod-fb-field-card' ).forEach( function ( item ) {
					item.classList.remove( 'is-drag-over' );
				} );
			} );

			card.addEventListener( 'dragover', function ( e ) {
				e.preventDefault();
				if ( ! draggedCard || draggedCard === card ) {
					return;
				}
				card.classList.add( 'is-drag-over' );
			} );

			card.addEventListener( 'dragleave', function () {
				card.classList.remove( 'is-drag-over' );
			} );

			card.addEventListener( 'drop', function ( e ) {
				e.preventDefault();
				card.classList.remove( 'is-drag-over' );
				if ( ! draggedCard || draggedCard === card ) {
					return;
				}
				const rect = card.getBoundingClientRect();
				const insertAfter = ( e.clientY - rect.top ) > ( rect.height / 2 );
				if ( insertAfter ) {
					card.parentNode.insertBefore( draggedCard, card.nextSibling );
				} else {
					card.parentNode.insertBefore( draggedCard, card );
				}
			} );
		} );
	}

	function collectFormBuilderPayload() {
		const selectedTypeCard = document.querySelector( '.cod-fb-type-card.is-selected' );
		const displayType = selectedTypeCard ? selectedTypeCard.getAttribute( 'data-display-type' ) : 'popup';

		const fieldsPayload = [];
		if ( fieldsList ) {
			fieldsList.querySelectorAll( '.cod-fb-field-card' ).forEach( function ( card ) {
				const id = card.getAttribute( 'data-field-id' );
				if ( ! id ) {
					return;
				}

				const enabledInput   = card.querySelector( '.cod-fb-toggle-input' );
				const showLabelInput = card.querySelector( '.cod-fb-show-label-input' );

				const getProp = function ( prop ) {
					const input = card.querySelector( '[data-prop="' + prop + '"]' );
					return input ? input.value : '';
				};

				fieldsPayload.push( {
					id: id,
					enabled: enabledInput ? enabledInput.checked : true,
					label_en: getProp( 'label_en' ),
					label_ar: getProp( 'label_ar' ),
					placeholder_en: getProp( 'placeholder_en' ),
					placeholder_ar: getProp( 'placeholder_ar' ),
					show_label: showLabelInput ? showLabelInput.checked : true,
				} );
			} );
		}

		return {
			display_type: displayType,
			fields: fieldsPayload,
		};
	}

	function applyFormBuilderState( settings ) {
		if ( ! settings ) {
			return;
		}

		const targetType = settings.display_type || 'popup';
		typeCards.forEach( function ( card ) {
			card.classList.toggle( 'is-selected', card.getAttribute( 'data-display-type' ) === targetType );
		} );

		if ( fieldsList && Array.isArray( settings.fields ) ) {
			const cardMap = {};
			fieldsList.querySelectorAll( '.cod-fb-field-card' ).forEach( function ( card ) {
				cardMap[ card.getAttribute( 'data-field-id' ) ] = card;
			} );

			settings.fields.forEach( function ( fData ) {
				const card = cardMap[ fData.id ];
				if ( ! card ) {
					return;
				}

				const enabledInput = card.querySelector( '.cod-fb-toggle-input' );
				if ( enabledInput ) {
					enabledInput.checked = Boolean( fData.enabled );
				}

				const showLabelInput = card.querySelector( '.cod-fb-show-label-input' );
				if ( showLabelInput ) {
					showLabelInput.checked = Boolean( fData.show_label );
				}

				[ 'label_en', 'label_ar', 'placeholder_en', 'placeholder_ar' ].forEach( function ( prop ) {
					const input = card.querySelector( '[data-prop="' + prop + '"]' );
					if ( input && typeof fData[ prop ] === 'string' ) {
						input.value = fData[ prop ];
					}
				} );

				fieldsList.appendChild( card );
			} );
		}
	}

	function collectSettingsPayload() {
		const payload = {};
		const settingsApp = document.getElementById( 'cod-settings-app' );
		if ( ! settingsApp ) {
			return payload;
		}

		settingsApp.querySelectorAll( '[data-setting]' ).forEach( function ( el ) {
			const key = el.getAttribute( 'data-setting' );
			if ( ! key ) {
				return;
			}
			if ( el.type === 'checkbox' ) {
				payload[ key ] = el.checked;
			} else {
				payload[ key ] = el.value;
			}
		} );

		return payload;
	}

	function applySettingsState( settings ) {
		const settingsApp = document.getElementById( 'cod-settings-app' );
		if ( ! settingsApp || ! settings ) {
			return;
		}

		settingsApp.querySelectorAll( '[data-setting]' ).forEach( function ( el ) {
			const key = el.getAttribute( 'data-setting' );
			if ( ! key || ! Object.prototype.hasOwnProperty.call( settings, key ) ) {
				return;
			}
			const val = settings[ key ];
			if ( el.type === 'checkbox' ) {
				el.checked = Boolean( val );
			} else {
				el.value = val == null ? '' : String( val );
			}
		} );
	}

	// Global Save Changes (Form Builder & Settings)
	const globalSaveBtn = document.getElementById( 'cod-opc-global-save' );
	if ( globalSaveBtn && window.codOpcPanelData && window.codOpcPanelData.actions ) {
		globalSaveBtn.addEventListener( 'click', function () {
			const currentSection = getCurrentSectionSlug();
			if ( currentSection !== 'form-builder' && currentSection !== 'settings' ) {
				return;
			}

			const isSettings = currentSection === 'settings';
			const actionName = isSettings
				? window.codOpcPanelData.actions.saveSettings
				: window.codOpcPanelData.actions.saveForm;
			if ( ! actionName ) {
				return;
			}

			const payloadObj = isSettings ? collectSettingsPayload() : collectFormBuilderPayload();
			const defaultErr = isSettings
				? ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.settingsSaveError ) || 'Could not save settings.'
				: ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.saveError ) || 'Could not save Form Builder settings.';
			const defaultOk  = isSettings
				? ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.settingsSaved ) || 'Settings saved.'
				: ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.saved ) || 'Form Builder changes saved.';

			globalSaveBtn.disabled = true;
			const body = new URLSearchParams();
			body.append( 'action', actionName );
			body.append( 'nonce', window.codOpcPanelData.nonce );
			body.append( 'payload', JSON.stringify( payloadObj ) );

			fetch( window.codOpcPanelData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( resp ) {
					if ( resp && resp.success ) {
						if ( resp.data && resp.data.settings ) {
							if ( isSettings ) {
								applySettingsState( resp.data.settings );
							} else {
								applyFormBuilderState( resp.data.settings );
							}
						}
						showToast( ( resp.data && resp.data.message ) || defaultOk, false );
					} else {
						showToast( ( resp && resp.data && resp.data.message ) || defaultErr, true );
					}
				} )
				.catch( function () {
					showToast( defaultErr, true );
				} )
				.finally( function () {
					globalSaveBtn.disabled = false;
				} );
		} );
	}

	// Global Reset (Form Builder & Settings)
	const globalResetBtn = document.getElementById( 'cod-opc-global-reset' );
	if ( globalResetBtn && window.codOpcPanelData && window.codOpcPanelData.actions ) {
		globalResetBtn.addEventListener( 'click', function () {
			const currentSection = getCurrentSectionSlug();
			if ( currentSection !== 'form-builder' && currentSection !== 'settings' ) {
				return;
			}

			const isSettings  = currentSection === 'settings';
			const actionName  = isSettings
				? window.codOpcPanelData.actions.resetSettings
				: window.codOpcPanelData.actions.resetForm;
			if ( ! actionName ) {
				return;
			}

			const confirmText = isSettings
				? ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.confirmResetSettings ) || 'Reset all checkout settings to default values?'
				: ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.confirmReset ) || 'Reset Form Builder fields and display type to default values?';
			const defaultOk   = isSettings
				? ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.settingsResetDone ) || 'Settings reset to defaults.'
				: ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.resetDone ) || 'Form Builder reset to defaults.';

			if ( ! window.confirm( confirmText ) ) {
				return;
			}

			globalResetBtn.disabled = true;
			const body = new URLSearchParams();
			body.append( 'action', actionName );
			body.append( 'nonce', window.codOpcPanelData.nonce );

			fetch( window.codOpcPanelData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( resp ) {
					if ( resp && resp.success && resp.data && resp.data.settings ) {
						if ( isSettings ) {
							applySettingsState( resp.data.settings );
						} else {
							applyFormBuilderState( resp.data.settings );
						}
						showToast( resp.data.message || defaultOk, false );
					}
				} )
				.finally( function () {
					globalResetBtn.disabled = false;
				} );
		} );
	}

	// Brand Aesthetics: Color pickers, Auto BG, and Quick Palettes
	const brandApp      = document.getElementById( 'cod-brand-aesthetics-app' );
	const primaryPicker = document.getElementById( 'cod-ba-primary-picker' );
	const primarySwatch = document.getElementById( 'cod-ba-primary-swatch' );
	const primaryHex    = document.getElementById( 'cod-ba-primary-hex' );
	const bgPicker      = document.getElementById( 'cod-ba-bg-picker' );
	const bgSwatch      = document.getElementById( 'cod-ba-bg-swatch' );
	const clearBgBtn    = document.getElementById( 'cod-ba-clear-bg' );
	const paletteCards  = document.querySelectorAll( '.cod-ba-palette-card' );

	let currentFormBgValue = ( window.codOpcPanelData && window.codOpcPanelData.brandAesthetics && typeof window.codOpcPanelData.brandAesthetics.form_bg_color === 'string' )
		? window.codOpcPanelData.brandAesthetics.form_bg_color
		: '';

	function syncPaletteSelection( paletteKey ) {
		if ( brandApp ) {
			brandApp.setAttribute( 'data-palette-key', paletteKey || '' );
		}
		paletteCards.forEach( function ( card ) {
			const isMatch = paletteKey && card.getAttribute( 'data-palette-key' ) === paletteKey;
			card.classList.toggle( 'is-selected', Boolean( isMatch ) );
		} );
	}

	function updateColorUI( primaryVal, bgVal, paletteKey ) {
		const cleanPrimary = ( primaryVal || '#e11d63' ).toLowerCase();
		if ( primaryPicker ) {
			primaryPicker.value = cleanPrimary;
		}
		if ( primarySwatch ) {
			primarySwatch.style.backgroundColor = cleanPrimary;
		}
		if ( primaryHex ) {
			primaryHex.textContent = cleanPrimary.toUpperCase();
		}

		currentFormBgValue = bgVal ? String( bgVal ).toLowerCase() : '';
		if ( bgPicker && currentFormBgValue ) {
			bgPicker.value = currentFormBgValue;
		}
		if ( bgSwatch ) {
			bgSwatch.style.backgroundColor = currentFormBgValue || '#ffffff';
		}

		if ( typeof paletteKey !== 'undefined' ) {
			syncPaletteSelection( paletteKey );
		}
	}

	if ( primaryPicker ) {
		primaryPicker.addEventListener( 'input', function () {
			updateColorUI( primaryPicker.value, currentFormBgValue, '' );
		} );
	}

	if ( bgPicker ) {
		bgPicker.addEventListener( 'input', function () {
			updateColorUI( primaryPicker ? primaryPicker.value : '#e11d63', bgPicker.value, '' );
		} );
	}

	if ( clearBgBtn ) {
		clearBgBtn.addEventListener( 'click', function () {
			updateColorUI( primaryPicker ? primaryPicker.value : '#e11d63', '', '' );
		} );
	}

	paletteCards.forEach( function ( card ) {
		card.addEventListener( 'click', function () {
			const pKey    = card.getAttribute( 'data-palette-key' ) || '';
			const pColor  = card.getAttribute( 'data-primary' ) || '#e11d63';
			const pFormBg = card.getAttribute( 'data-form-bg' ) || '';
			updateColorUI( pColor, pFormBg, pKey );
		} );
	} );

	function collectBrandPayload() {
		return {
			primary_color: primaryPicker ? primaryPicker.value : '#e11d63',
			form_bg_color: currentFormBgValue,
			palette_key: brandApp ? ( brandApp.getAttribute( 'data-palette-key' ) || '' ) : '',
		};
	}

	function applyBrandState( settings ) {
		if ( ! settings ) {
			return;
		}
		updateColorUI(
			settings.primary_color || '#e11d63',
			settings.form_bg_color || '',
			settings.palette_key || ''
		);
	}

	const brandSaveBtn = document.getElementById( 'cod-opc-global-save' );
	if ( brandSaveBtn && window.codOpcPanelData && window.codOpcPanelData.actions && window.codOpcPanelData.actions.saveBrand ) {
		brandSaveBtn.addEventListener( 'click', function () {
			if ( getCurrentSectionSlug() !== 'brand-aesthetics' ) {
				return;
			}

			brandSaveBtn.disabled = true;
			const body = new URLSearchParams();
			body.append( 'action', window.codOpcPanelData.actions.saveBrand );
			body.append( 'nonce', window.codOpcPanelData.nonce );
			body.append( 'payload', JSON.stringify( collectBrandPayload() ) );

			fetch( window.codOpcPanelData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( resp ) {
					if ( resp && resp.success ) {
						if ( resp.data && resp.data.settings ) {
							applyBrandState( resp.data.settings );
						}
						if ( typeof showToast === 'function' ) {
							showToast( ( resp.data && resp.data.message ) || ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.brandSaved ) || 'Brand Aesthetics saved.', false );
						}
					} else if ( typeof showToast === 'function' ) {
						showToast( ( resp && resp.data && resp.data.message ) || ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.brandSaveError ) || 'Could not save Brand Aesthetics.', true );
					}
				} )
				.catch( function () {
					if ( typeof showToast === 'function' ) {
						showToast( ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.brandSaveError ) || 'Could not save Brand Aesthetics.', true );
					}
				} )
				.finally( function () {
					brandSaveBtn.disabled = false;
				} );
		} );
	}

	const brandResetBtn = document.getElementById( 'cod-opc-global-reset' );
	if ( brandResetBtn && window.codOpcPanelData && window.codOpcPanelData.actions && window.codOpcPanelData.actions.resetBrand ) {
		brandResetBtn.addEventListener( 'click', function () {
			if ( getCurrentSectionSlug() !== 'brand-aesthetics' ) {
				return;
			}

			const confirmMsg = ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.confirmResetBrand ) || 'Reset brand colors and palette to default values?';
			if ( ! window.confirm( confirmMsg ) ) {
				return;
			}

			brandResetBtn.disabled = true;
			const body = new URLSearchParams();
			body.append( 'action', window.codOpcPanelData.actions.resetBrand );
			body.append( 'nonce', window.codOpcPanelData.nonce );

			fetch( window.codOpcPanelData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( resp ) {
					if ( resp && resp.success && resp.data && resp.data.settings ) {
						applyBrandState( resp.data.settings );
						if ( typeof showToast === 'function' ) {
							showToast( resp.data.message || ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.brandResetDone ) || 'Brand Aesthetics reset to defaults.', false );
						}
					}
				} )
				.finally( function () {
					brandResetBtn.disabled = false;
				} );
		} );
	}

// Sheet Integration: Copy Script & Save
	const sheetEnabledEl = document.getElementById( 'cod-sh-enabled' );
	const sheetUrlEl     = document.getElementById( 'cod-sh-webhook-url' );
	const copyScriptBtn  = document.getElementById( 'cod-sh-copy-script' );
	const scriptCodeEl   = document.getElementById( 'cod-sh-script-content' );

	if ( copyScriptBtn && scriptCodeEl ) {
		copyScriptBtn.addEventListener( 'click', function () {
			const textToCopy = scriptCodeEl.textContent || '';
			const copiedText = ( window.codOpcPanelData && window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.copiedScript ) || 'Script copied!';
			const defaultText = ( window.codOpcPanelData && window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.copyScript ) || 'Copy Script';
			const labelSpan = copyScriptBtn.querySelector( 'span:last-child' );

			const onCopied = function () {
				if ( labelSpan ) {
					labelSpan.textContent = copiedText;
				}
				if ( typeof showToast === 'function' ) {
					showToast( copiedText, false );
				}
				setTimeout( function () {
					if ( labelSpan ) {
						labelSpan.textContent = defaultText;
					}
				}, 1800 );
			};

			if ( navigator.clipboard && typeof navigator.clipboard.writeText === 'function' ) {
				navigator.clipboard.writeText( textToCopy ).then( onCopied ).catch( function () {
					const tempArea = document.createElement( 'textarea' );
					tempArea.value = textToCopy;
					document.body.appendChild( tempArea );
					tempArea.select();
					document.execCommand( 'copy' );
					document.body.removeChild( tempArea );
					onCopied();
				} );
			} else {
				const tempArea = document.createElement( 'textarea' );
				tempArea.value = textToCopy;
				document.body.appendChild( tempArea );
				tempArea.select();
				document.execCommand( 'copy' );
				document.body.removeChild( tempArea );
				onCopied();
			}
		} );
	}

	function collectSheetPayload() {
		return {
			enabled: sheetEnabledEl ? sheetEnabledEl.checked : false,
			webhook_url: sheetUrlEl ? sheetUrlEl.value.trim() : '',
		};
	}

	function applySheetState( settings ) {
		if ( ! settings ) {
			return;
		}
		if ( sheetEnabledEl ) {
			sheetEnabledEl.checked = Boolean( settings.enabled );
		}
		if ( sheetUrlEl ) {
			sheetUrlEl.value = settings.webhook_url ? String( settings.webhook_url ) : '';
		}
	}

	const sheetSaveBtn = document.getElementById( 'cod-opc-global-save' );
	if ( sheetSaveBtn && window.codOpcPanelData && window.codOpcPanelData.actions && window.codOpcPanelData.actions.saveSheet ) {
		sheetSaveBtn.addEventListener( 'click', function () {
			if ( getCurrentSectionSlug() !== 'sheet-integration' ) {
				return;
			}

			sheetSaveBtn.disabled = true;
			const body = new URLSearchParams();
			body.append( 'action', window.codOpcPanelData.actions.saveSheet );
			body.append( 'nonce', window.codOpcPanelData.nonce );
			body.append( 'payload', JSON.stringify( collectSheetPayload() ) );

			fetch( window.codOpcPanelData.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
				.then( function ( res ) { return res.json(); } )
				.then( function ( resp ) {
					if ( resp && resp.success ) {
						if ( resp.data && resp.data.settings ) {
							applySheetState( resp.data.settings );
						}
						if ( typeof showToast === 'function' ) {
							showToast( ( resp.data && resp.data.message ) || ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.sheetSaved ) || 'Google Sheet settings saved.', false );
						}
					} else if ( typeof showToast === 'function' ) {
						showToast( ( resp && resp.data && resp.data.message ) || ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.sheetSaveError ) || 'Could not save Google Sheet settings.', true );
					}
				} )
				.catch( function () {
					if ( typeof showToast === 'function' ) {
						showToast( ( window.codOpcPanelData.i18n && window.codOpcPanelData.i18n.sheetSaveError ) || 'Could not save Google Sheet settings.', true );
					}
				} )
				.finally( function () {
					sheetSaveBtn.disabled = false;
				} );
		} );
	}	
} );