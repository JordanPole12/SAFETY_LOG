// ================================================================
// app.js — E-SafetyLog K3 | Pemrograman Web Semester 4
//
// CRUD MAP:
//   [READ]   muatDataTabel()    → GET  ambil_laporan.php
//   [CREATE] #formSafety submit → POST simpan_laporan.php
//   [UPDATE] #btnSimpanStatus   → POST update_status.php
//   [DELETE] #btnKonfirmasiHapus→ POST hapus_laporan.php
// ================================================================

$(document).ready(function () {

    // ============================================================
    // UTILITAS: Toast
    // ============================================================
    function toast(html, warna) {
        warna = warna || '#27ae60';
        $('#pesanToast').html(html);
        $('#toastSafetylog').css('border-left-color', warna);
        var t = new bootstrap.Toast(document.getElementById('toastSafetylog'), { delay: 4500 });
        t.show();
    }

    // ============================================================
    // UTILITAS: Loading overlay
    // ============================================================
    function loading(on) {
        $('#loadingOverlay').toggleClass('aktif', on);
    }

    // ============================================================
    // UTILITAS: Badge render
    // ============================================================
    function badgeTingkat(v) {
        var m = { High:'high', Medium:'medium', Low:'low' };
        var l = { High:'🔴 High', Medium:'🟡 Medium', Low:'🟢 Low' };
        return '<span class="badge-level badge-' + (m[v]||'low') + '">' + (l[v]||v) + '</span>';
    }
    function badgeStatus(v) {
        var m = {
            'Sedang Diinvestigasi':'investigasi',
            'Selesai Ditangani':'selesai',
            'Ditutup':'ditutup'
        };
        return '<span class="badge-status badge-status-' + (m[v]||'investigasi') + '">' + v + '</span>';
    }
    function tombolAksi(id) {
        return '<div class="d-flex gap-1 flex-wrap">' +
            '<button class="btn-action-view btn-lihat-detail" data-id="' + id + '">🔍 Detail</button>' +
            '<button class="btn-action-status btn-ubah-status" data-id="' + id + '">🔄 Status</button>' +
            '<button class="btn-action-delete btn-hapus-laporan" data-id="' + id + '">🗑️ Hapus</button>' +
        '</div>';
    }
    function fmtTgl(tgl) {
        if (!tgl) return '-';
        var d = new Date(tgl + 'T00:00:00');
        return d.toLocaleDateString('id-ID', {day:'2-digit', month:'short', year:'numeric'});
    }

    // ============================================================
    // [INIT] DataTables
    // ============================================================
    var table = $('#tableSafety').DataTable({
        language: {
            search:      'Cari:',
            lengthMenu:  'Tampilkan _MENU_ data',
            info:        'Menampilkan _START_–_END_ dari _TOTAL_ laporan',
            infoEmpty:   'Tidak ada data',
            zeroRecords: 'Laporan tidak ditemukan',
            emptyTable:  '📭 Belum ada laporan. Klik "Lapor Insiden" untuk memulai.',
            paginate:    { previous: '‹', next: '›' }
        },
        dom: "<'row'<'col-sm-6'l><'col-sm-6'f>>" +
             "<'row mb-2'<'col-12'B>>" +
             "t<'row'<'col-sm-5'i><'col-sm-7'p>>",
        buttons: [
            {
                extend: 'excelHtml5', text: '📊 Export Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: { columns: [0,1,2,3,4,5] },
                title: 'Log Insiden K3 — E-SafetyLog'
            },
            {
                extend: 'pdfHtml5', text: '📄 Export PDF',
                className: 'btn btn-danger btn-sm',
                exportOptions: { columns: [0,1,2,3,4,5] },
                title: 'Log Insiden K3 — E-SafetyLog',
                orientation: 'landscape', pageSize: 'A4'
            }
        ],
        columnDefs: [{ orderable: false, targets: -1 }],
        order: [[0, 'desc']]
    });

    // ============================================================
    // [READ] Muat semua data dari server
    // ============================================================
    function muatDataTabel() {
        loading(true);
        $.ajax({
            url: 'ambil_laporan.php',
            method: 'GET',
            dataType: 'json',
            success: function (res) {
                loading(false);
                if (res.status !== 'success') {
                    toast('⚠️ ' + res.message, '#ef4444'); return;
                }
                table.clear();
                res.data.forEach(function (d) {
                    table.row.add([
                        '<span class="kode-laporan">' + d.kode_laporan + '</span>',
                        d.nama_korban,
                        d.nama_pelapor + '<br><small class="text-muted">' + d.nim_nip + '</small>',
                        d.lokasi_kejadian,
                        fmtTgl(d.tanggal_kejadian),
                        badgeTingkat(d.tingkat_keparahan),
                        badgeStatus(d.status),
                        tombolAksi(d.id)
                    ]);
                });
                table.draw(false);
                updateStat(res.data);
            },
            error: function () {
                loading(false);
                toast('❌ Gagal terhubung. Pastikan XAMPP aktif & database sudah diimport.', '#ef4444');
            }
        });
    }
    muatDataTabel();

    // Update kartu statistik
    function updateStat(data) {
        $('#stat-total').text(data.length);
        $('#stat-inv').text(data.filter(function(d){ return d.status === 'Sedang Diinvestigasi'; }).length);
        $('#stat-selesai').text(data.filter(function(d){ return d.status === 'Selesai Ditangani'; }).length);
        $('#stat-high').text(data.filter(function(d){ return d.tingkat_keparahan === 'High'; }).length);
    }

    // ============================================================
    // CANVAS TANDA TANGAN
    // ============================================================
    var canvas = document.getElementById('canvasSafety');
    var ctx    = canvas.getContext('2d');
    var isDrawing = false;

    function setupCtx() {
        ctx.strokeStyle = '#1a2535';
        ctx.lineWidth   = 2.5;
        ctx.lineCap     = 'round';
        ctx.lineJoin    = 'round';
    }

    $('#modalLapor').on('shown.bs.modal', function () {
        canvas.width  = canvas.parentElement.clientWidth;
        canvas.height = 155;
        setupCtx();
    });

    function posisi(e) {
        var rect = canvas.getBoundingClientRect();
        var src  = e.touches ? e.touches[0] : e;
        return {
            x: (src.clientX - rect.left) * (canvas.width  / rect.width),
            y: (src.clientY - rect.top)  * (canvas.height / rect.height)
        };
    }
    canvas.addEventListener('mousedown',  function(e){ isDrawing=true; ctx.beginPath(); var p=posisi(e); ctx.moveTo(p.x,p.y); });
    canvas.addEventListener('mousemove',  function(e){ if(!isDrawing) return; var p=posisi(e); ctx.lineTo(p.x,p.y); ctx.stroke(); });
    canvas.addEventListener('mouseup',    function(){ isDrawing=false; });
    canvas.addEventListener('mouseleave', function(){ isDrawing=false; });
    canvas.addEventListener('touchstart', function(e){ isDrawing=true; ctx.beginPath(); var p=posisi(e); ctx.moveTo(p.x,p.y); e.preventDefault(); }, {passive:false});
    canvas.addEventListener('touchmove',  function(e){ if(!isDrawing) return; var p=posisi(e); ctx.lineTo(p.x,p.y); ctx.stroke(); e.preventDefault(); }, {passive:false});
    canvas.addEventListener('touchend',   function(){ isDrawing=false; });

    $('#btn_clear_canvas').on('click', function () {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        $('.canvas-wrapper').removeClass('error-ttd');
        toast('🧹 Tanda tangan dibersihkan.', '#e67e22');
    });

    function canvasKosong() {
        var b = document.createElement('canvas');
        b.width = canvas.width; b.height = canvas.height;
        return canvas.toDataURL() === b.toDataURL();
    }

    // ============================================================
    // UPLOAD FOTO — Dropzone dengan preview & hapus per file
    // ============================================================
    var fotoFiles = []; // array File objects

    // Klik zona → buka dialog file
    $('#fotoDropzone').on('click', function (e) {
        if ($(e.target).hasClass('hapus-foto')) return;
        $('#inp_files').trigger('click');
    });

    // Drag & drop
    $('#fotoDropzone').on('dragover', function (e) {
        e.preventDefault(); $(this).addClass('drag-over');
    }).on('dragleave', function () {
        $(this).removeClass('drag-over');
    }).on('drop', function (e) {
        e.preventDefault(); $(this).removeClass('drag-over');
        var files = e.originalEvent.dataTransfer.files;
        tambahFoto(files);
    });

    // Pilih dari file picker
    $('#inp_files').on('change', function () {
        tambahFoto(this.files);
        this.value = ''; // reset supaya bisa pilih file sama lagi
    });

    function tambahFoto(files) {
        Array.from(files).forEach(function (f) {
            if (!f.type.startsWith('image/')) return;
            if (f.size > 5 * 1024 * 1024) {
                toast('⚠️ File ' + f.name + ' melebihi 5 MB.', '#e67e22'); return;
            }
            fotoFiles.push(f);
            var idx = fotoFiles.length - 1;
            var reader = new FileReader();
            reader.onload = function (e) {
                var thumb = $(
                    '<div class="foto-thumb" data-idx="' + idx + '">' +
                    '<img src="' + e.target.result + '" alt="preview">' +
                    '<button type="button" class="hapus-foto" data-idx="' + idx + '" title="Hapus">✕</button>' +
                    '</div>'
                );
                $('#fotoPrevWrap').append(thumb);
                $('#fotoDropHint').hide();
            };
            reader.readAsDataURL(f);
        });
    }

    // Hapus satu foto dari preview
    $(document).on('click', '.hapus-foto', function (e) {
        e.stopPropagation();
        var idx = parseInt($(this).data('idx'));
        fotoFiles[idx] = null; // null = dihapus
        $(this).closest('.foto-thumb').remove();
        if ($('#fotoPrevWrap .foto-thumb').length === 0) $('#fotoDropHint').show();
    });

    // ============================================================
    // [CREATE] Submit Form Laporan → simpan_laporan.php
    // ============================================================
    $('#formSafety').on('submit', function (e) {
        e.preventDefault();

        // Validasi TTD
        if (canvasKosong()) {
            toast('⚠️ Tanda tangan digital wajib diisi sebelum mengirim.', '#ef4444');
            $('.canvas-wrapper').addClass('error-ttd');
            return;
        }
        $('.canvas-wrapper').removeClass('error-ttd');

        // Validasi minimal 1 foto
        var fotoValid = fotoFiles.filter(function(f){ return f !== null; });
        if (fotoValid.length === 0) {
            toast('⚠️ Wajib melampirkan minimal 1 foto bukti.', '#ef4444');
            $('#fotoDropzone').css('border-color','#e74c3c');
            return;
        }
        $('#fotoDropzone').css('border-color','');

        // Masukkan TTD base64
        $('#ttd_hidden').val(canvas.toDataURL('image/png'));

        // Bangun FormData dari form + foto manual
        var fd = new FormData(this);
        // Hapus file input lama (kosong), tambah dari array kita
        fd.delete('foto_bukti[]');
        fotoValid.forEach(function (f) { fd.append('foto_bukti[]', f); });

        var $btn = $('#btnKirimLaporan');
        $btn.prop('disabled', true).html('⏳ Menyimpan...');
        loading(true);

        $.ajax({
            url: 'simpan_laporan.php',
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                loading(false);
                $btn.prop('disabled', false).html('🚀 Kirim Laporan Sekarang');

                if (res.status !== 'success') {
                    toast('❌ ' + res.message, '#ef4444'); return;
                }

                var d = res.data;

                // Tambahkan baris baru ke tabel LANGSUNG (tanpa reload)
                table.row.add([
                    '<span class="kode-laporan">' + d.kode_laporan + '</span>',
                    d.nama_korban,
                    d.nama_pelapor + '<br><small class="text-muted">' + d.nim_nip + '</small>',
                    d.lokasi_kejadian,
                    fmtTgl(d.tanggal_kejadian),
                    badgeTingkat(d.tingkat_keparahan),
                    badgeStatus(d.status),
                    tombolAksi(d.id)
                ]).draw(false);

                // Update statistik
                var allRows = [];
                table.rows().data().each(function(r){ allRows.push(r); });

                // Reset semua
                $('#formSafety')[0].reset();
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                fotoFiles = [];
                $('#fotoPrevWrap').empty();
                $('#fotoDropHint').show();
                $('#modalLapor').modal('hide');

                // Notifikasi
                try { document.getElementById('audioAlert').play(); } catch(err){}
                toast('🚨 <strong>Laporan diterima!</strong> Kode: <strong>' + d.kode_laporan + '</strong>');
                muatDataTabel(); // refresh untuk update stat
            },
            error: function (xhr) {
                loading(false);
                $btn.prop('disabled', false).html('🚀 Kirim Laporan Sekarang');
                console.error(xhr.responseText);
                toast('❌ Koneksi gagal. Cek: XAMPP aktif, database sudah import, simpan_laporan.php ada.', '#ef4444');
            }
        });
    });

    // Reset foto saat modal ditutup
    $('#modalLapor').on('hidden.bs.modal', function () {
        fotoFiles = [];
        $('#fotoPrevWrap').empty();
        $('#fotoDropHint').show();
        $('#fotoDropzone').css('border-color','');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        $('.canvas-wrapper').removeClass('error-ttd');
    });

    // ============================================================
    // [READ] Lihat Detail Kasus
    // ============================================================
    $(document).on('click', '.btn-lihat-detail', function () {
        var id = $(this).data('id');
        loading(true);
        $.ajax({
            url: 'ambil_laporan.php',
            method: 'GET',
            data: { id: id },
            dataType: 'json',
            success: function (res) {
                loading(false);
                if (res.status !== 'success' || !res.data.length) {
                    toast('⚠️ Data tidak ditemukan.', '#e67e22'); return;
                }
                var d = res.data[0];

                // Foto bukti
                var fotoHtml = '<span class="text-muted small fst-italic">Tidak ada foto bukti.</span>';
                if (d.foto_bukti && d.foto_bukti.length > 0) {
                    fotoHtml = '<div class="foto-detail-grid">' +
                        d.foto_bukti.map(function (f) {
                            var src = 'uploads/' + f;
                            return '<img src="' + src + '" onclick="bukaLightbox(\'' + src + '\')" ' +
                                   'onerror="this.src=\'https://placehold.co/90x90/f1f5f9/94a3b8?text=404\'">';
                        }).join('') + '</div>';
                }

                // TTD
                var ttdHtml = d.ttd_korban
                    ? '<img src="uploads/' + d.ttd_korban + '" style="max-height:90px;width:100%;' +
                      'object-fit:contain;border:1px solid #dce3ed;border-radius:7px;background:#fff;" ' +
                      'onerror="this.outerHTML=\'<small class=&quot;text-muted&quot;>File tidak ditemukan</small>\'">'
                    : '<small class="text-muted fst-italic">Tidak tersedia.</small>';

                $('#isiDetailKasus').html(
                    '<div class="detail-info-block mb-3">' +
                        '<p><strong>Kode:</strong> <span class="kode-laporan">' + d.kode_laporan + '</span></p>' +
                        '<p><strong>Tgl/Waktu:</strong> ' + fmtTgl(d.tanggal_kejadian) + ' pukul ' + (d.waktu_kejadian||'').slice(0,5) + ' WIB</p>' +
                        '<p><strong>Korban:</strong> ' + d.nama_korban + '</p>' +
                        '<p><strong>Pelapor:</strong> ' + d.nama_pelapor + ' <span class="text-muted">(' + d.nim_nip + ')</span></p>' +
                        '<p><strong>Lokasi:</strong> ' + d.lokasi_kejadian + '</p>' +
                        '<p><strong>Kategori:</strong> ' + badgeTingkat(d.tingkat_keparahan) + ' &nbsp; <strong>Status:</strong> ' + badgeStatus(d.status) + '</p>' +
                    '</div>' +
                    '<p class="fw-bold mb-1" style="font-size:.85rem">📋 Kronologi:</p>' +
                    '<p style="font-size:.84rem;color:#475569;border-left:3px solid #e74c3c;padding-left:10px;margin-bottom:14px">' + d.kronologi + '</p>' +
                    '<p class="fw-bold mb-1" style="font-size:.85rem">🩹 Tindakan Awal:</p>' +
                    '<p style="font-size:.84rem;color:#475569;border-left:3px solid #27ae60;padding-left:10px;margin-bottom:14px">' + d.tindakan_awal + '</p>' +
                    '<p class="fw-bold mb-2" style="font-size:.85rem">📎 Foto Bukti:</p>' +
                    fotoHtml +
                    '<p class="fw-bold mt-3 mb-2" style="font-size:.85rem">✍️ Tanda Tangan:</p>' +
                    ttdHtml
                );
                $('#modalDetailKasus').modal('show');
            },
            error: function () {
                loading(false);
                toast('❌ Gagal mengambil detail.', '#ef4444');
            }
        });
    });

    // Lightbox foto
    window.bukaLightbox = function (src) {
        $('#lightboxImg').attr('src', src);
        $('#lightboxOverlay').addClass('aktif');
    };
    $('#lightboxOverlay').on('click', function () { $(this).removeClass('aktif'); });

    // ============================================================
    // [UPDATE] Ubah Status → update_status.php
    // ============================================================
    var updateTargetId = null;

    $(document).on('click', '.btn-ubah-status', function () {
        updateTargetId = $(this).data('id');
        $('#modalUbahStatus').modal('show');
    });

    $('#btnSimpanStatus').on('click', function () {
        var newStatus = $('#selectStatusBaru').val();
        if (!newStatus || !updateTargetId) return;
        loading(true);
        $.ajax({
            url: 'update_status.php',
            method: 'POST',
            data: { id: updateTargetId, status: newStatus },
            dataType: 'json',
            success: function (res) {
                loading(false);
                if (res.status !== 'success') { toast('❌ ' + res.message, '#ef4444'); return; }
                muatDataTabel();
                $('#modalUbahStatus').modal('hide');
                toast('✅ Status diubah menjadi <strong>' + newStatus + '</strong>.');
                updateTargetId = null;
            },
            error: function () { loading(false); toast('❌ Gagal update status.', '#ef4444'); }
        });
    });

    // ============================================================
    // [DELETE] Hapus → hapus_laporan.php
    // ============================================================
    var deleteTargetId = null;

    $(document).on('click', '.btn-hapus-laporan', function () {
        deleteTargetId = $(this).data('id');
        $('#modalKonfirmasiHapus').modal('show');
    });

    $('#btnKonfirmasiHapus').on('click', function () {
        if (!deleteTargetId) return;
        loading(true);
        $.ajax({
            url: 'hapus_laporan.php',
            method: 'POST',
            data: { id: deleteTargetId },
            dataType: 'json',
            success: function (res) {
                loading(false);
                if (res.status !== 'success') { toast('❌ ' + res.message, '#ef4444'); return; }
                muatDataTabel();
                $('#modalKonfirmasiHapus').modal('hide');
                toast('🗑️ Laporan berhasil dihapus.', '#e67e22');
                deleteTargetId = null;
            },
            error: function () { loading(false); toast('❌ Gagal menghapus.', '#ef4444'); }
        });
    });

}); // end document.ready