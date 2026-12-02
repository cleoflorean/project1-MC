const urls = {
    regencies: regencyEl.dataset.url,
    districts: districtEl.dataset.url,
    villages: villageEl.dataset.url,
};
const oldValues = {
    province: provinceEl.dataset.old,
    regency: regencyEl.dataset.old,
    district: districtEl.dataset.old,
    village: villageEl.dataset.old,
};

(function () {
    const provinceEl = document.getElementById('province_id');
    const regencyEl = document.getElementById('regency_id');
    const districtEl = document.getElementById('district_id');
    const villageEl = document.getElementById('village_id');
    const config = window.regionConfig;

    if (!provinceEl || !regencyEl || !districtEl || !villageEl || !config) return;

    const { urls, oldValues } = config;

    function createSearchSelect(el, placeholder, disabled = false) {
        const ts = new TomSelect(el, {
            create: false,
            allowEmptyOption: true,
            placeholder: placeholder,
            sortField: { field: 'text', direction: 'asc' },
            render: {
                no_results: function () {
                    return '<div class="no-results" style="padding: 8px 12px; color: #64748b;">Wilayah tidak ditemukan</div>';
                }
            }
        });
        if (disabled) ts.disable();
        return ts;
    }

    const provinceTS = createSearchSelect(provinceEl, '-- Ketik / Pilih Provinsi --', false);
    const regencyTS = createSearchSelect(regencyEl, '-- Ketik / Pilih Kabupaten/Kota --', true);
    const districtTS = createSearchSelect(districtEl, '-- Ketik / Pilih Kecamatan --', true);
    const villageTS = createSearchSelect(villageEl, '-- Ketik / Pilih Kelurahan/Desa --', true);

    function resetTS(ts, placeholder) {
        ts.clear(true);
        ts.clearOptions();
        ts.addOption({ value: '', text: placeholder });
        ts.setValue('', true);
        ts.disable();
        ts.input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    async function loadOptions(urlTemplate, parentId, targetTS, targetEl, placeholder, selectedId = null) {
        resetTS(targetTS, 'Memuat...');
        if (!parentId) {
            resetTS(targetTS, placeholder);
            return;
        }

        try {
            const res = await fetch(urlTemplate.replace('__ID__', encodeURIComponent(parentId)));
            const items = await res.json();

            targetTS.clearOptions();
            targetTS.addOption({ value: '', text: placeholder });
            items.forEach(function (item) {
                targetTS.addOption({ value: String(item.id), text: item.name });
            });

            targetTS.enable();
            targetTS.refreshOptions(false);

            if (selectedId) {
                targetTS.setValue(String(selectedId), true);
            } else {
                targetTS.setValue('', true);
            }

            targetEl.dispatchEvent(new Event('change', { bubbles: true }));
        } catch (e) {
            resetTS(targetTS, 'Gagal memuat data');
        }
    }

    provinceTS.on('change', function (value) {
        resetTS(districtTS, '-- Ketik / Pilih Kecamatan --');
        resetTS(villageTS, '-- Ketik / Pilih Kelurahan/Desa --');
        loadOptions(urls.regencies, value, regencyTS, regencyEl, '-- Ketik / Pilih Kabupaten/Kota --');
    });

    regencyTS.on('change', function (value) {
        resetTS(villageTS, '-- Ketik / Pilih Kelurahan/Desa --');
        loadOptions(urls.districts, value, districtTS, districtEl, '-- Ketik / Pilih Kecamatan --');
    });

    districtTS.on('change', function (value) {
        loadOptions(urls.villages, value, villageTS, villageEl, '-- Ketik / Pilih Kelurahan/Desa --');
    });

    (async function restoreOldSelections() {
        if (oldValues.province) {
            provinceTS.setValue(String(oldValues.province), true);
            await loadOptions(urls.regencies, oldValues.province, regencyTS, regencyEl, '-- Ketik / Pilih Kabupaten/Kota --', oldValues.regency);
            if (oldValues.regency) {
                await loadOptions(urls.districts, oldValues.regency, districtTS, districtEl, '-- Ketik / Pilih Kecamatan --', oldValues.district);
                if (oldValues.district) {
                    await loadOptions(urls.villages, oldValues.district, villageTS, villageEl, '-- Ketik / Pilih Kelurahan/Desa --', oldValues.village);
                }
            }
        }
    })();

    
})();