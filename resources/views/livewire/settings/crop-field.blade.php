<span class="label">{{ $title }}</span>
<label x-ref="zone" class="drop-pdf" :class="over && 'is-over'">
    Seleccione, pegue o arrastre la imagen
    <input x-ref="file" class="logo-file" type="file" accept=".jpg,.jpeg,.jfif,.png,.gif,.webp,.bmp,.heic,.heif,image/jpeg,image/png,image/gif,image/webp">
</label>
<p class="text-xs text-red-300" x-show="error" x-text="error"></p>
<div class="logo-current" x-show="currentUrl">
    <img :src="currentUrl" alt="" class="logo-thumb">
</div>

<div class="modal-back" x-show="open" x-cloak x-on:keydown.escape.window="open && close()">
    <div class="modal logo-modal" role="dialog" aria-modal="true" x-on:click.stop>
        <div class="logo-stage-wrap">
            <canvas x-ref="stage" class="logo-stage"></canvas>
        </div>
        <div class="logo-side">
            <div class="logo-side-scroll">
                <h2 class="font-display text-2xl tracking-wide" x-text="slot === 'header' ? 'Recortar header' : 'Recortar logo'"></h2>
                <p class="mt-1 text-xs text-mute">Arrastre la imagen. Estire cada borde para un rectángulo. La vista previa llena el espacio.</p>
                <div class="logo-shapes">
                    <template x-for="item in shapes" :key="item[0]">
                        <button type="button" class="logo-shape" :data-shape="item[0]" x-text="item[1]"></button>
                    </template>
                </div>
                <div class="logo-preview-slot">
                    <canvas x-ref="preview" class="logo-preview"></canvas>
                </div>
                <p class="text-center text-[11px] uppercase tracking-[.16em] text-mute">Resultado</p>
                <label class="logo-control">
                    <span class="label">Girar <span x-text="rotation + '°'"></span></span>
                    <input data-crop="rotation" type="range" min="-180" max="180" step="1" value="0">
                </label>
                <div class="flex gap-2">
                    <button type="button" class="btn-ghost" x-on:click="turn(-90)">−90°</button>
                    <button type="button" class="btn-ghost" x-on:click="turn(90)">+90°</button>
                </div>
                <label class="logo-control">
                    <span class="label">Tamaño del recorte</span>
                    <input data-crop="frame" type="range" min="64" max="316" step="1" value="220">
                </label>
                <label class="logo-control">
                    <span class="label">Acercar</span>
                    <input data-crop="zoom" type="range" min="0.45" max="3" step="0.01" value="1">
                </label>
            </div>
            <div class="logo-actions">
                <button type="button" class="btn-ghost" x-on:click="close()">Cancelar</button>
                <button type="button" class="btn-gold" data-crop-confirm x-on:click="confirmCrop()" x-bind:disabled="saving">Recortar</button>
            </div>
        </div>
    </div>
</div>
