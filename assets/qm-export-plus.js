/**
 * QM Export Plus - Export functionality for Query Monitor panels.
 *
 * @package QM_Export_Plus
 */

( function() {
	'use strict';

	if ( typeof qmxData === 'undefined' ) {
		return;
	}

	var QMX = {

		/**
		 * Initialize the export functionality.
		 */
		init: function() {
			this.injectOffsetColumn();
			this.addExportButtons();
		},

		/**
		 * Inject the Offset column into DB Queries table via DOM manipulation.
		 */
		injectOffsetColumn: function() {
			var offsets = qmxData.queryOffsets;

			if ( ! offsets || Object.keys( offsets ).length === 0 ) {
				return;
			}

			// Find the main DB queries table (not errors or expensive).
			var dbQueriesPanel = document.getElementById( 'qm-db_queries' );

			if ( ! dbQueriesPanel ) {
				return;
			}

			var table = dbQueriesPanel.querySelector( 'table.qm-sortable' );

			if ( ! table ) {
				return;
			}

			// Add Offset header at the end (after Time column).
			var headerRow = table.querySelector( 'thead tr:last-child' );

			if ( ! headerRow ) {
				return;
			}

			// Create the offset header cell (not sortable).
			var offsetTh = document.createElement( 'th' );
			offsetTh.scope = 'col';
			offsetTh.className = 'qm-num';
			offsetTh.textContent = qmxData.i18n.offset || 'Offset';

			// Append at the end of header row.
			headerRow.appendChild( offsetTh );

			// Add offset cells to each data row.
			var tbody = table.querySelector( 'tbody' );

			if ( ! tbody ) {
				return;
			}

			var rows = tbody.querySelectorAll( 'tr' );

			rows.forEach( function( row ) {
				var rowNumCell = row.querySelector( 'th.qm-row-num' );

				if ( ! rowNumCell ) {
					return;
				}

				var rowNum = parseInt( rowNumCell.textContent.trim(), 10 );
				var offset = offsets[ rowNum ] || 0;
				var offsetMs = offset * 1000; // Convert to milliseconds.

				// Create the offset cell.
				var offsetTd = document.createElement( 'td' );
				offsetTd.className = 'qm-num qm-row-offset';
				offsetTd.textContent = offsetMs.toLocaleString( undefined, {
					minimumFractionDigits: 2,
					maximumFractionDigits: 2
				} );

				// Store offset as data attribute on the row for export.
				row.setAttribute( 'data-qm-offset', offset.toString() );

				// Append at the end of the row.
				row.appendChild( offsetTd );
			} );

			// Update the footer colspan.
			var tfoot = table.querySelector( 'tfoot' );

			if ( tfoot ) {
				var footerTd = tfoot.querySelector( 'td[colspan]' );

				if ( footerTd ) {
					var currentColspan = parseInt( footerTd.getAttribute( 'colspan' ), 10 );
					footerTd.setAttribute( 'colspan', currentColspan + 1 );
				}
			}

			// Update any warning row colspans in thead.
			var theadWarning = table.querySelector( 'thead tr:first-child th[colspan]' );

			if ( theadWarning ) {
				var warnColspan = parseInt( theadWarning.getAttribute( 'colspan' ), 10 );
				theadWarning.setAttribute( 'colspan', warnColspan + 1 );
			}
		},

		/**
		 * Add export buttons to the overview panel only.
		 */
		addExportButtons: function() {
			var self = this;

			// Only add to the overview panel.
			var overviewPanel = document.getElementById( 'qm-overview' );

			if ( ! overviewPanel ) {
				return;
			}

			// Find a good place to insert - after the first heading or section.
			var target = overviewPanel.querySelector( '.qm-boxed' );

			if ( ! target ) {
				return;
			}

			// Create export button container.
			var buttonContainer = document.createElement( 'div' );
			buttonContainer.className = 'qmx-export-buttons qmx-export-all';

			var jsonBtn = document.createElement( 'button' );
			jsonBtn.type = 'button';
			jsonBtn.className = 'qm-button qmx-export-json';
			jsonBtn.textContent = qmxData.i18n.exportJson;
			jsonBtn.addEventListener( 'click', function( e ) {
				e.preventDefault();
				self.exportAllJson();
			} );

			var htmlBtn = document.createElement( 'button' );
			htmlBtn.type = 'button';
			htmlBtn.className = 'qm-button qmx-export-html';
			htmlBtn.textContent = qmxData.i18n.exportHtml;
			htmlBtn.addEventListener( 'click', function( e ) {
				e.preventDefault();
				self.exportAllHtml();
			} );

			buttonContainer.appendChild( jsonBtn );
			buttonContainer.appendChild( htmlBtn );

			// Insert at the beginning of the boxed content.
			target.insertBefore( buttonContainer, target.firstChild );
		},

		/**
		 * Export ALL panel data as JSON.
		 */
		exportAllJson: function() {
			var data = {
				metadata: {
					exportedAt: new Date().toISOString(),
					pageUrl: qmxData.pageUrl,
					wpVersion: qmxData.wpVersion,
					phpVersion: qmxData.phpVersion
				},
				panels: {}
			};

			// Get all panels.
			var panels = document.querySelectorAll( '#qm-panels .qm' );

			panels.forEach( function( panel ) {
				var panelId = panel.getAttribute( 'id' );

				if ( ! panelId ) {
					return;
				}

				var panelData = this.extractPanelData( panel );
				data.panels[ panelId ] = panelData;
			}.bind( this ) );

			var json = JSON.stringify( data, null, 2 );
			var filename = this.generateFilename( 'all-panels', 'json' );

			this.downloadFile( json, filename, 'application/json' );
		},

		/**
		 * Export ALL panels as HTML snapshot.
		 */
		exportAllHtml: function() {
			var html = this.generateFullHtmlSnapshot();
			var filename = this.generateFilename( 'all-panels', 'html' );

			this.downloadFile( html, filename, 'text/html' );
		},

		/**
		 * Extract structured data from a panel.
		 *
		 * @param {HTMLElement} panel The panel element.
		 * @return {Object} Extracted data.
		 */
		extractPanelData: function( panel ) {
			var panelName = panel.querySelector( 'caption h2, .qm-boxed h3, h2' );

			var data = {
				panelId: panel.getAttribute( 'id' ),
				panelName: panelName ? panelName.textContent.trim() : panel.getAttribute( 'id' ),
				tables: [],
				content: []
			};

			// Extract table data.
			var tables = panel.querySelectorAll( 'table' );
			tables.forEach( function( table ) {
				var tableData = {
					headers: [],
					rows: []
				};

				// Get headers.
				var headers = table.querySelectorAll( 'thead th' );
				headers.forEach( function( th ) {
					tableData.headers.push( th.textContent.trim() );
				} );

				// Get ALL rows (not just visible - export everything).
				var rows = table.querySelectorAll( 'tbody tr' );
				rows.forEach( function( tr ) {
					var row = {
						cells: [],
						attributes: {}
					};

					// Get cell content.
					var cells = tr.querySelectorAll( 'td, th' );
					cells.forEach( function( cell ) {
						row.cells.push( cell.textContent.trim() );
					} );

					// Get data attributes.
					Array.prototype.slice.call( tr.attributes ).forEach( function( attr ) {
						if ( attr.name.indexOf( 'data-qm' ) === 0 ) {
							row.attributes[ attr.name ] = attr.value;
						}
					} );

					tableData.rows.push( row );
				} );

				// Get footer totals if present.
				var footerCells = table.querySelectorAll( 'tfoot td' );
				if ( footerCells.length ) {
					tableData.footer = Array.prototype.slice.call( footerCells ).map( function( cell ) {
						return cell.textContent.trim();
					} );
				}

				if ( tableData.headers.length || tableData.rows.length ) {
					data.tables.push( tableData );
				}
			} );

			// Extract non-tabular content.
			var sections = panel.querySelectorAll( '.qm-boxed section, .qm-boxed > p' );
			sections.forEach( function( section ) {
				var heading = section.querySelector( 'h3' );
				var content = section.textContent.trim();
				if ( content ) {
					data.content.push( {
						heading: heading ? heading.textContent.trim() : '',
						content: content
					} );
				}
			} );

			return data;
		},

		/**
		 * Generate a full HTML snapshot of ALL panels.
		 *
		 * @return {string} HTML content.
		 */
		generateFullHtmlSnapshot: function() {
			var panels = document.querySelectorAll( '#qm-panels .qm' );

			// Build the HTML document.
			var html = '<!DOCTYPE html>\n';
			html += '<html lang="en">\n';
			html += '<head>\n';
			html += '<meta charset="UTF-8">\n';
			html += '<meta name="viewport" content="width=device-width, initial-scale=1.0">\n';
			html += '<title>Query Monitor Export - All Panels</title>\n';
			html += '<style>\n';
			html += this.getExportStyles();
			html += '</style>\n';
			html += '</head>\n';
			html += '<body>\n';

			// Metadata header.
			html += '<div class="qmx-metadata">\n';
			html += '<h1>Query Monitor Export</h1>\n';
			html += '<dl>\n';
			html += '<dt>Exported At</dt><dd>' + new Date().toISOString() + '</dd>\n';
			html += '<dt>Page URL</dt><dd>' + this.escapeHtml( qmxData.pageUrl ) + '</dd>\n';
			html += '<dt>WordPress Version</dt><dd>' + this.escapeHtml( qmxData.wpVersion ) + '</dd>\n';
			html += '<dt>PHP Version</dt><dd>' + this.escapeHtml( qmxData.phpVersion ) + '</dd>\n';
			html += '</dl>\n';
			html += '</div>\n';

			// Table of contents.
			html += '<nav class="qmx-toc">\n';
			html += '<h2>Panels</h2>\n';
			html += '<ul>\n';
			panels.forEach( function( panel ) {
				var panelId = panel.getAttribute( 'id' );
				var panelName = panel.querySelector( 'caption h2, .qm-boxed h3, h2' );
				var name = panelName ? panelName.textContent.trim() : panelId;
				html += '<li><a href="#export-' + panelId + '">' + this.escapeHtml( name ) + '</a></li>\n';
			}.bind( this ) );
			html += '</ul>\n';
			html += '</nav>\n';

			// Each panel's content.
			panels.forEach( function( panel ) {
				var panelId = panel.getAttribute( 'id' );
				var panelName = panel.querySelector( 'caption h2, .qm-boxed h3, h2' );
				var name = panelName ? panelName.textContent.trim() : panelId;

				// Clone the panel content.
				var clone = panel.cloneNode( true );

				// Remove export buttons from the clone.
				var exportBtns = clone.querySelectorAll( '.qmx-export-buttons' );
				exportBtns.forEach( function( btn ) {
					btn.parentNode.removeChild( btn );
				} );

				html += '<section class="qmx-panel" id="export-' + panelId + '">\n';
				html += '<h2 class="qmx-panel-title">' + this.escapeHtml( name ) + '</h2>\n';
				html += '<div class="qmx-panel-content">\n';
				html += clone.innerHTML;
				html += '</div>\n';
				html += '</section>\n';
			}.bind( this ) );

			html += '</body>\n';
			html += '</html>';

			return html;
		},

		/**
		 * Get CSS styles for the HTML export.
		 *
		 * @return {string} CSS styles.
		 */
		getExportStyles: function() {
			return [
				'* { box-sizing: border-box; }',
				'body {',
				'  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;',
				'  font-size: 13px;',
				'  line-height: 1.4;',
				'  color: #333;',
				'  background: #fff;',
				'  margin: 0;',
				'  padding: 20px;',
				'  max-width: 1400px;',
				'  margin: 0 auto;',
				'}',
				'.qmx-metadata {',
				'  background: #f5f5f5;',
				'  border: 1px solid #ddd;',
				'  border-radius: 4px;',
				'  padding: 15px 20px;',
				'  margin-bottom: 20px;',
				'}',
				'.qmx-metadata h1 {',
				'  margin: 0 0 10px;',
				'  font-size: 18px;',
				'}',
				'.qmx-metadata dl {',
				'  display: grid;',
				'  grid-template-columns: auto 1fr;',
				'  gap: 5px 15px;',
				'  margin: 0;',
				'}',
				'.qmx-metadata dt { font-weight: 600; }',
				'.qmx-metadata dd { margin: 0; word-break: break-all; }',
				'.qmx-toc {',
				'  background: #fafafa;',
				'  border: 1px solid #ddd;',
				'  border-radius: 4px;',
				'  padding: 15px 20px;',
				'  margin-bottom: 30px;',
				'}',
				'.qmx-toc h2 {',
				'  margin: 0 0 10px;',
				'  font-size: 14px;',
				'}',
				'.qmx-toc ul {',
				'  margin: 0;',
				'  padding: 0;',
				'  list-style: none;',
				'  column-count: 3;',
				'  column-gap: 20px;',
				'}',
				'.qmx-toc li { margin-bottom: 5px; }',
				'.qmx-toc a { color: #0073aa; text-decoration: none; }',
				'.qmx-toc a:hover { text-decoration: underline; }',
				'.qmx-panel {',
				'  margin-bottom: 40px;',
				'  border: 1px solid #ddd;',
				'  border-radius: 4px;',
				'  overflow: hidden;',
				'}',
				'.qmx-panel-title {',
				'  background: #23282d;',
				'  color: #fff;',
				'  margin: 0;',
				'  padding: 10px 15px;',
				'  font-size: 14px;',
				'}',
				'.qmx-panel-content {',
				'  padding: 15px;',
				'  overflow-x: auto;',
				'}',
				'table {',
				'  width: 100%;',
				'  border-collapse: collapse;',
				'  margin-bottom: 20px;',
				'  font-size: 12px;',
				'}',
				'th, td {',
				'  padding: 6px 10px;',
				'  text-align: left;',
				'  border: 1px solid #ddd;',
				'  vertical-align: top;',
				'}',
				'th { background: #f5f5f5; font-weight: 600; }',
				'tr:nth-child(even) { background: #fafafa; }',
				'code {',
				'  background: #f0f0f0;',
				'  padding: 2px 5px;',
				'  border-radius: 3px;',
				'  font-family: Consolas, Monaco, monospace;',
				'  font-size: 11px;',
				'  word-break: break-all;',
				'}',
				'.qm-warn { background: #fff3cd !important; }',
				'.qm-true { color: #28a745; }',
				'.qm-false { color: #dc3545; }',
				'.qm-num { text-align: right; }',
				'.qm-wrap { word-break: break-word; }',
				'.qm-toggled { display: none; }',
				'.qm-hide, [class*="qm-hide-"] { display: none; }',
				'ol { margin: 0; padding-left: 20px; }',
				'li { margin-bottom: 2px; }',
				'section { margin-bottom: 15px; }',
				'h3 { margin: 0 0 10px; font-size: 13px; }',
				'p { margin: 0 0 10px; }',
				'@media print {',
				'  .qmx-panel { page-break-inside: avoid; }',
				'  .qmx-toc { display: none; }',
				'}'
			].join( '\n' );
		},

		/**
		 * Generate a filename for the export.
		 *
		 * @param {string} suffix The filename suffix.
		 * @param {string} extension The file extension.
		 * @return {string} Filename.
		 */
		generateFilename: function( suffix, extension ) {
			var timestamp = new Date().toISOString().replace( /[:.]/g, '-' ).slice( 0, 19 );
			return 'qm-' + suffix + '-' + timestamp + '.' + extension;
		},

		/**
		 * Download a file via browser.
		 *
		 * @param {string} content File content.
		 * @param {string} filename Filename.
		 * @param {string} mimeType MIME type.
		 */
		downloadFile: function( content, filename, mimeType ) {
			var blob = new Blob( [ content ], { type: mimeType } );
			var url = URL.createObjectURL( blob );

			var link = document.createElement( 'a' );
			link.href = url;
			link.download = filename;
			link.style.display = 'none';

			document.body.appendChild( link );
			link.click();

			// Cleanup.
			setTimeout( function() {
				document.body.removeChild( link );
				URL.revokeObjectURL( url );
			}, 100 );
		},

		/**
		 * Escape HTML entities.
		 *
		 * @param {string} str String to escape.
		 * @return {string} Escaped string.
		 */
		escapeHtml: function( str ) {
			if ( ! str ) {
				return '';
			}
			var div = document.createElement( 'div' );
			div.textContent = str;
			return div.innerHTML;
		}
	};

	// Initialize when DOM is ready.
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function() {
			// Small delay to ensure QM has finished rendering.
			setTimeout( function() {
				QMX.init();
			}, 100 );
		} );
	} else {
		setTimeout( function() {
			QMX.init();
		}, 100 );
	}

} )();
