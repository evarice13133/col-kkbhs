.pv-palette { position: relative; display: inline-block; vertical-align: middle; font-family: Arial, Helvetica, sans-serif; }
.pv-btn-palette { list-style: none; background: #6c757d; color: #fff; }
.pv-palette .pv-btn-palette { display: inline-block; padding: 7px 18px; border: 0; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: bold; text-decoration: none; transition: opacity .2s; }
.pv-palette .pv-btn-palette:hover { opacity: .85; }
.pv-btn-palette::-webkit-details-marker { display: none; }
.pv-palette-panel {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    z-index: 300;
    width: min(620px, calc(100vw - 24px));
    max-height: min(75vh, 680px);
    overflow: auto;
    padding: 16px;
    border: 1px solid #dee2e6;
    border-radius: 10px;
    background: #fff;
    color: #212529;
    box-shadow: 0 12px 32px rgba(0, 0, 0, .24);
    text-align: left;
    white-space: normal;
}
.pv-palette-panel h2 { color: #212529; }
.pv-palette-panel p { color: #6c757d; }
.pv-palette-panel button, .pv-palette-panel input, .pv-palette-panel select { font: inherit; }
.pv-palette-colors { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
.pv-palette-color { display: grid; grid-template-columns: 1fr auto; align-items: center; gap: 5px 8px; font-size: 12px; font-weight: 600; }
.pv-palette-color input { grid-column: 1; width: 42px; height: 30px; padding: 2px; border: 1px solid #ced4da; border-radius: 5px; background: #fff; }
.pv-palette-color output { grid-column: 2; grid-row: 2; font: 11px monospace; color: #495057; }
.pv-palette-saved { display: grid; grid-template-columns: 1fr 1fr auto; align-items: end; gap: 10px; margin-top: 16px; }
.pv-palette-saved label { display: grid; gap: 4px; font-size: 12px; font-weight: 600; }
.pv-palette-saved input, .pv-palette-saved select { min-width: 0; width: 100%; padding: 6px 8px; border: 1px solid #ced4da; border-radius: 5px; background: #fff; color: #212529; font-size: 12px; }
.pv-palette-actions { display: flex; gap: 6px; }
.pv-palette-panel button { padding: 6px 9px; border: 1px solid #adb5bd; border-radius: 5px; background: #fff; color: #212529; font-size: 12px; cursor: pointer; }
.pv-palette-panel .pv-palette-save { border-color: #0d6efd; background: #0d6efd; color: #fff; }
.pv-palette-panel .pv-palette-delete { border-color: #dc3545; color: #dc3545; }
.pv-palette-panel button:disabled { opacity: .5; cursor: not-allowed; }
.pv-palette-hint { margin: 10px 0 0; font-size: 11px; }
.pv-palette-status { min-height: 1.25em; margin-top: 5px; font-size: 12px; }
.pv-palette-status.is-error { color: #dc3545; }
.pv-palette-status.is-success { color: #198754; }
@media screen and (max-width: 600px) {
    .pv-palette { width: 100%; min-width: 0; }
    .pv-palette-panel {
        right: 0;
        width: min(620px, calc(100vw - 24px), 100%);
    }
    .pv-palette-panel > .d-flex { flex-wrap: wrap; }
    .pv-palette-panel > .d-flex > div { min-width: 0; }
    .pv-palette-colors { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .pv-palette-color { min-width: 0; grid-template-columns: minmax(0, 1fr) auto; }
    .pv-palette-color > span { min-width: 0; overflow-wrap: anywhere; }
    .pv-palette-saved { grid-template-columns: 1fr; }
    .pv-palette-actions button { flex: 1; }
}
