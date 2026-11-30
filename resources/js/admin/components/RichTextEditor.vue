<template>
    <div class="rich-text-editor" ref="wrapperEl">
        <QuillEditor v-model:content="content" content-type="html" theme="snow" :toolbar="toolbarOptions"
            @ready="onEditorReady" />

        <!-- Resize overlay (shown when an image is selected) -->
        <div v-if="ov.show" class="img-ov"
             :style="{ left: ov.left + 'px', top: ov.top + 'px', width: ov.w + 'px', height: ov.h + 'px' }">
            <div class="rh nw" @mousedown.prevent="startDrag($event, -1)"></div>
            <div class="rh ne" @mousedown.prevent="startDrag($event,  1)"></div>
            <div class="rh sw" @mousedown.prevent="startDrag($event, -1)"></div>
            <div class="rh se" @mousedown.prevent="startDrag($event,  1)"></div>
            <div class="rh e"  @mousedown.prevent="startDrag($event,  1)"></div>
            <div class="rh w"  @mousedown.prevent="startDrag($event, -1)"></div>
            <!-- Size label -->
            <div class="img-size-label">{{ Math.round(ov.w) }} × {{ Math.round(ov.h) }}</div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { uploadService } from '../../services';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import Quill from 'quill';

// ── Extend Image blot to preserve style attribute ─────────────────────────────
const BaseImage = Quill.import('formats/image');
class ResizableImage extends BaseImage {
    static create(value) {
        const node = super.create(typeof value === 'string' ? value : (value?.src ?? value));
        if (value?.style) node.setAttribute('style', value.style);
        return node;
    }
    static value(node) {
        return { src: node.getAttribute('src'), style: node.getAttribute('style') || '' };
    }
    static formats(node) {
        const f = super.formats(node);
        f.style = node.getAttribute('style') || '';
        return f;
    }
    format(name, value) {
        if (name === 'style') {
            value ? this.domNode.setAttribute('style', value) : this.domNode.removeAttribute('style');
        } else {
            super.format(name, value);
        }
    }
}
ResizableImage.blotName = 'image';
ResizableImage.tagName = 'IMG';
Quill.register(ResizableImage, true);
const Delta = Quill.import('delta');
// ─────────────────────────────────────────────────────────────────────────────

