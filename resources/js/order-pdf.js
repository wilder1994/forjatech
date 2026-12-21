const zoneSelector = '.pdf-panel .drop-pdf';

function pdfInput() {
    return document.querySelector(`${zoneSelector} input[type="file"]`);
}

function isPdf(file) {
    if (!file) {
        return false;
    }

    return file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
}

function assignPdf(file) {
    const input = pdfInput();
    if (!input || !isPdf(file)) {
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
    assignPdf(event.dataTransfer?.files?.[0] ?? null);
});

document.addEventListener('paste', (event) => {
    if (!pdfInput()) {
        return;
    }

    const file = [...(event.clipboardData?.files ?? [])].find(isPdf)
        ?? [...(event.clipboardData?.items ?? [])]
            .filter((item) => item.kind === 'file')
            .map((item) => item.getAsFile())
            .find(isPdf);

    if (!file) {
        return;
    }

    event.preventDefault();
    assignPdf(file);
});
