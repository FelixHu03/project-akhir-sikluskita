
document.addEventListener('change', function (event) {

    const input = event.target;

    if (!input.matches('input[data-announcement-media]')) {
        return;
    }

    const file = input.files?.[0];

    if (!file) return;

    const mediaType = input.dataset.announcementMedia;

    const preview = document.getElementById(
        input.dataset.preview
    );

    const container = document.getElementById(
        input.dataset.container
    );

    const filename = document.getElementById(
        input.dataset.filename
    );

    if (!preview || !container || !filename) return;

    // Batas ukuran file
    const maxSize = mediaType === 'image'
        ? 5 * 1024 * 1024
        : 20 * 1024 * 1024;

    const allowedTypes = mediaType === 'image'
        ? ['image/jpeg', 'image/png', 'image/webp']
        : ['video/mp4', 'video/webm'];

    // Validasi ukuran
    if (file.size > maxSize) {

        filename.textContent = mediaType === 'image'
            ? 'Ukuran gambar maksimal 5 MB.'
            : 'Ukuran video maksimal 20 MB.';

        filename.classList.add('text-red-600');

        input.value = '';

        return;

    }

    // Validasi format
    if (!allowedTypes.includes(file.type)) {

        filename.textContent = 'Format file tidak didukung.';

        filename.classList.add('text-red-600');

        input.value = '';

        return;

    }

    // Hapus object URL sebelumnya
    if (preview.dataset.objectUrl) {

        URL.revokeObjectURL(preview.dataset.objectUrl);

    }

    const url = URL.createObjectURL(file);

    preview.dataset.objectUrl = url;
    preview.src = url;

    container.classList.remove('hidden');

    filename.classList.remove('text-red-600');

    filename.textContent =
        file.name + ' (' +
        (file.size / 1024 / 1024).toFixed(2) +
        ' MB)';

    if (mediaType === 'video') {

        preview.load();

    }

});
