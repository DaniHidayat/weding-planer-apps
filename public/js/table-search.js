(() => {
    const pendingSearchLoads = new WeakMap();

    const normalize = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase()
        .trim();

    const filterTable = (input) => {
        const table = document.getElementById(input.dataset.tableSearchTarget);
        if (!(table instanceof HTMLTableElement) || !table.tBodies.length) {
            return;
        }

        const tbody = table.tBodies[0];
        const rows = Array.from(tbody.querySelectorAll('[data-table-search-row]'));
        const emptyState = tbody.querySelector('[data-table-empty-state]');
        const query = normalize(input.value);
        let visibleCount = 0;

        rows.forEach((row) => {
            const text = Array.from(row.cells)
                .filter((cell) => cell.dataset.label !== 'Aksi')
                .map((cell) => cell.textContent)
                .join(' ');
            const isVisible = normalize(text).includes(query);
            row.hidden = !isVisible;
            visibleCount += isVisible ? 1 : 0;
        });

        if (!emptyState) {
            return;
        }

        emptyState.hidden = visibleCount > 0;
        const title = emptyState.querySelector('[data-table-empty-title]');
        const description = emptyState.querySelector('[data-table-empty-description]');
        if (query !== '') {
            title.textContent = 'Data tidak ada';
            description.textContent = 'Tidak ada data yang cocok. Coba kata kunci lain.';
        } else {
            title.textContent = emptyState.dataset.defaultTitle;
            description.textContent = emptyState.dataset.defaultDescription;
        }
    };

    document.addEventListener('input', (event) => {
        const input = event.target;
        if (input instanceof HTMLInputElement && input.matches('[data-table-search]')) {
            const table = document.getElementById(input.dataset.tableSearchTarget);
            const container = table?.closest('[data-infinite-scroll]');
            const list = container?.querySelector('[data-infinite-list]');
            if (!table) {
                filterTable(input);
                return;
            }
            if (input.value.trim() && list?.dataset.nextPage && window.loadAllInfiniteItems) {
                filterTable(input);
                if (!pendingSearchLoads.has(table)) {
                    const load = window.loadAllInfiniteItems(container)
                        .then(() => filterTable(input))
                        .catch((error) => {
                            console.error('Pencarian daftar gagal memuat data berikutnya:', error);
                            filterTable(input);
                        })
                        .finally(() => pendingSearchLoads.delete(table));
                    pendingSearchLoads.set(table, load);
                }
                return;
            }
            filterTable(input);
        }
    });

    document.addEventListener('planner:infinite-list-loaded', () => {
        document.querySelectorAll('[data-table-search]').forEach(filterTable);
    });

    document.querySelectorAll('[data-table-search]').forEach(filterTable);
})();
