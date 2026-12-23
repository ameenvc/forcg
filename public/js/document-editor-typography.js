(() => {
    'use strict';

    window.initDocumentRichText = function ($field, options = {}) {
        const summernote = window.jQuery.summernote;
        if (!summernote || !$field.length) return;
        const toolbar = options.toolbar || summernote.options.toolbar.map(([group, buttons]) => [
            group, group === 'fontname' ? [...buttons, 'fontsize'] : buttons
        ]);

        $field.summernote({
            ...options,
            toolbar,
            addDefaultFonts: false,
            fontSizes: ['8', '9', '10', '11', '12', '13', '14', '15', '16', '18', '20', '22', '24', '28', '32', '36', '48', '72']
        });

        $field.each(function () {
            const context = window.jQuery(this).data('summernote');
            const editor = context.modules.editor;
            editor.$editable.css({ fontFamily: 'Arial, sans-serif', fontSize: '14px' });

            // The stock size command reuses the unit at the cursor. A menu size
            // must mean the same thing even inside pasted pt or em formatting.
            editor.fontSize = editor.wrapCommand(value => editor.fontStyling('font-size', value + 'px'));
            const applyFont = editor.fontStyling.bind(editor);
            editor.fontStyling = function (property, value) {
                const selection = editor.getLastRange();
                if (!selection || selection.isCollapsed() || !editor.$editable[0].contains(selection.sc) ||
                    !editor.$editable[0].contains(selection.ec)) {
                    return applyFont(property, value);
                }

                // Apply inside nested bold, link and legacy font elements so
                // their own typography cannot override the selected value.
                const range = document.createRange();
                range.setStart(selection.sc, selection.so);
                range.setEnd(selection.ec, selection.eo);
                const root = range.commonAncestorContainer;
                const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
                const runs = [];
                let text = root.nodeType === Node.TEXT_NODE ? root : walker.nextNode();
                while (text) {
                    if (range.intersectsNode(text)) {
                        const start = text === selection.sc ? selection.so : 0;
                        const end = text === selection.ec ? selection.eo : text.length;
                        if (start < end) {
                            runs.push({ text, start, end });
                        }
                    }
                    text = walker.nextNode();
                }

                const spans = runs.map(({ text, start, end }) => {
                    if (end < text.length) text.splitText(end);
                    const selected = start ? text.splitText(start) : text;
                    const parent = selected.parentElement;
                    const span = parent.tagName === 'SPAN' && parent.childNodes.length === 1
                        ? parent : summernote.dom.wrap(selected, 'SPAN');
                    span.style.setProperty(property, value);
                    return span;
                });

                if (spans.length) {
                    const first = spans[0].firstChild;
                    const last = spans[spans.length - 1].lastChild;
                    editor.setLastRange(summernote.range.create(first, 0, last, last.length).select());
                }
            };
        });
    };
})();
