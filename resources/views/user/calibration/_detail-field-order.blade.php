<script>
    $(function () {
        const savedOrder = @json($defaultFieldIndex);
        if (!Array.isArray(savedOrder) || !savedOrder.length) return;

        const positions = new Map(savedOrder.map((index, position) => [String(index), position]));
        document.querySelectorAll('#viewModal .sortable-field').forEach(container => {
            const position = row => positions.get(row.dataset.index) ?? savedOrder.length;
            const rows = [...container.children].sort((a, b) => position(a) - position(b));
            container.append(...rows);
        });
    });
</script>
