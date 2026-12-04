@include('errors._base', [
    'code' => 413,
    'title' => 'Ukuran file terlalu besar',
    'message' => 'Total ukuran file yang Anda kirim melebihi batas server (maksimal <b>'.e(ini_get('post_max_size')).'</b> per kiriman, <b>'.e(ini_get('upload_max_filesize')).'</b> per file). Perkecil atau kompres file, lalu coba lagi.',
])
