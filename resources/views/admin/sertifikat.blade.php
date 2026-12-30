@extends('layout.layout')

@section('title', 'Sertifikat '.$labelJenis)

@section('page-css')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" type="text/css" href="{{ asset('src/plugins/src/table/datatable/datatables.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('src/plugins/css/light/table/datatable/dt-global_style.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('src/plugins/css/dark/table/datatable/dt-global_style.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('src/assets/css/light/components/modal.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('src/assets/css/dark/components/modal.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('src/plugins/src/sweetalerts2/sweetalerts2.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('src/plugins/css/light/sweetalerts2/custom-sweetalert.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('src/plugins/css/dark/sweetalerts2/custom-sweetalert.css') }}">
    <style>
        .dataTables_wrapper .page-item.previous .page-link,
        .dataTables_wrapper .page-item.next .page-link,
        .dataTables_wrapper .page-item.first .page-link,
        .dataTables_wrapper .page-item.last .page-link {
            width: auto;
            white-space: nowrap;
            padding: 0 12px;
        }

        #modal-edit-sertifikat .modal-content { background-color: #ffffff !important; color: #0e1726 !important; }
        #modal-edit-sertifikat .modal-title, #modal-edit-sertifikat .form-label { color: #0e1726 !important; }
        #modal-edit-sertifikat .form-control { background-color: #ffffff !important; color: #0e1726 !important; border-color: #e0e6ed !important; }
        #modal-edit-sertifikat .form-control[readonly] { background-color: #f1f2f3 !important; }
        #modal-edit-sertifikat .form-control.is-invalid { border-color: #e7515a !important; }
    </style>
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">Sertifikat</li>
    <li class="breadcrumb-item active" aria-current="page">{{ $labelJenis }}</li>
@endsection

@section('content')
    <div class="col-lg-12 col-md-12 layout-spacing">
        <div class="statbox widget box box-shadow">
            <div class="widget-header">
                <div class="row">
                    <div class="col-xl-12 col-md-12 col-sm-12 col-12">
                        <h4>Sertifikat {{ $labelJenis }}</h4>
                    </div>
                </div>
            </div>
            <div class="widget-content widget-content-area">
                <div id="info-tanpa-link" class="alert alert-warning mb-3 @if($jumlahTanpaLink === 0) d-none @endif" role="alert">
                    <strong id="jumlah-tanpa-link">{{ $jumlahTanpaLink }}</strong> baris belum memiliki link sertifikat dan ditampilkan paling atas.
                    Ketik <strong>Belum ada</strong> di kolom pencarian untuk menyaringnya.
                </div>

                <table id="table-sertifikat" class="table table-hover table-bordered" style="width:100%">
                    <thead>
                        <tr>
                            <th>{{ $labelNama }}</th>
                            <th>Institusi Asal</th>
                            <th class="text-center">Sertifikat</th>
                            @if($tampilkanPoster)
                                <th class="text-center">Poster yang Disubmit</th>
                            @endif
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sertifikatList as $baris)
                            <tr>
                                <td>{{ $baris->nama }}</td>
                                <td>{{ $baris->nama_institusi ?? '-' }}</td>
                                <td class="kolom-link text-center text-nowrap">
                                    @if(filled($baris->link_sertifikat))
                                        <a href="{{ $baris->link_sertifikat }}" class="link-sertifikat text-primary text-decoration-underline" target="_blank" rel="noopener noreferrer">Download</a>
                                    @else
                                        <span class="badge bg-warning">Belum ada</span>
                                    @endif
                                </td>
                                @if($tampilkanPoster)
                                    <td class="text-center text-nowrap">
                                        @if($tokenPoster->has($baris->idpengguna))
                                            <a href="{{ route('admin.narasumber.poster.unduh') }}?token={{ $tokenPoster[$baris->idpengguna] }}" class="text-primary text-decoration-underline">Download Poster</a>
                                        @else
                                            <span class="badge bg-danger">Tidak submit</span>
                                        @endif
                                    </td>
                                @endif
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-edit-sertifikat"
                                            data-idsertifikat="{{ $baris->idsertifikat }}"
                                            data-idpengguna="{{ $baris->idpengguna }}"
                                            data-nama="{{ $baris->nama }}"
                                            data-institusi="{{ $baris->nama_institusi ?? '-' }}">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal: edit link sertifikat --}}
    <div class="modal fade" id="modal-edit-sertifikat" tabindex="-1" aria-labelledby="judul-edit-sertifikat" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form id="form-edit-sertifikat" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="judul-edit-sertifikat">Edit Sertifikat {{ $labelJenis }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="modal-alert alert alert-danger d-none mb-3" role="alert"></div>


                        <div class="mb-3">
                            <label class="form-label" for="input-nama">{{ $labelNama }}</label>
                            <input type="text" id="input-nama" class="form-control" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="input-institusi">Institusi Asal</label>
                            <input type="text" id="input-institusi" class="form-control" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="input-link-sertifikat">Link Sertifikat</label>
                            <input type="url" name="link_sertifikat" id="input-link-sertifikat" class="form-control" maxlength="500" placeholder="https://" required>
                            <div class="invalid-feedback">Link harus berupa URL yang diawali http:// atau https://.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('page-js')
    <script src="{{ asset('src/plugins/src/global/vendors.min.js') }}"></script>
    <script src="{{ asset('src/plugins/src/table/datatable/datatables.js') }}"></script>
    <script src="{{ asset('src/plugins/src/sweetalerts2/sweetalerts2.min.js') }}"></script>

    <script>
        $(function () {
            const $modal = $('#modal-edit-sertifikat');
            const $inputLink = $('#input-link-sertifikat');
            const urlTambah = '{{ route('admin.sertifikat.tambah') }}';
            const urlUpdate = '{{ route('admin.sertifikat.update') }}';
            const jenisSertifikat = {{ $jenisSertifikat }};
            let $barisDiedit = null;

            const tabel = $('#table-sertifikat').DataTable({
                dom: "<'dt--top-section'<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 d-flex justify-content-md-end justify-content-center mt-md-0 mt-3'f>>>" +
                    "<'table-responsive'tr>" +
                    "<'dt--bottom-section d-sm-flex justify-content-sm-between text-center'<'dt--pages-count mb-sm-0 mb-3'i><'dt--pagination'p>>",
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ baris',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ baris',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(disaring dari _MAX_ baris)',
                    zeroRecords: 'Data tidak ditemukan',
                    emptyTable: 'Belum ada data sertifikat.',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' },
                },
                lengthMenu: [10, 25, 50],
                pageLength: 10,
                order: [],
                columnDefs: [{ orderable: false, searchable: false, targets: -1 }],
            });

            function linkValid() {
                return /^https?:\/\/\S+$/i.test($inputLink.val().trim());
            }

            $(document).on('click', '.btn-edit-sertifikat', function () {
                const $btn = $(this);
                $barisDiedit = $btn.closest('tr');

                $('#input-nama').val($btn.attr('data-nama'));
                $('#input-institusi').val($btn.attr('data-institusi'));
                $inputLink.val($barisDiedit.find('.link-sertifikat').attr('href') || '').removeClass('is-invalid');
                $modal.find('.modal-alert').addClass('d-none').text('');
                $modal.modal('show');
            });

            $(document).on('input', '#input-link-sertifikat', function () {
                $inputLink.toggleClass('is-invalid', !linkValid());
            });

            $(document).on('submit', '#form-edit-sertifikat', function (e) {
                e.preventDefault();

                if (!linkValid()) {
                    $inputLink.addClass('is-invalid').trigger('focus');
                    return;
                }

                const $form = $(this);
                const $btn = $form.find('[type="submit"]');
                const teksAwal = $btn.html();
                const $baris = $barisDiedit;
                const $btnEdit = $baris.find('.btn-edit-sertifikat');
                const idsertifikat = $btnEdit.attr('data-idsertifikat');
                const data = { link_sertifikat: $inputLink.val().trim() };

                if (idsertifikat) {
                    data.idsertifikat = idsertifikat;
                } else {
                    data.idpengguna = $btnEdit.attr('data-idpengguna');
                    data.idjenis_sertifikat = jenisSertifikat;
                }

                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Memproses...');
                $modal.find('.modal-alert').addClass('d-none').text('');

                $.ajax({
                    url: idsertifikat ? urlUpdate : urlTambah,
                    method: 'POST',
                    data: data,
                    dataType: 'json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                })
                .done(function (res) {
                    // Baris diperbarui di tempat agar halaman & pencarian DataTables tidak kembali ke awal.
                    const $link = $('<a>', {
                        href: res.data.link_sertifikat,
                        class: 'link-sertifikat text-primary text-decoration-underline',
                        target: '_blank',
                        rel: 'noopener noreferrer',
                        text: 'Download',
                    });

                    if (!$baris.find('.link-sertifikat').length) {
                        const sisa = Number($('#jumlah-tanpa-link').text()) - 1;
                        $('#jumlah-tanpa-link').text(sisa);
                        $('#info-tanpa-link').toggleClass('d-none', sisa <= 0);
                    }

                    $baris.find('.kolom-link').empty().append($link);
                    $btnEdit.attr('data-idsertifikat', res.data.idsertifikat);
                    tabel.row($baris).invalidate().draw(false);
                    $modal.modal('hide');
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message });
                })
                .fail(function (xhr) {
                    const res = xhr.responseJSON || {};
                    let pesan = res.message || 'Terjadi kesalahan pada server. Silakan coba lagi.';
                    if (xhr.status === 0) {
                        pesan = 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.';
                    } else if (xhr.status === 419) {
                        pesan = 'Sesi Anda telah berakhir. Muat ulang halaman lalu coba lagi.';
                    } else if (res.errors) {
                        pesan = Object.values(res.errors).flat().join('\n');
                    }
                    $modal.find('.modal-alert').removeClass('d-none').text(pesan);
                })
                .always(function () {
                    $btn.prop('disabled', false).html(teksAwal);
                });
            });
        });
    </script>
@endsection
