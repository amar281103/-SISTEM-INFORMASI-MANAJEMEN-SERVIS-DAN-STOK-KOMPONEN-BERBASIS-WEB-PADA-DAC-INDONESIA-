const dataPengembalian = JSON.parse(document.getElementById('data-pengembalian').textContent);
        const semuaKomponen = dataPengembalian.komponen;
        const sudahKembaliList = dataPengembalian.sudahKembali;

        function sudahDikembalikanId(id) {
            return sudahKembaliList.includes(id);
        }

        function munculNomor() {
            const pilihTipe = document.getElementById('pilih_tipe');
            const bagianNomor = document.getElementById('bagian_nomor');
            const pilihNomor = document.getElementById('pilih_nomor');
            bagianNomor.style.display = pilihTipe.value ? 'block' : 'none';

            for (let i = 0; i < pilihNomor.options.length; i++) {
                const opt = pilihNomor.options[i];
                if (opt.value === '') {
                    opt.style.display = 'block';
                    continue;
                }
                opt.style.display = opt.getAttribute('data-tipe') === pilihTipe.value ? 'block' : 'none';
            }
            pilihNomor.value = '';
            document.getElementById('nomor_terpilih').textContent = '— Pilih Dulu —';
            document.getElementById('bagian_komponen').style.display = 'none';
            document.getElementById('nomor_serial_terpilih').value = '';
        }

        function tampilNomorTerpilih() {
            const pilihNomor = document.getElementById('pilih_nomor');
            document.getElementById('nomor_terpilih').textContent = pilihNomor.value || '— Pilih Dulu —';
        }

        function munculKomponen() {
            const idUnitTerpilih = document.getElementById('pilih_nomor').value;
            const bagianKomponen = document.getElementById('bagian_komponen');
            const pilihKomponen = document.getElementById('pilih_komponen');
            document.getElementById('nomor_serial_terpilih').value = '';

            if (!idUnitTerpilih) {
                bagianKomponen.style.display = 'none';
                return;
            }

            // Kosongkan dulu
            pilihKomponen.innerHTML = '<option value="">-- Pilih Komponen --</option>';

            // Isi komponen yang belum dikembalikan untuk unit ini
            semuaKomponen.forEach(kmp => {
                if (kmp.id_unit === idUnitTerpilih && !sudahDikembalikanId(kmp.id)) {
                    const opt = document.createElement('option');
                    opt.value = kmp.id;
                    opt.textContent = kmp.nama_komponen;
                    pilihKomponen.appendChild(opt);
                }
            });

            bagianKomponen.style.display = 'block';
        }

        document.getElementById('pilih_tipe').addEventListener('change', munculNomor);
        document.getElementById('pilih_nomor').addEventListener('change', function() {
            tampilNomorTerpilih();
            munculKomponen();
        });
