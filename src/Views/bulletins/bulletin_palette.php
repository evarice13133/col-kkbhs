<?php
$paletteIsHonors = !empty($honorPaletteContext);
$paletteButtonLabel = $paletteIsHonors ? __('honor_palette_button') : __('bulletin_palette_button');
$paletteTitle = $paletteIsHonors ? __('honor_palette_title') : __('bulletin_palette_title');
$paletteDescription = $paletteIsHonors ? __('honor_palette_description') : __('bulletin_palette_description');
$paletteAppliedMessage = $paletteIsHonors ? __('honor_palette_applied') : __('bulletin_palette_applied');
$paletteSavedMessage = $paletteIsHonors ? __('honor_palette_saved') : __('bulletin_palette_saved');
$paletteDeletedMessage = $paletteIsHonors ? __('honor_palette_deleted') : __('bulletin_palette_deleted');
$bulletinPaletteLabels = [
    'primary' => __('bulletin_palette_primary'),
    'group' => __('bulletin_palette_group'),
    'border' => __('bulletin_palette_border'),
    'background' => __('bulletin_palette_background'),
    'text' => __('bulletin_palette_text'),
    'headerText' => __('bulletin_palette_header_text'),
    'accent' => __('bulletin_palette_accent'),
    'highlight' => __('bulletin_palette_highlight'),
    'underline' => __('bulletin_palette_underline'),
];
$bulletinPaletteDefaults = [
    'primary' => '#14347A',
    'group' => '#193F8F',
    'border' => '#14347A',
    'background' => '#FFFFFF',
    'text' => '#000000',
    'headerText' => '#FFFFFF',
    'accent' => '#0057B8',
    'highlight' => '#D9E8FB',
    'underline' => '#14347A',
];
?>
<details class="pv-palette" data-palette-context="<?= $paletteIsHonors ? 'honors' : 'bulletin' ?>">
    <summary class="pv-btn pv-btn-palette"><?= htmlspecialchars($paletteButtonLabel, ENT_QUOTES, 'UTF-8') ?></summary>
    <div class="pv-palette-panel">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h2 class="h6 mb-1"><?= htmlspecialchars($paletteTitle, ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="small mb-0"><?= htmlspecialchars($paletteDescription, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <button type="button" class="pv-palette-reset"><?= htmlspecialchars(__('bulletin_palette_reset'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
        <div class="pv-palette-colors">
            <?php foreach ($bulletinPaletteLabels as $key => $label): ?>
                <label class="pv-palette-color">
                    <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                    <input type="color" data-bulletin-color="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($bulletinPaletteDefaults[$key], ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>">
                    <output data-bulletin-color-value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($bulletinPaletteDefaults[$key], ENT_QUOTES, 'UTF-8') ?></output>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="pv-palette-saved">
            <label>
                <span><?= htmlspecialchars(__('student_passes_palette_name'), ENT_QUOTES, 'UTF-8') ?></span>
                <input type="text" class="pv-palette-name" maxlength="60" autocomplete="off" placeholder="<?= htmlspecialchars(__('student_passes_palette_name_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label>
                <span><?= htmlspecialchars(__('student_passes_saved_palettes'), ENT_QUOTES, 'UTF-8') ?></span>
                <select class="pv-palette-select">
                    <option value=""><?= htmlspecialchars(__('student_passes_palette_choose'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </label>
            <div class="pv-palette-actions">
                <button type="button" class="pv-palette-save"><?= htmlspecialchars(__('student_passes_palette_save'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="button" class="pv-palette-delete" disabled><?= htmlspecialchars(__('student_passes_palette_delete'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </div>
        <p class="pv-palette-hint"><?= htmlspecialchars(__('student_passes_palette_storage_hint'), ENT_QUOTES, 'UTF-8') ?></p>
        <div class="pv-palette-status" role="status" aria-live="polite"></div>
    </div>
</details>
<script>
(() => {
    const palettePanel = document.querySelector('.pv-palette-panel');
    if (!palettePanel) return;

    const colorInputs = [...palettePanel.querySelectorAll('[data-bulletin-color]')];
    const paletteKeys = colorInputs.map(input => input.dataset.bulletinColor);
    const defaults = Object.fromEntries(colorInputs.map(input => [input.dataset.bulletinColor, input.value.toUpperCase()]));
    const paletteStorageKey = <?= json_encode(
        'notemaster.bulletinPalettes.v1.' . (int) \App\Core\Session::get('user_id', 0),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;
    const paletteNameInput = palettePanel.querySelector('.pv-palette-name');
    const savedPalettesSelect = palettePanel.querySelector('.pv-palette-select');
    const savePaletteButton = palettePanel.querySelector('.pv-palette-save');
    const deletePaletteButton = palettePanel.querySelector('.pv-palette-delete');
    const paletteStatus = palettePanel.querySelector('.pv-palette-status');
    const paletteIsHonors = palettePanel.closest('.pv-palette').dataset.paletteContext === 'honors';
    let savedPalettes = [];

    const showPaletteStatus = (message, isError = false) => {
        paletteStatus.textContent = message;
        paletteStatus.classList.toggle('is-error', isError);
        paletteStatus.classList.toggle('is-success', !isError && message !== '');
    };
    const currentPalette = () => Object.fromEntries(
        colorInputs.map(input => [input.dataset.bulletinColor, input.value.toUpperCase()])
    );
    const isValidPalette = palette => paletteKeys.every(key =>
        typeof palette?.[key] === 'string' && /^#[0-9a-f]{6}$/i.test(palette[key])
    );
    const cssVariableName = key => `--bulletin-${key.replace(/[A-Z]/g, letter => `-${letter.toLowerCase()}`)}`;
    const applyPalette = palette => {
        for (const input of colorInputs) {
            const key = input.dataset.bulletinColor;
            const color = palette[key].toUpperCase();
            input.value = color;
            const output = palettePanel.querySelector(`[data-bulletin-color-value="${key}"]`);
            if (output) output.value = color;
            document.documentElement.style.setProperty(cssVariableName(key), color);
        }
        document.documentElement.classList.add('has-bulletin-palette');
    };
    const persistPalettes = () => localStorage.setItem(paletteStorageKey, JSON.stringify(savedPalettes));
    const renderSavedPalettes = (selectedIndex = '') => {
        savedPalettesSelect.replaceChildren(new Option(
            <?= json_encode(__('student_passes_palette_choose'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            ''
        ));
        savedPalettes.forEach((preset, index) => savedPalettesSelect.add(new Option(preset.name, String(index))));
        savedPalettesSelect.value = selectedIndex;
        deletePaletteButton.disabled = selectedIndex === '';
    };

    for (const input of colorInputs) {
        input.addEventListener('input', () => {
            const key = input.dataset.bulletinColor;
            const color = input.value.toUpperCase();
            const output = palettePanel.querySelector(`[data-bulletin-color-value="${key}"]`);
            if (output) output.value = color;
            document.documentElement.style.setProperty(cssVariableName(key), color);
            document.documentElement.classList.add('has-bulletin-palette');
            showPaletteStatus('');
        });
    }

    palettePanel.querySelector('.pv-palette-reset').addEventListener('click', () => {
        applyPalette(defaults);
        if (paletteIsHonors) {
            for (const key of paletteKeys) {
                document.documentElement.style.removeProperty(cssVariableName(key));
            }
            document.documentElement.classList.remove('has-bulletin-palette');
        }
        savedPalettesSelect.value = '';
        deletePaletteButton.disabled = true;
        paletteNameInput.value = '';
        showPaletteStatus('');
    });

    savedPalettesSelect.addEventListener('change', () => {
        const index = Number.parseInt(savedPalettesSelect.value, 10);
        if (!Number.isInteger(index) || !savedPalettes[index]) {
            deletePaletteButton.disabled = true;
            return;
        }
        applyPalette(savedPalettes[index].palette);
        paletteNameInput.value = savedPalettes[index].name;
        deletePaletteButton.disabled = false;
        showPaletteStatus(<?= json_encode($paletteAppliedMessage, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    });

    savePaletteButton.addEventListener('click', () => {
        const name = paletteNameInput.value.trim();
        if (!name) {
            showPaletteStatus(<?= json_encode(__('bulletin_palette_name_required'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, true);
            paletteNameInput.focus();
            return;
        }
        const existingIndex = savedPalettes.findIndex(preset => preset.name.toLowerCase() === name.toLowerCase());
        const preset = { name, palette: currentPalette() };
        if (existingIndex >= 0) {
            savedPalettes[existingIndex] = preset;
        } else {
            savedPalettes.push(preset);
        }
        try {
            persistPalettes();
            renderSavedPalettes(String(existingIndex >= 0 ? existingIndex : savedPalettes.length - 1));
            showPaletteStatus(<?= json_encode($paletteSavedMessage, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        } catch (error) {
            showPaletteStatus(<?= json_encode(__('bulletin_palette_storage_error'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, true);
        }
    });

    deletePaletteButton.addEventListener('click', () => {
        const index = Number.parseInt(savedPalettesSelect.value, 10);
        if (!Number.isInteger(index) || !savedPalettes[index]) return;
        savedPalettes.splice(index, 1);
        try {
            persistPalettes();
            renderSavedPalettes();
            showPaletteStatus(<?= json_encode($paletteDeletedMessage, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        } catch (error) {
            showPaletteStatus(<?= json_encode(__('bulletin_palette_storage_error'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, true);
        }
    });

    try {
        const stored = localStorage.getItem(paletteStorageKey);
        if (stored !== null) {
            const parsed = JSON.parse(stored);
            if (!Array.isArray(parsed)) throw new Error('invalid_palette_data');
            savedPalettes = parsed.filter(preset =>
                preset
                && typeof preset.name === 'string'
                && preset.name.trim() !== ''
                && isValidPalette(preset.palette)
            );
        }
        renderSavedPalettes();
    } catch (error) {
        savedPalettes = [];
        renderSavedPalettes();
        showPaletteStatus(<?= json_encode(__('bulletin_palette_storage_error'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, true);
    }
})();
</script>
<?php
unset(
    $paletteIsHonors,
    $paletteButtonLabel,
    $paletteTitle,
    $paletteDescription,
    $paletteAppliedMessage,
    $paletteSavedMessage,
    $paletteDeletedMessage,
    $bulletinPaletteLabels,
    $bulletinPaletteDefaults
);
?>
