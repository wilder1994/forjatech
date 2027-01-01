const holders = new WeakMap();

const stateOf = (component) => {
    const key = component.$el;
    if (!holders.has(key)) {
        holders.set(key, { img: null, rot: null, rotKey: '', drag: null });
    }

    return holders.get(key);
};

const isTextField = (target) => {
    if (!target) {
        return false;
    }
    if (target.isContentEditable) {
        return true;
    }
    if (target.tagName === 'TEXTAREA') {
        return true;
    }

    return target.tagName === 'INPUT' && !['range', 'file', 'checkbox', 'radio', 'button'].includes(target.type);
};

const imageName = /\.(jpe?g|jfif|png|gif|webp|bmp|heic|heif|avif)$/i;

const looksLikeImage = (file) => {
    if (!file || file.size < 16 || file.size > 12 * 1024 * 1024) {
        return false;
    }

    const type = (file.type || '').toLowerCase();
    if (type.startsWith('image/')) {
        return true;
    }

    return imageName.test(file.name || '');
};

const sniff = (bytes) => {
    if (bytes.length >= 3 && bytes[0] === 0xff && bytes[1] === 0xd8 && bytes[2] === 0xff) {
        return 'jpeg';
    }
    if (bytes.length >= 8 && bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4e && bytes[3] === 0x47) {
        return 'png';
    }
    if (bytes.length >= 6 && bytes[0] === 0x47 && bytes[1] === 0x49 && bytes[2] === 0x46) {
        return 'gif';
    }
    if (bytes.length >= 12 && bytes[0] === 0x52 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x46) {
        return 'webp';
    }

    const brand = String.fromCharCode(...bytes.slice(4, 12));
    if (brand.startsWith('ftyp') && /heic|heif|mif1|msf1|avif/i.test(String.fromCharCode(...bytes.slice(8, 16)))) {
        return 'heic';
    }

    return '';
};

