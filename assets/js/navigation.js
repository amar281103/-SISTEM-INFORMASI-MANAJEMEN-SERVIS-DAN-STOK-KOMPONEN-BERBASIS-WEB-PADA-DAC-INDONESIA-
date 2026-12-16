document.documentElement.classList.add('sidebar-initializing');

function bootstrapStateSidebar() {
    const desktop = window.matchMedia('(min-width: 601px)').matches;
    let terbuka = true;
    try { terbuka = localStorage.getItem('sidebarTerbuka') !== '0'; } catch (error) {}

    document.documentElement.classList.toggle('sidebar-tertutup', !desktop ? true : !terbuka);
    document.body?.classList.toggle('sidebar-tertutup', !desktop ? true : !terbuka);
}

bootstrapStateSidebar();

document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.querySelector('.navigasi-utama');
        const sidebarButton = document.querySelector('.tombol-sidebar');
        const sidebarOverlay = document.querySelector('.lapisan-sidebar');
        const profilTrigger = document.querySelector('.profil-trigger');
        const profilMenu = document.querySelector('.menu-profil');

        function setProfile(open) {
            if (!profilTrigger || !profilMenu) return;
            profilMenu.hidden = !open;
            profilTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            profilTrigger.closest('.profil-pengguna')?.classList.toggle('buka', open);
        }

        if (profilTrigger) {
            profilTrigger.addEventListener('click', function(event) {
                event.stopPropagation();
                setProfile(profilMenu.hidden);
            });
        }
        document.addEventListener('click', function(event) {
            if (profilMenu && !event.target.closest('.profil-pengguna')) setProfile(false);
        });

        function setSidebar(open, persist = true) {
            if (!sidebar || !sidebarButton || !sidebarOverlay) return;
            sidebar.classList.toggle('buka', open);
            sidebarOverlay.hidden = !open;
            sidebarButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            sidebarButton.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
            const icon = sidebarButton.querySelector('span');
            if (icon) icon.textContent = '☰';
            document.body.classList.toggle('sidebar-tertutup', !open);
            document.documentElement.classList.toggle('sidebar-tertutup', !open);
            if (persist) {
                try { localStorage.setItem('sidebarTerbuka', open ? '1' : '0'); } catch (error) {}
            }
        }

        if (sidebarButton) {
            sidebarButton.addEventListener('click', function() {
                const sedangTerbuka = window.matchMedia('(min-width: 601px)').matches
                    ? !document.body.classList.contains('sidebar-tertutup')
                    : sidebar.classList.contains('buka');
                setSidebar(!sedangTerbuka);
            });
        }
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', function() { setSidebar(false); });

        if (window.matchMedia('(min-width: 601px)').matches) {
            let sidebarTerbuka = true;
            try { sidebarTerbuka = localStorage.getItem('sidebarTerbuka') !== '0'; } catch (error) {}
            setSidebar(sidebarTerbuka, false);
        } else {
            setSidebar(false, false);
        }

        requestAnimationFrame(function() {
            requestAnimationFrame(function() {
                document.documentElement.classList.remove('sidebar-initializing');
            });
        });

        document.querySelectorAll('[data-toggle-target]').forEach(function(button) {
            button.addEventListener('click', function() {
                const target = document.getElementById(button.getAttribute('data-toggle-target'));
                if (target) target.hidden = !target.hidden;
            });
        });

        const cariNomorUnit = document.getElementById('cari_nomor_unit');
        const pilihNomorUnit = document.getElementById('pilih_nomor');
        const pilihTipeUnit = document.getElementById('pilih_tipe');

        if (cariNomorUnit && pilihNomorUnit && pilihTipeUnit) {
            function filterNomorUnit() {
                const tipe = pilihTipeUnit.value;
                const kataKunci = cariNomorUnit.value.trim().toLocaleLowerCase('id');
                const opsiCocok = Array.from(pilihNomorUnit.options).filter(function(option) {
                    return option.value !== ''
                        && option.getAttribute('data-tipe') === tipe
                        && option.textContent.trim().toLocaleLowerCase('id').includes(kataKunci);
                });

                Array.from(pilihNomorUnit.options).forEach(function(option) {
                    option.style.display = option.value === '' || opsiCocok.includes(option) ? 'block' : 'none';
                });

                const opsiTepat = opsiCocok.filter(function(option) {
                    return option.textContent.trim().toLocaleLowerCase('id') === kataKunci;
                });
                const nilaiTerpilih = pilihNomorUnit.value;

                if (kataKunci && opsiTepat.length === 1) {
                    pilihNomorUnit.value = opsiTepat[0].value;
                    if (nilaiTerpilih !== pilihNomorUnit.value) {
                        pilihNomorUnit.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                } else if (nilaiTerpilih) {
                    pilihNomorUnit.value = '';
                    pilihNomorUnit.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            cariNomorUnit.addEventListener('input', filterNomorUnit);
            pilihTipeUnit.addEventListener('change', function() {
                cariNomorUnit.value = '';
                filterNomorUnit();
            });
        }

        document.querySelectorAll('table').forEach(function(table, index) {
            const section = table.closest('.kotak-bagian, .kotak');
            const heading = section ? section.querySelector('h2, h3') : null;
            const label = heading ? heading.textContent.trim() : 'tabel ' + (index + 1);
            const searchLabel = document.createElement('label');
            const search = document.createElement('input');
            const wrapper = document.createElement('div');
            const topScroll = document.createElement('div');
            const topScrollContent = document.createElement('div');
            const noResults = document.createElement('p');
            const tableControls = document.createElement('div');
            const pageSizeLabel = document.createElement('label');
            const pageSize = document.createElement('select');
            const resultCount = document.createElement('span');
            const pagination = document.createElement('div');
            const previousPage = document.createElement('button');
            const nextPage = document.createElement('button');
            let currentPage = 0;
            let filteredRows = [];
            const dataRows = Array.from(table.querySelectorAll('tr')).filter(function(row) {
                return !row.querySelector('th');
            });

            searchLabel.className = 'pencarian-tabel';
            searchLabel.appendChild(document.createTextNode('Cari di ' + label));
            search.type = 'search';
            search.placeholder = 'Ketik kata kunci...';
            search.setAttribute('aria-label', 'Cari di ' + label);
            searchLabel.appendChild(search);

            tableControls.className = 'kontrol-tabel';
            pageSizeLabel.appendChild(document.createTextNode('Tampilkan '));
            pageSize.setAttribute('aria-label', 'Jumlah data per halaman untuk ' + label);
            pageSize.className = 'jumlah-baris-tabel';
            [5, 10, 50].forEach(function(amount) {
                const option = document.createElement('option');
                option.value = String(amount);
                option.textContent = String(amount);
                pageSize.appendChild(option);
            });
            pageSizeLabel.append(pageSize, document.createTextNode(' data per halaman'));
            resultCount.setAttribute('aria-live', 'polite');
            pagination.className = 'navigasi-halaman-tabel';
            previousPage.type = 'button';
            previousPage.textContent = 'Sebelumnya';
            nextPage.type = 'button';
            nextPage.textContent = 'Berikutnya';
            pagination.append(previousPage, nextPage);
            tableControls.append(pageSizeLabel, resultCount, pagination);
            const topTableControls = tableControls.cloneNode(true);

            wrapper.className = 'bungkus-tabel';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
            wrapper.parentNode.insertBefore(searchLabel, wrapper);

            topScroll.className = 'geser-tabel-atas';
            topScroll.setAttribute('aria-label', 'Geser tabel ke kanan atau kiri');
            topScroll.setAttribute('role', 'region');
            topScrollContent.setAttribute('aria-hidden', 'true');
            topScroll.appendChild(topScrollContent);
            wrapper.parentNode.insertBefore(topScroll, wrapper);
            topTableControls.classList.add('kontrol-tabel-atas');
            wrapper.parentNode.insertBefore(topTableControls, topScroll);

            let syncingScroll = false;

            function updateTopScroll() {
                topScrollContent.style.width = Math.max(wrapper.scrollWidth, wrapper.clientWidth) + 'px';
                topScroll.hidden = wrapper.scrollWidth <= wrapper.clientWidth;
            }
            topScroll.addEventListener('scroll', function() {
                if (syncingScroll) return;
                syncingScroll = true;
                wrapper.scrollLeft = topScroll.scrollLeft;
                syncingScroll = false;
            });
            wrapper.addEventListener('scroll', function() {
                if (syncingScroll) return;
                syncingScroll = true;
                topScroll.scrollLeft = wrapper.scrollLeft;
                syncingScroll = false;
            });

            noResults.className = 'hasil-pencarian-kosong';
            noResults.textContent = 'Tidak ada data yang cocok.';
            noResults.hidden = true;
            wrapper.parentNode.insertBefore(noResults, wrapper.nextSibling);
            wrapper.parentNode.insertBefore(tableControls, noResults.nextSibling);
            pageSize.selectedIndex = 1;
            updateTopScroll();
            window.addEventListener('resize', updateTopScroll);
            if (typeof ResizeObserver !== 'undefined') {
                const resizeObserver = new ResizeObserver(updateTopScroll);
                resizeObserver.observe(wrapper);
                resizeObserver.observe(table);
            }

            function renderPage() {
                const pageSizeValue = Number(pageSize.value);
                const pageCount = Math.ceil(filteredRows.length / pageSizeValue);
                if (currentPage >= pageCount) currentPage = Math.max(pageCount - 1, 0);
                const start = currentPage * pageSizeValue;
                const end = Math.min(start + pageSizeValue, filteredRows.length);

                dataRows.forEach(function(row) {
                    row.hidden = true;
                });
                filteredRows.slice(start, end).forEach(function(row) {
                    row.hidden = false;
                });

                resultCount.textContent = filteredRows.length
                    ? 'Menampilkan ' + (start + 1) + '-' + end + ' dari ' + filteredRows.length + ' data'
                    : 'Menampilkan 0 data';
                [tableControls, topTableControls].forEach(function(controls) {
                    controls.querySelector('select').value = pageSize.value;
                    controls.querySelector('[aria-live="polite"]').textContent = resultCount.textContent;
                    controls.querySelectorAll('button')[0].disabled = currentPage === 0;
                    controls.querySelectorAll('button')[1].disabled = currentPage >= pageCount - 1;
                });
                noResults.hidden = filteredRows.length > 0;
            }

            function filterRows() {
                const keyword = search.value.trim().toLocaleLowerCase('id');
                const rows = Array.from(table.querySelectorAll('tr'));
                const grouped = dataRows.some(function(row) {
                    return row.classList.contains('tipe-baris');
                });

                if (grouped) {
                    let groupHeader = null;
                    let groupChildren = [];

                    function filterGroup() {
                        if (!groupHeader) return;
                        const matchesHeader = !keyword || groupHeader.textContent.toLocaleLowerCase('id').includes(keyword);
                        const matchingChildren = groupChildren.filter(function(row) {
                            return !keyword || row.textContent.toLocaleLowerCase('id').includes(keyword);
                        });
                        groupHeader.dataset.filteredOut = String(!matchesHeader && matchingChildren.length === 0);
                        groupChildren.forEach(function(row) {
                            row.dataset.filteredOut = String(!matchesHeader && !matchingChildren.includes(row));
                        });
                    }

                    dataRows.forEach(function(row) {
                        if (row.classList.contains('tipe-baris')) {
                            filterGroup();
                            groupHeader = row;
                            groupChildren = [];
                        } else if (groupHeader) {
                            groupChildren.push(row);
                        } else {
                            row.dataset.filteredOut = String(!!keyword && !row.textContent.toLocaleLowerCase('id').includes(keyword));
                        }
                    });
                    filterGroup();
                } else {
                    dataRows.forEach(function(row) {
                        row.dataset.filteredOut = String(!!keyword && !row.textContent.toLocaleLowerCase('id').includes(keyword));
                    });
                }

                rows.filter(function(row) {
                    return row.querySelector('th');
                }).forEach(function(row) {
                    row.hidden = false;
                });
                filteredRows = dataRows.filter(function(row) {
                    return row.dataset.filteredOut !== 'true';
                });
                currentPage = 0;
                renderPage();
            }

            search.addEventListener('input', filterRows);
            [tableControls, topTableControls].forEach(function(controls) {
                controls.querySelector('select').addEventListener('change', function(event) {
                    pageSize.value = event.target.value;
                    currentPage = 0;
                    renderPage();
                });
                controls.querySelectorAll('button')[0].addEventListener('click', function() {
                    if (currentPage > 0) {
                        currentPage--;
                        renderPage();
                    }
                });
                controls.querySelectorAll('button')[1].addEventListener('click', function() {
                    if (currentPage < Math.ceil(filteredRows.length / Number(pageSize.value)) - 1) {
                        currentPage++;
                        renderPage();
                    }
                });
            });
            filterRows();
        });

        document.querySelectorAll('form[data-konfirmasi-hapus]').forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!window.confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('.lihat-detail').forEach(function(button) {
            button.addEventListener('click', function() {
                let data;
                try {
                    data = JSON.parse(button.getAttribute('data-detail') || '{}');
                } catch (error) {
                    window.alert('Detail data tidak dapat ditampilkan.');
                    return;
                }

                let dialog = document.querySelector('.detail-data');
                if (!dialog) {
                    dialog = document.createElement('dialog');
                    dialog.className = 'detail-data';
                    dialog.innerHTML = '<h3></h3><dl></dl><button type="button">Tutup</button>';
                    dialog.querySelector('button').addEventListener('click', function() {
                        dialog.close();
                    });
                    document.body.appendChild(dialog);
                    dialog.addEventListener('click', function(event) {
                        if (event.target === dialog) dialog.close();
                    });
                }

                dialog.querySelector('h3').textContent = button.getAttribute('data-judul') || 'Detail Data';
                const list = dialog.querySelector('dl');
                list.replaceChildren();
                Object.keys(data).forEach(function(key) {
                    const term = document.createElement('dt');
                    const value = document.createElement('dd');
                    term.textContent = key;
                    value.textContent = data[key] == null ? '-' : String(data[key]);
                    list.append(term, value);
                });
                dialog.showModal();
            });
        });
    });
