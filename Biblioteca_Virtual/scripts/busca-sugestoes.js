(() => {
    const forms = document.querySelectorAll('form.busca-global[data-suggestions-url]');
    forms.forEach((form) => {
        const input = form.querySelector('input[name="pesquisa"]');
        const wrapper = form.querySelector('.busca-sugestoes');
        const list = form.querySelector('[role="listbox"]');
        const allResults = form.querySelector('.busca-ver-todos');
        if (!input || !wrapper || !list) return;

        let timer = 0;
        let controller = null;
        let requestId = 0;
        const close = () => {
            wrapper.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        };
        const open = () => {
            wrapper.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        };
        const buildDetailUrl = (item) => {
            const url = new URL(form.dataset.detailUrl, document.baseURI);
            url.searchParams.set('tipo', item.tipo);
            url.searchParams.set('id', item.id);
            return url.href;
        };
        const render = (items, query) => {
            list.replaceChildren();
            items.forEach((item) => {
                const link = document.createElement('a');
                link.className = 'busca-sugestao';
                link.href = buildDetailUrl(item);
                link.setAttribute('role', 'option');
                link.setAttribute('aria-selected', 'false');

                const titulo = document.createElement('span');
                titulo.className = 'busca-sugestao-titulo';
                titulo.textContent = item.titulo;
                const detalhe = document.createElement('span');
                detalhe.className = 'busca-sugestao-detalhe';
                const tipo = {livro: 'Livro', filme: 'Filme', serie: 'Série', documentario: 'Documentário'}[item.tipo] || 'Obra';
                detalhe.textContent = item.autor ? `${tipo} · ${item.autor}` : tipo;
                link.append(titulo, detalhe);
                list.append(link);
            });

            if (!items.length) {
                const vazio = document.createElement('p');
                vazio.className = 'busca-sem-sugestoes';
                vazio.textContent = 'Nenhuma obra encontrada. Você pode pesquisar no catálogo.';
                list.append(vazio);
            }
            if (allResults) {
                const catalogUrl = new URL(form.action, document.baseURI);
                catalogUrl.searchParams.set('pesquisa', query);
                allResults.href = catalogUrl.href;
                allResults.hidden = false;
            }
            open();
        };

        input.addEventListener('input', () => {
            const query = input.value.trim();
            window.clearTimeout(timer);
            if (controller) controller.abort();
            if (!query) {
                list.replaceChildren();
                close();
                return;
            }
            const currentRequest = ++requestId;
            timer = window.setTimeout(async () => {
                controller = new AbortController();
                const endpoint = new URL(form.dataset.suggestionsUrl, document.baseURI);
                endpoint.searchParams.set('q', query);
                try {
                    const response = await fetch(endpoint.href, {headers: {'Accept': 'application/json'}, signal: controller.signal});
                    if (!response.ok) throw new Error('Falha ao buscar sugestões.');
                    const data = await response.json();
                    if (currentRequest !== requestId || query !== input.value.trim()) return;
                    render(Array.isArray(data.resultados) ? data.resultados : [], query);
                } catch (erro) {
                    if (erro.name !== 'AbortError' && currentRequest === requestId) close();
                }
            }, 180);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' && !wrapper.hidden) {
                const options = [...list.querySelectorAll('[role="option"]')];
                if (options.length) {
                    event.preventDefault();
                    options[0].focus();
                }
            } else if (event.key === 'Escape') {
                close();
            }
        });
        form.addEventListener('keydown', (event) => {
            if (!event.target.matches('[role="option"]')) return;
            const options = [...list.querySelectorAll('[role="option"]')];
            const index = options.indexOf(event.target);
            if (event.key === 'ArrowDown' && index < options.length - 1) {
                event.preventDefault();
                options[index + 1].focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (index > 0) options[index - 1].focus();
                else input.focus();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                input.focus();
                close();
            }
        });
        form.addEventListener('focusout', () => window.setTimeout(() => {
            if (!form.contains(document.activeElement)) close();
        }, 0));
        document.addEventListener('pointerdown', (event) => {
            if (!form.contains(event.target)) close();
        });
    });
})();
