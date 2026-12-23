        (() => {
        const order = @json($fieldOrder);
        if (!Array.isArray(order) || !order.length) return;

        const positions = new Map(order.map((index, position) => [String(index), position]));
        const position = field => positions.get(field.dataset.index) ?? order.length;
        document.querySelectorAll(@json($fieldContainer ?? '.sortable-field')).forEach(container => {
            const fields = Array.from(container.children).filter(field => field.matches(@json($fieldSelector ?? '[data-index]')));
            const sorted = fields.slice().sort((a, b) => position(a) - position(b));
            if (fields.every((field, index) => field === sorted[index])) return;

            const slots = fields.map(field => {
                const slot = document.createComment('calibration field');
                field.before(slot);
                return slot;
            });
            slots.forEach((slot, index) => slot.replaceWith(sorted[index]));
        });
        })();
