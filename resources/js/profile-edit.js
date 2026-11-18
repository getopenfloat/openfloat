const profileForm = document.querySelector('[data-profile-edit]');

if (profileForm) {
    const pictureInput = profileForm.querySelector('[name="picture"]');
    const pictureFilename = profileForm.querySelector(
        '[data-picture-filename]',
    );
    const emptyPictureLabel = pictureFilename.textContent.trim();
    const pictureError = profileForm.querySelector('[data-picture-error]');
    const picturePreview = profileForm.querySelector('[data-picture-preview]');
    const savedPicture = picturePreview.getAttribute('src');
    let previewUrl;

    pictureInput.addEventListener('change', () => {
        const file = pictureInput.files[0];
        let error = '';

        if (
            file &&
            !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
        ) {
            error = 'Please choose a JPG, PNG or WebP image.';
        } else if (file && file.size > 2 * 1024 * 1024) {
            error = 'Please choose an image smaller than or equal to 2 MB.';
        }

        pictureError.textContent = error;
        pictureError.hidden = !error;
        pictureInput.setAttribute('aria-invalid', String(Boolean(error)));
        if (error) pictureInput.value = '';
        pictureFilename.textContent = error
            ? emptyPictureLabel
            : (file?.name ?? emptyPictureLabel);

        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = file && !error ? URL.createObjectURL(file) : null;
        const previewSource = previewUrl ?? savedPicture;
        if (previewSource) {
            picturePreview.src = previewSource;
        } else {
            picturePreview.removeAttribute('src');
        }
        picturePreview.hidden = !previewSource;
        picturePreview.alt = previewUrl
            ? 'Selected profile picture preview'
            : 'Current profile picture';
    });

    const savedProfile = JSON.parse(profileForm.dataset.savedProfile);
    const normalize = (value) => (value ?? '').replace(/\r\n/g, '\n');

    profileForm
        .querySelector('[data-profile-preview]')
        .addEventListener('click', (event) => {
            const values = new FormData(profileForm);
            const hasChanges =
                pictureInput.files.length > 0 ||
                Object.entries(savedProfile).some(
                    ([name, savedValue]) =>
                        normalize(values.get(name)) !== normalize(savedValue),
                );

            if (
                hasChanges &&
                !window.confirm(
                    'You have unsaved changes. Discard them and preview your saved profile?',
                )
            ) {
                event.preventDefault();
            }
        });
}