const props = defineProps({ modelValue: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue']);

const content = ref(props.modelValue);
watch(() => props.modelValue, v => { if (v !== content.value) content.value = v; });
watch(content, v => emit('update:modelValue', v));

const toolbarOptions = [
    [{ header: [1, 2, 3, false] }],
    ['bold', 'italic', 'underline', 'strike'],
    [{ color: [] }, { background: [] }],
    [{ list: 'ordered' }, { list: 'bullet' }],
    [{ align: [] }],
    ['link', 'image'],
    ['clean'],
];

// ── Overlay state ─────────────────────────────────────────────────────────────
const wrapperEl = ref(null);
const ov = ref({ show: false, left: 0, top: 0, w: 0, h: 0 });
let activeImg = null;
let quillInst = null;

const syncOverlay = () => {
    if (!activeImg || !wrapperEl.value) return;
    const wr = wrapperEl.value.getBoundingClientRect();
    const ir = activeImg.getBoundingClientRect();
    ov.value = { show: true, left: ir.left - wr.left, top: ir.top - wr.top, w: ir.width, h: ir.height };
};

const deselect = () => { ov.value.show = false; activeImg = null; };

// ── Drag resize ───────────────────────────────────────────────────────────────
let dragStartX = 0, dragStartW = 0, dragDir = 1;

const startDrag = (e, dir) => {
    if (!activeImg) return;
    dragStartX = e.clientX;
    dragStartW = activeImg.getBoundingClientRect().width;
    dragDir = dir;
    document.addEventListener('mousemove', onDrag);
    document.addEventListener('mouseup', endDrag);
};

const onDrag = (e) => {
    if (!activeImg) return;
    const dx = (e.clientX - dragStartX) * dragDir;
    const newW = Math.max(40, dragStartW + dx);
    activeImg.style.width = newW + 'px';
    activeImg.style.maxWidth = '100%';
    activeImg.style.height = 'auto';
    syncOverlay();
};

const endDrag = () => {
    document.removeEventListener('mousemove', onDrag);
    document.removeEventListener('mouseup', endDrag);

    if (!activeImg || !quillInst) return;
    const blot = Quill.find(activeImg);
    if (!blot) return;

    const index = quillInst.getIndex(blot);
    const src   = activeImg.getAttribute('src')   || '';
    const style = activeImg.getAttribute('style') || '';

    // Replace the image in Quill's Delta with the updated value.
    // updateContents fires text-change with 'user' source, so @vueup/vue-quill
    // reads root.innerHTML and emits the correct HTML to the parent.
    quillInst.updateContents(
        new Delta().retain(index).delete(1).insert({ image: { src, style } }),
        'user'
    );

    // The old DOM node is replaced; re-anchor the overlay to the new node.
    const [leaf] = quillInst.getLeaf(index);
    if (leaf?.domNode?.tagName === 'IMG') {
        activeImg = leaf.domNode;
        syncOverlay();
    } else {
        deselect();
    }
};
// ─────────────────────────────────────────────────────────────────────────────

const onEditorReady = (quill) => {
    quillInst = quill;

    // Preserve style attribute when pasting / loading HTML.
    // Quill's default IMG matcher produces { insert: { image: 'url' } } (string).
    // We convert it to { insert: { image: { src, style } } } so create() gets the style.
    quill.clipboard.addMatcher('IMG', (node, delta) => {
        const style = node.getAttribute('style');
        if (style) {
            delta.ops.forEach(op => {
                if (op.insert?.image !== undefined) {
                    if (typeof op.insert.image === 'string') {
                        op.insert.image = { src: op.insert.image, style };
                    } else if (op.insert.image && typeof op.insert.image === 'object') {
                        op.insert.image.style = style;
                    }
                }
            });
        }
        return delta;
    });

    // Image upload
    quill.getModule('toolbar').addHandler('image', () => {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.click();
        input.onchange = async () => {
            const file = input.files[0];
            if (!file) return;
            const fd = new FormData();
            fd.append('file', file);
            try {
                const res = await uploadService.uploadImage(fd);
                const range = quill.getSelection();
                quill.insertEmbed(range.index, 'image', res.data.data.url);
            } catch (e) {
                console.error('Image upload error:', e);
            }
        };
    });

    // Click → select image / deselect
    quill.root.addEventListener('click', (e) => {
        if (e.target.tagName === 'IMG') {
            activeImg = e.target;
            syncOverlay();
        } else {
            deselect();
        }
    });

    // Keep overlay in sync when editor scrolls
    quill.root.addEventListener('scroll', syncOverlay);
};

onBeforeUnmount(() => {
    document.removeEventListener('mousemove', onDrag);
    document.removeEventListener('mouseup', endDrag);
    quillInst = null;
});
</script>

<style scoped>
.rich-text-editor { position: relative; }
.rich-text-editor :deep(.ql-container) { min-height: 200px; font-size: 16px; }
.rich-text-editor :deep(.ql-editor) { min-height: 200px; }
.rich-text-editor :deep(.ql-editor img) { cursor: pointer; display: block; }

/* Overlay */
.img-ov {
    position: absolute;
    outline: 2px solid #409eff;
    pointer-events: none;
    z-index: 10;
    box-sizing: border-box;
}

/* Resize handles */
.rh {
    position: absolute;
    width: 8px;
    height: 8px;
    background: #fff;
    border: 2px solid #409eff;
    border-radius: 2px;
    pointer-events: all;
    box-sizing: border-box;
}
.rh.nw { top: -4px;  left: -4px;  cursor: nw-resize; }
.rh.ne { top: -4px;  right: -4px; cursor: ne-resize; }
.rh.sw { bottom: -4px; left: -4px;  cursor: sw-resize; }
.rh.se { bottom: -4px; right: -4px; cursor: se-resize; }
.rh.e  { top: 50%; right: -4px; transform: translateY(-50%); cursor: e-resize; }
.rh.w  { top: 50%; left: -4px;  transform: translateY(-50%); cursor: w-resize; }

/* Size label */
.img-size-label {
    position: absolute;
    bottom: calc(100% + 4px);
    left: 0;
    background: #409eff;
    color: #fff;
    font-size: 11px;
    padding: 1px 5px;
    border-radius: 2px;
    white-space: nowrap;
    pointer-events: none;
    font-family: monospace;
}
</style>
