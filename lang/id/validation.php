<?php

return [
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'numeric' => ':Attribute harus berupa angka.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'boolean' => ':Attribute harus ya atau tidak.',
    'array' => ':Attribute tidak valid.',
    'date' => ':Attribute bukan tanggal yang benar.',
    'email' => ':Attribute bukan alamat email yang benar.',
    'exists' => ':Attribute yang dipilih tidak ditemukan.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'unique' => ':Attribute sudah dipakai.',
    'confirmed' => 'Ulangan :attribute tidak sama.',
    'different' => ':Attribute harus berbeda dengan :other.',
    'file' => ':Attribute harus berupa berkas.',
    'image' => ':Attribute harus berupa gambar.',
    'mimes' => ':Attribute harus berjenis :values.',
    'uploaded' => ':Attribute gagal diunggah. Periksa ukuran berkas dan koneksi, lalu pilih lagi.',
    'max' => [
        'numeric' => ':Attribute paling besar :max.',
        'file' => ':Attribute paling besar :max KB.',
        'string' => ':Attribute paling panjang :max karakter.',
        'array' => ':Attribute paling banyak :max pilihan.',
    ],
    'min' => [
        'numeric' => ':Attribute paling kecil :min.',
        'file' => ':Attribute paling kecil :min KB.',
        'string' => ':Attribute paling sedikit :min karakter.',
        'array' => ':Attribute paling sedikit :min pilihan.',
    ],

    'attributes' => [
        'rekananId' => 'rekanan', 'noDokumen' => 'no dokumen', 'tglDokumen' => 'tanggal dokumen',
        'noBap' => 'no BAP', 'tglBap' => 'tanggal BAP', 'dokumenBukti' => 'dokumen bukti',
        'barangId' => 'barang', 'kuantitasBaru' => 'kuantitas', 'hargaBaru' => 'harga',
        'ruanganId' => 'ruangan', 'penerimaId' => 'penerima', 'pegawaiId' => 'pegawai', 'harga' => 'harga',
    ],
];
