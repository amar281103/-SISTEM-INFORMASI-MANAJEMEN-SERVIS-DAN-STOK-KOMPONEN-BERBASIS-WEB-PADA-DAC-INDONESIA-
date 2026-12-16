function munculNomor() {
            const pilihTipe = document.getElementById('pilih_tipe');
            const bagianNomor = document.getElementById('bagian_nomor');
            const pilihNomor = document.getElementById('pilih_nomor');
            const tipeTerpilih = pilihTipe.value;

            bagianNomor.style.display = tipeTerpilih ? 'block' : 'none';

            // Tampilkan hanya nomor yang sesuai tipe yang dipilih
            for (let i = 0; i < pilihNomor.options.length; i++) {
                const opt = pilihNomor.options[i];
                if (opt.value === '') {
                    opt.style.display = 'block';
                    continue;
                }
                // Tampilkan hanya yang sesuai tipe yang dipilih
                opt.style.display = opt.getAttribute('data-tipe') === tipeTerpilih ? 'block' : 'none';
            }

            pilihNomor.value = '';
            document.getElementById('nomor_terpilih').textContent = '— Pilih Dulu —';
        }

        function tampilNomorTerpilih() {
            const pilihNomor = document.getElementById('pilih_nomor');
            document.getElementById('nomor_terpilih').textContent = pilihNomor.value || '— Pilih Dulu —';
        }

        document.getElementById('pilih_tipe').addEventListener('change', munculNomor);
        document.getElementById('pilih_nomor').addEventListener('change', tampilNomorTerpilih);
