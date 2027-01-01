const zoneSelector = '[data-order-import] .drop-pdf';

function importInput() {
    return document.querySelector(`${zoneSelector} input[type="file"]`);
}

function isSheet(file) {
    if (!file) {
        return false;
    }

    const name = file.name.toLowerCase();

    return name.endsWith('.xlsx') || name.endsWith('.xlsm') || name.endsWith('.xls');
}

function assignSheet(file) {
    const input = importInput();
    if (!input || !isSheet(file)) {
        return;
    }

    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

function zoneFrom(event) {
    return event.target instanceof Element ? event.target.closest(zoneSelector) : null;
}

function livewireBoard() {
    const root = document.querySelector('[data-order-import]')?.closest('[wire\\:id]');
    const id = root?.getAttribute('wire:id');

    return id && window.Livewire ? window.Livewire.find(id) : null;
}

document.addEventListener('dragenter', (event) => {
    const zone = zoneFrom(event);
    if (!zone) {
        return;
    }
    event.preventDefault();
    zone.classList.add('is-over');
});

document.addEventListener('dragover', (event) => {
    const zone = zoneFrom(event);
    if (!zone) {
        return;
    }
    event.preventDefault();
    zone.classList.add('is-over');
});

document.addEventListener('dragleave', (event) => {
    const zone = zoneFrom(event);
    if (!zone || zone.contains(event.relatedTarget)) {
        return;
    }
    zone.classList.remove('is-over');
});

document.addEventListener('drop', (event) => {
    const zone = zoneFrom(event);
    if (!zone) {
        return;
    }
    event.preventDefault();
    zone.classList.remove('is-over');
    assignSheet(event.dataTransfer?.files?.[0] ?? null);
});

document.addEventListener('paste', (event) => {
    if (!importInput()) {
        return;
    }

    const file = [...(event.clipboardData?.files ?? [])].find(isSheet)
        ?? [...(event.clipboardData?.items ?? [])]
            .filter((item) => item.kind === 'file')
            .map((item) => item.getAsFile())
            .find(isSheet);

    if (file) {
        event.preventDefault();
        assignSheet(file);
        return;
    }

    const text = event.clipboardData?.getData('text/plain') ?? '';
    if (!text.includes('\t') && !text.includes(';')) {
        return;
    }

    event.preventDefault();
    livewireBoard()?.call('previewPaste', text);
});