const registerLogoCropper = () => {
    Alpine.data('logoCropper', (currentUrl = '', slot = 'logo') => ({
        currentUrl,
        slot,
        open: false,
        over: false,
        armed: false,
        error: '',
        pendingUrl: '',
        rotation: 0,
        zoom: 1,
        frameX: 60,
        frameY: 60,
        frameW: 220,
        frameH: 220,
        shape: 'round',
        panX: 0,
        panY: 0,
        stage: 340,
        saving: false,
        shapes: [
            ['round', 'Redondo'],
            ['square', 'Cuadrado'],
            ['sharp', 'Bordes rectos'],
            ['rounded', 'Bordes redondos'],
        ],

        init() {
            stateOf(this);
            this.onPasteBound = (event) => this.onPaste(event);
            this.onDragOverDoc = (event) => {
                const types = [...(event.dataTransfer?.types ?? [])];
                if (this.$el.isConnected && types.includes('Files')) {
                    event.preventDefault();
                }
            };
            document.addEventListener('paste', this.onPasteBound);
            document.addEventListener('dragover', this.onDragOverDoc);
            document.addEventListener('drop', this.onDragOverDoc);

            this.$el.addEventListener('input', (event) => {
                const crop = event.target?.dataset?.crop;
                if (crop === 'rotation') {
                    this.setRotation(event.target.value);
                } else if (crop === 'frame') {
                    this.setFrame(event.target.value);
                } else if (crop === 'zoom') {
                    this.setZoom(event.target.value);
                }
            });

            const zone = this.$el.querySelector('.drop-pdf');
            const allow = (event) => {
                event.preventDefault();
                event.stopPropagation();
            };
            zone.addEventListener('dragenter', (event) => {
                allow(event);
                this.over = true;
            });
            zone.addEventListener('dragover', (event) => {
                allow(event);
                if (event.dataTransfer) {
                    event.dataTransfer.dropEffect = 'copy';
                }
                this.over = true;
            });
            zone.addEventListener('dragleave', (event) => {
                allow(event);
                if (!zone.contains(event.relatedTarget)) {
                    this.over = false;
                }
            });
            zone.addEventListener('drop', (event) => {
                allow(event);
                this.over = false;
                const file = [...(event.dataTransfer?.files ?? [])].find(looksLikeImage);
                if (file) {
                    this.load(file);
                }
            });
            zone.addEventListener('pointerenter', () => {
                this.armed = true;
            });
            zone.addEventListener('pointerleave', () => {
                if (!this.open) {
                    this.armed = false;
                }
            });

            this.$el.querySelector('.logo-file').addEventListener('change', (event) => this.pick(event));
            this.$el.querySelector('.logo-stage').addEventListener('pointerdown', (event) => this.pointerDown(event));
            this.$el.addEventListener('click', (event) => {
                const button = event.target.closest?.('[data-shape]');
                if (!button || !this.$el.contains(button)) {
                    return;
                }
                event.preventDefault();
                this.setShape(button.getAttribute('data-shape'));
            }, true);
            this.$el.querySelector('[data-crop-confirm]').addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                this.confirmCrop();
            });
        },

        destroy() {
            document.removeEventListener('paste', this.onPasteBound);
            document.removeEventListener('dragover', this.onDragOverDoc);
            document.removeEventListener('drop', this.onDragOverDoc);
        },

        onPaste(event) {
            if (!this.$el.isConnected || isTextField(event.target) || (!this.open && !this.armed)) {
                return;
            }

            let file = [...(event.clipboardData?.files ?? [])].find(looksLikeImage);
            if (!file) {
                const item = [...(event.clipboardData?.items ?? [])].find((entry) => (entry.type || '').startsWith('image/') || entry.kind === 'file');
                file = item?.getAsFile?.() ?? null;
            }
            if (!file || !looksLikeImage(file)) {
                return;
            }

            event.preventDefault();
            this.load(file);
        },

        pick(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (file) {
                this.load(file);
            }
        },

        async load(file) {
            this.error = '';
            if (!looksLikeImage(file)) {
                this.error = 'Ese archivo no es una imagen.';
                return;
            }

            const bytes = new Uint8Array(await file.slice(0, 32).arrayBuffer());
            const kind = sniff(bytes);
            if (!kind && !(file.type || '').toLowerCase().startsWith('image/')) {
                this.error = 'No se reconoce el formato de la imagen.';
                return;
            }
            if (kind === 'heic') {
                this.error = 'Esa foto está en HEIC. En Chrome hay que guardarla como JPG.';
                return;
            }

            this.decode(file);
        },

        decode(file) {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(url);
                this.useImage(img);
            };
            img.onerror = () => {
                URL.revokeObjectURL(url);
                const reader = new FileReader();
                reader.onload = () => {
                    const fallback = new Image();
                    fallback.onload = () => this.useImage(fallback);
                    fallback.onerror = () => {
                        this.error = 'Chrome no pudo abrir esa imagen.';
                    };
                    fallback.src = reader.result;
                };
                reader.readAsDataURL(file);
            };
            img.src = url;
        },

        useImage(img) {
            const state = stateOf(this);
            state.img = img;
            state.rot = null;
            state.rotKey = '';
            this.rotation = 0;
            this.zoom = 1;
            this.panX = 0;
            this.panY = 0;
            if (this.slot === 'header') {
                const scale = this.baseScale(img);
                this.frameW = img.naturalWidth * scale;
                this.frameH = img.naturalHeight * scale;
                this.shape = 'square';
            } else {
                this.frameW = 220;
                this.frameH = 220;
            }
            this.frameX = (this.stage - this.frameW) / 2;
            this.frameY = (this.stage - this.frameH) / 2;
            this.clampFrame();
            const frameInput = this.$el.querySelector('[data-crop="frame"]');
            if (frameInput) {
                frameInput.value = String(Math.round(this.frameW));
            }
            state.shape = this.shape;
            this.open = true;
            this.$nextTick(() => this.setShape(this.shape));
        },

        close() {
            this.open = false;
            stateOf(this).drag = null;
        },

        setRotation(value) {
            this.rotation = Number(value);
            const input = this.$el.querySelector('[data-crop="rotation"]');
            if (input && input.value !== String(this.rotation)) {
                input.value = String(this.rotation);
            }
            this.paint();
        },

        turn(delta) {
            let next = this.rotation + delta;
            if (next > 180) {
                next -= 360;
            }
            if (next < -180) {
                next += 360;
            }
            this.setRotation(next);
        },

        setFrame(value) {
            const next = Math.min(316, Math.max(64, Number(value)));
            const cx = this.frameX + this.frameW / 2;
            const cy = this.frameY + this.frameH / 2;
            const ratio = this.frameH / Math.max(1, this.frameW);
            this.frameW = next;
            this.frameH = next * ratio;
            this.frameX = cx - this.frameW / 2;
            this.frameY = cy - this.frameH / 2;
            this.clampFrame();
            const input = this.$el.querySelector('[data-crop="frame"]');
            if (input && Number(input.value) !== Math.round(this.frameW)) {
                input.value = String(Math.round(this.frameW));
            }
            this.paint();
        },

        minFrame() {
            return this.slot === 'header' ? 12 : 48;
        },

        clampFrame() {
            const min = this.minFrame();
            this.frameW = Math.min(this.stage - 16, Math.max(min, this.frameW));
            this.frameH = Math.min(this.stage - 16, Math.max(min, this.frameH));
            this.frameX = Math.min(this.stage - 8 - this.frameW, Math.max(8, this.frameX));
            this.frameY = Math.min(this.stage - 8 - this.frameH, Math.max(8, this.frameY));
        },

        setZoom(value) {
            this.zoom = Number(value);
            const input = this.$el.querySelector('[data-crop="zoom"]');
            if (input && Number(input.value) !== this.zoom) {
                input.value = String(this.zoom);
            }
            this.paint();
        },

        setShape(shape) {
            stateOf(this).shape = shape;
            this.shape = shape;
            this.$el.querySelectorAll('[data-shape]').forEach((button) => {
                button.classList.toggle('is-on', button.getAttribute('data-shape') === shape);
            });
            this.paint();
        },

        image() {
            return stateOf(this).img;
        },

        baseScale(img) {
            const fit = this.stage * (this.slot === 'header' ? 0.9 : 0.62);
            const edge = this.slot === 'header'
                ? Math.max(img.naturalWidth, img.naturalHeight)
                : Math.min(img.naturalWidth, img.naturalHeight);

            return fit / Math.max(1, edge);
        },

        metrics(pixelSize) {
            const img = this.image();
            const k = pixelSize / this.stage;
            const rad = (this.rotation * Math.PI) / 180;
            const scale = this.baseScale(img) * this.zoom * k;
            const c = Math.abs(Math.cos(rad));
            const s = Math.abs(Math.sin(rad));

            return {
                img,
                rad,
                scale,
                frameX: this.frameX * k,
                frameY: this.frameY * k,
                frameW: this.frameW * k,
                frameH: this.frameH * k,
                panX: this.panX * k,
                panY: this.panY * k,
                boxW: (img.naturalWidth * c + img.naturalHeight * s) * scale,
                boxH: (img.naturalWidth * s + img.naturalHeight * c) * scale,
            };
        },

        clampPan() {
            if (!this.image()) {
                return;
            }

            const { boxW, boxH, frameW, frameH } = this.metrics(this.stage);
            const limitX = Math.max(0, (boxW - frameW) / 2);
            const limitY = Math.max(0, (boxH - frameH) / 2);
            this.panX = Math.min(limitX, Math.max(-limitX, this.panX));
            this.panY = Math.min(limitY, Math.max(-limitY, this.panY));
        },

        addShape(ctx, x, y, w, h) {
            const shape = stateOf(this).shape || this.shape;
            if (shape === 'round') {
                ctx.ellipse(x + w / 2, y + h / 2, Math.max(1, w / 2), Math.max(1, h / 2), 0, 0, Math.PI * 2);
            } else if (shape === 'sharp') {
                ctx.moveTo(x + w / 2, y);
                ctx.lineTo(x + w, y + h / 2);
                ctx.lineTo(x + w / 2, y + h);
                ctx.lineTo(x, y + h / 2);
                ctx.closePath();
            } else if (shape === 'rounded') {
                ctx.roundRect(x, y, w, h, Math.min(w, h) * 0.22);
            } else {
                ctx.rect(x, y, w, h);
            }
        },

        traceShape(ctx, x, y, w, h) {
            ctx.beginPath();
            this.addShape(ctx, x, y, w, h);
        },

        paint() {
            this.clampPan();
            this.draw();
        },

        draw() {
            const stage = this.$el.querySelector('.logo-stage');
            const preview = this.$el.querySelector('.logo-preview');
            if (!stage || !preview || !this.image()) {
                return;
            }

            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            const buffer = Math.round(this.stage * dpr);
            if (stage.width !== buffer || stage.height !== buffer) {
                stage.width = buffer;
                stage.height = buffer;
            }
            const ctx = stage.getContext('2d');
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            this.render(ctx, this.stage, true);
            this.drawResult(preview);
        },

        paintChecker(ctx, size) {
            const cell = 16;
            ctx.fillStyle = '#101218';
            ctx.fillRect(0, 0, size, size);
            ctx.fillStyle = '#181b22';
            for (let y = 0; y < size; y += cell) {
                for (let x = 0; x < size; x += cell) {
                    if (((x / cell) + (y / cell)) % 2 === 0) {
                        ctx.fillRect(x, y, cell, cell);
                    }
                }
            }
        },

        render(ctx, size, chrome) {
            const { img, rad, scale, frameX, frameY, frameW, frameH, panX, panY } = this.metrics(size);
            this.paintChecker(ctx, size);
            ctx.save();
            ctx.translate(size / 2 + panX, size / 2 + panY);
            ctx.rotate(rad);
            ctx.drawImage(img, -img.naturalWidth * scale / 2, -img.naturalHeight * scale / 2, img.naturalWidth * scale, img.naturalHeight * scale);
            ctx.restore();

            ctx.save();
            ctx.fillStyle = 'rgba(6, 7, 10, .66)';
            ctx.beginPath();
            ctx.rect(0, 0, size, size);
            this.addShape(ctx, frameX, frameY, frameW, frameH);
            ctx.fill('evenodd');
            ctx.restore();

            if (!chrome) {
                return;
            }

            ctx.save();
            this.traceShape(ctx, frameX, frameY, frameW, frameH);
            ctx.strokeStyle = '#d4b06a';
            ctx.lineWidth = 2;
            ctx.stroke();
            ctx.restore();

            for (const [hx, hy] of [
                [frameX, frameY],
                [frameX + frameW / 2, frameY],
                [frameX + frameW, frameY],
                [frameX + frameW, frameY + frameH / 2],
                [frameX + frameW, frameY + frameH],
                [frameX + frameW / 2, frameY + frameH],
                [frameX, frameY + frameH],
                [frameX, frameY + frameH / 2],
            ]) {
                ctx.beginPath();
                ctx.arc(hx, hy, 5.5, 0, Math.PI * 2);
                ctx.fillStyle = '#f4f0e6';
                ctx.fill();
                ctx.strokeStyle = '#8d6b34';
                ctx.lineWidth = 1.5;
                ctx.stroke();
            }
        },

        drawFilled(ctx, destW, destH) {
            const { img, rad, scale, panX, panY } = this.metrics(this.stage);
            const sx = destW / this.frameW;
            const sy = destH / this.frameH;
            ctx.save();
            this.traceShape(ctx, 0, 0, destW, destH);
            ctx.clip();
            ctx.transform(sx, 0, 0, sy, -this.frameX * sx, -this.frameY * sy);
            ctx.translate(this.stage / 2 + panX, this.stage / 2 + panY);
            ctx.rotate(rad);
            ctx.drawImage(img, -img.naturalWidth * scale / 2, -img.naturalHeight * scale / 2, img.naturalWidth * scale, img.naturalHeight * scale);
            ctx.restore();
        },

        drawResult(canvas) {
            const ratio = this.frameW / Math.max(1, this.frameH);
            const long = 280;
            const width = ratio >= 1 ? long : Math.max(1, Math.round(long * ratio));
            const height = ratio >= 1 ? Math.max(1, Math.round(long / ratio)) : long;
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.round(width * dpr);
            canvas.height = Math.round(height * dpr);
            const ctx = canvas.getContext('2d');
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, width, height);
            this.drawFilled(ctx, width, height);
        },

        point(event) {
            const rect = this.$refs.stage.getBoundingClientRect();
            return {
                x: (event.clientX - rect.left) * (this.stage / rect.width),
                y: (event.clientY - rect.top) * (this.stage / rect.height),
            };
        },

        pointerDown(event) {
            if (event.button !== undefined && event.button !== 0) {
                return;
            }
            const { x, y } = this.point(event);
            const left = this.frameX;
            const right = left + this.frameW;
            const top = this.frameY;
            const bottom = top + this.frameH;
            const handles = [
                ['nw', left, top],
                ['n', left + this.frameW / 2, top],
                ['ne', right, top],
                ['e', right, top + this.frameH / 2],
                ['se', right, bottom],
                ['s', left + this.frameW / 2, bottom],
                ['sw', left, bottom],
                ['w', left, top + this.frameH / 2],
            ];
            let edges = [];
            for (const [name, hx, hy] of handles) {
                if (Math.hypot(x - hx, y - hy) <= 22) {
                    edges = name.split('');
                    break;
                }
            }
            if (!edges.length) {
                const margin = 18;
                if (Math.abs(x - left) <= margin && y >= top - margin && y <= bottom + margin) {
                    edges.push('w');
                }
                if (Math.abs(x - right) <= margin && y >= top - margin && y <= bottom + margin) {
                    edges.push('e');
                }
                if (Math.abs(y - top) <= margin && x >= left - margin && x <= right + margin) {
                    edges.push('n');
                }
                if (Math.abs(y - bottom) <= margin && x >= left - margin && x <= right + margin) {
                    edges.push('s');
                }
            }
            const inside = x > left && x < right && y > top && y < bottom;
            const mode = edges.length ? 'resize' : (inside ? 'pan' : null);
            if (!mode) {
                return;
            }

            event.preventDefault();
            const state = stateOf(this);
            state.drag = { mode, edges, x, y, panX: this.panX, panY: this.panY, left, right, top, bottom };
            state.move = (moveEvent) => this.pointerMove(moveEvent);
            state.up = () => this.pointerUp();
            window.addEventListener('pointermove', state.move);
            window.addEventListener('pointerup', state.up);
        },

        pointerMove(event) {
            const state = stateOf(this);
            const { x, y } = this.point(event);
            if (!state.drag) {
                return;
            }

            if (state.drag.mode === 'pan') {
                this.panX = state.drag.panX + (x - state.drag.x);
                this.panY = state.drag.panY + (y - state.drag.y);
            } else {
                let left = state.drag.left;
                let right = state.drag.right;
                let top = state.drag.top;
                let bottom = state.drag.bottom;
                const min = this.minFrame();
                if (state.drag.edges.includes('e')) {
                    right = Math.max(left + min, x);
                }
                if (state.drag.edges.includes('w')) {
                    left = Math.min(right - min, x);
                }
                if (state.drag.edges.includes('s')) {
                    bottom = Math.max(top + min, y);
                }
                if (state.drag.edges.includes('n')) {
                    top = Math.min(bottom - min, y);
                }
                this.frameX = left;
                this.frameY = top;
                this.frameW = right - left;
                this.frameH = bottom - top;
                this.clampFrame();
            }

            this.paint();
        },

        pointerUp() {
            const state = stateOf(this);
            state.drag = null;
            if (state.move) {
                window.removeEventListener('pointermove', state.move);
                window.removeEventListener('pointerup', state.up);
                state.move = null;
                state.up = null;
            }
        },

        exportCanvas() {
            const { scale } = this.metrics(this.stage);
            const pixels = 1 / Math.max(scale, 0.0001);
            let width = Math.max(1, Math.round(this.frameW * pixels));
            let height = Math.max(1, Math.round(this.frameH * pixels));
            const cap = 4096;
            const longest = Math.max(width, height);
            if (longest > cap) {
                const fit = cap / longest;
                width = Math.max(1, Math.round(width * fit));
                height = Math.max(1, Math.round(height * fit));
            }
            const out = document.createElement('canvas');
            out.width = width;
            out.height = height;
            const ctx = out.getContext('2d');
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            this.drawFilled(ctx, width, height);

            return out;
        },

        async confirmCrop() {
            if (!this.image() || this.saving) {
                return;
            }

            this.saving = true;
            this.error = '';
            try {
                const dataUrl = this.exportCanvas().toDataURL('image/png');
                this.open = false;
                await this.$wire.saveCroppedLogo(dataUrl, this.slot);
            } catch (error) {
                this.saving = false;
                this.error = 'No se pudo guardar el recorte.';
            }
        },
    }));
};

document.addEventListener('alpine:init', registerLogoCropper);

if (window.Alpine) {
    registerLogoCropper();
}
