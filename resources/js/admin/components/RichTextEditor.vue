<template>
    <div class="rich-text-editor" ref="wrapperEl">
        <QuillEditor theme="snow" :toolbar="toolbarOptions" @ready="onEditorReady" @textChange="onTextChange" />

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
import { QuillEditor, loadQuill } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';

// ── Quill 格式註冊 ────────────────────────────────────────────────────────────
// 一律註冊在 loadQuill() 取得的 Quill 上：QuillEditor 用的是套件自帶的副本，
// 直接 import 'quill' 會註冊到另一份，編輯器不會生效。

// 字體大小用 inline style（而非 ql-size-* class），前台不需載入 Quill CSS 即可呈現。
const FONT_SIZES = ['12px', '14px', '16px', '18px', '20px', '24px', '28px', '32px'];

loadQuill().then((EditorQuill) => {
    const SizeStyle = EditorQuill.import('attributors/style/size');
    SizeStyle.whitelist = FONT_SIZES;
    EditorQuill.register(SizeStyle, true);

    // 讓圖片保留 style（拖曳縮放後的寬度）
    const BaseImage = EditorQuill.import('formats/image');
    class ResizableImage extends BaseImage {
        static formats(node) {
            const formats = super.formats(node);
            if (node.hasAttribute('style')) formats.style = node.getAttribute('style');
            return formats;
        }
        format(name, value) {
            if (name === 'style') {
                value ? this.domNode.setAttribute('style', value) : this.domNode.removeAttribute('style');
            } else {
                super.format(name, value);
            }
        }
    }
    EditorQuill.register(ResizableImage, true);
});
// ─────────────────────────────────────────────────────────────────────────────

const props = defineProps({ modelValue: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue']);

// 不使用 v-model:content：它直接寫入 innerHTML，Quill 2 不認得舊內容的 <ul>，整段清單會遺失。
// 改由 clipboard.convert 轉換後載入。
let lastHtml = null;

const loadContent = (html) => {
    if (!quillInst || html === lastHtml) return;
    lastHtml = html;
    deselect();
    quillInst.setContents(quillInst.clipboard.convert({ html: html || '' }), 'silent');
    quillInst.history.clear(); // 載入內容不可被 Ctrl+Z 復原掉
};

const onTextChange = () => {
    lastHtml = quillInst.root.innerHTML;
    emit('update:modelValue', lastHtml);
};

watch(() => props.modelValue, loadContent);

const toolbarOptions = [
    [{ header: [1, 2, 3, false] }],
    [{ size: [false, ...FONT_SIZES] }],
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


    // 拖曳時已直接改了 DOM 的 style，讓 Quill 同步這個變更即可。
    // 不要刪除再插入圖片，否則連結、alt 等屬性會遺失。
    quillInst?.update('user');
    syncOverlay();
};
// ─────────────────────────────────────────────────────────────────────────────

const onEditorReady = (quill) => {
    quillInst = quill;

    loadContent(props.modelValue);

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

/* Font size picker：Quill 內建只有 small / large / huge 的標籤 */
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item::before) { content: '預設大小'; }
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label[data-value='12px']::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item[data-value='12px']::before) { content: '12px'; }
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label[data-value='14px']::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item[data-value='14px']::before) { content: '14px'; }
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label[data-value='16px']::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item[data-value='16px']::before) { content: '16px'; }
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label[data-value='18px']::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item[data-value='18px']::before) { content: '18px'; }
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label[data-value='20px']::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item[data-value='20px']::before) { content: '20px'; }
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label[data-value='24px']::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item[data-value='24px']::before) { content: '24px'; }
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label[data-value='28px']::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item[data-value='28px']::before) { content: '28px'; }
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-label[data-value='32px']::before),
.rich-text-editor :deep(.ql-picker.ql-size .ql-picker-item[data-value='32px']::before) { content: '32px'; }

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
